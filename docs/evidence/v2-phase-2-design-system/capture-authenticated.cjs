const { spawn } = require('node:child_process');
const { existsSync, mkdirSync, readFileSync, writeFileSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');

const origin = 'http://127.0.0.1:18082';
const role = process.env.CSI_PHASE2_ROLE;
const email = process.env.CSI_PHASE2_VISUAL_EMAIL;
const password = process.env.CSI_PHASE2_VISUAL_PASSWORD;
const locadorCase = process.env.CSI_PHASE2_LOCADOR_CASE ?? 'CSI-2026-000001';
const managerCase = process.env.CSI_PHASE2_MANAGER_CASE ?? 'CSI-2026-000002';
const managerRequest = process.env.CSI_PHASE2_REQUEST ?? 'CSI-2026-000001';

if (!['manager', 'locador'].includes(role) || !email || !password) {
  throw new Error('Set the role and synthetic login variables for the isolated browser run.');
}

const edge = process.env.CSI_PHASE5_EDGE ?? 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const userData = join(tmpdir(), `gred-phase2-${role}-${process.pid}`);
const output = join(__dirname, 'visual', 'after', role);
mkdirSync(output, { recursive: true });
const browser = spawn(edge, [
  '--headless=new', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage',
  '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0',
  `--user-data-dir=${userData}`, 'about:blank',
], { stdio: 'ignore', windowsHide: true });

let socket;
let nextId = 0;
const pending = new Map();
const observations = [];
const diagnostics = { consoleErrors: [], javascriptExceptions: [], failedRequests: [] };

function wait(ms) { return new Promise(resolve => setTimeout(resolve, ms)); }

async function devtoolsPort() {
  const portFile = join(userData, 'DevToolsActivePort');
  for (let i = 0; i < 100; i++) {
    if (existsSync(portFile)) return Number(readFileSync(portFile, 'utf8').split(/\r?\n/)[0]);
    await wait(100);
  }
  throw new Error('Edge remote debugging endpoint did not start.');
}

async function newTarget(port) {
  const response = await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, { method: 'PUT' });
  if (!response.ok) throw new Error(`Could not create Edge page (${response.status}).`);
  return response.json();
}

function command(method, params = {}) {
  const id = ++nextId;
  return new Promise((resolve, reject) => {
    const timeout = setTimeout(() => { pending.delete(id); reject(new Error(`CDP timeout: ${method}`)); }, 15000);
    pending.set(id, { resolve, reject, timeout });
    socket.send(JSON.stringify({ id, method, params }));
  });
}

function evaluate(expression) {
  return command('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true }).then(result => {
    if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description ?? result.exceptionDetails.text ?? 'Browser evaluation failed.');
    return result.result?.value;
  });
}

async function waitFor(expression, label) {
  for (let i = 0; i < 100; i++) {
    try { if (await evaluate(expression)) return; } catch {}
    await wait(150);
  }
  const url = await evaluate('location.href').catch(() => 'unknown');
  const message = await evaluate('document.body?.innerText?.slice(0,500)').catch(() => '');
  throw new Error(`${label} did not appear at ${url}: ${message}`);
}

async function navigate(path) {
  await command('Page.navigate', { url: `${origin}${path}` });
  await waitFor('document.readyState === "complete" && !!document.body', `Loaded ${path}`);
  await wait(250);
}

async function inspect(path, name, width, height = 900, takeScreenshot = true, expectedStatus = 200) {
  await command('Emulation.setDeviceMetricsOverride', {
    width, height, deviceScaleFactor: 1, mobile: width < 600,
  });
  await navigate(path);
  const result = await evaluate(`(() => {
    const doc = document.documentElement, body = document.body;
    const current = document.querySelector('[aria-current="page"]');
    const offenders = [...document.querySelectorAll('body *')].filter(el => {
      const css = getComputedStyle(el);
      return el.scrollWidth > el.clientWidth + 8 && !['hidden','clip','auto','scroll'].includes(css.overflowX);
    }).slice(0, 8).map(el => ({tag:el.tagName, id:el.id, className:String(el.className).slice(0,100), scrollWidth:el.scrollWidth, clientWidth:el.clientWidth}));
    const managerShell = document.querySelector('.manager-shell, .manager-sidebar, [data-manager-shell]');
    const technicianShell = document.querySelector('.tech-shell, .tech-sidebar, .tech-app, .technician-shell, .technician-sidebar, [data-technician-shell]');
    return {
      route: location.pathname + location.search,
      title: document.querySelector('h1')?.innerText?.trim() ?? document.title,
      viewport: innerWidth,
      documentWidth: doc.scrollWidth,
      bodyWidth: body.scrollWidth,
      horizontalOverflow: doc.scrollWidth > innerWidth + 1,
      activeNavigation: current?.innerText?.trim() ?? null,
      managerShell: !!managerShell,
      technicianShell: !!technicianShell,
      layoutMode: managerShell ? 'manager-shell' : technicianShell ? 'locador-shell' : (location.pathname === '/technician/available' ? 'quick-attention-standalone' : 'standalone'),
      identityText: document.querySelector('header')?.innerText?.slice(0,300) ?? '',
      responseStatus: performance.getEntriesByType('navigation')[0]?.responseStatus ?? null,
      forms: document.forms.length,
      inputs: document.querySelectorAll('input,select,textarea').length,
      buttonsWithoutName: [...document.querySelectorAll('button')].filter(b => !(b.getAttribute('aria-label') || b.innerText.trim() || b.textContent.trim())).map(b => ({id:b.id, className:String(b.className).slice(0,100), title:b.title, html:b.outerHTML.slice(0,180)})),
      controlsWithoutName: [...document.querySelectorAll('input:not([type="hidden"]),select,textarea')].filter(el => !(el.getAttribute('aria-label') || el.getAttribute('aria-labelledby') || el.labels?.length || el.title)).map(el => ({tag:el.tagName, type:el.type ?? '', name:el.name, id:el.id, placeholder:el.getAttribute('placeholder')})),
      landmarks: {main: document.querySelectorAll('main').length, nav: document.querySelectorAll('nav').length, header: document.querySelectorAll('header').length, h1: document.querySelectorAll('h1').length},
      reducedMotionMedia: matchMedia('(prefers-reduced-motion: reduce)').matches,
      htmlLanguage: doc.lang,
      headingLevels: [...document.querySelectorAll('h1,h2,h3,h4,h5,h6')].map(h => h.tagName),
      tablesWithoutHeaders: [...document.querySelectorAll('table')].filter(table => !table.querySelector('th')).length,
      imagesWithoutAlt: [...document.querySelectorAll('img:not([alt])')].length,
      meaningfulGraphicsWithoutName: [...document.querySelectorAll('svg[role="img"], canvas[role="img"]')].filter(graphic => !(graphic.getAttribute('aria-label') || graphic.getAttribute('aria-labelledby') || graphic.querySelector('title'))).length,
      detailsCount: document.querySelectorAll('details').length,
      fontFamily: getComputedStyle(body).fontFamily,
      interFontLoaded: document.fonts.check('16px Inter'),
      overflowCandidates: offenders
    };
  })()`);
  result.expectedStatus = expectedStatus;
  observations.push(result);
  if (takeScreenshot) {
    const { data } = await command('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    writeFileSync(join(output, `${name}-${width}.png`), Buffer.from(data, 'base64'));
  }
  return result;
}

async function login() {
  await command('Page.enable');
  await command('Runtime.enable');
  await command('Log.enable');
  await command('Network.enable');
  await navigate('/#acceso');
  const credentials = JSON.stringify({ email, password });
  await evaluate(`(() => { const c=${credentials}; document.querySelector('#email').value=c.email; document.querySelector('#password').value=c.password; document.querySelector('#login-form').requestSubmit(); return true; })()`);
  await waitFor('location.pathname === "/dashboard"', 'Authenticated dashboard');
}

async function checkKeyboardFocus() {
  await navigate('/dashboard');
  await command('Input.dispatchKeyEvent', {type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
  await command('Input.dispatchKeyEvent', {type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
  return evaluate(`(() => { const el=document.activeElement, css=getComputedStyle(el); return {tag:el.tagName, text:(el.innerText||el.textContent||'').trim().slice(0,100), focusVisible:el.matches(':focus-visible'), outlineStyle:css.outlineStyle, outlineWidth:css.outlineWidth, outlineColor:css.outlineColor}; })()`);
}

async function checkReducedMotion() {
  await command('Emulation.setEmulatedMedia', {features:[{name:'prefers-reduced-motion',value:'reduce'}]});
  const result = await evaluate(`matchMedia('(prefers-reduced-motion: reduce)').matches`);
  await command('Emulation.setEmulatedMedia', {features:[]});
  return {emulationApplied:result};
}

async function captureManagerExports() {
  const result = await evaluate(`(async () => {
    const [csvResponse, pdfResponse] = await Promise.all([fetch('/csi/reports.csv'), fetch('/csi/reports.pdf')]);
    const csv = await csvResponse.text();
    const bytes = new Uint8Array(await pdfResponse.arrayBuffer());
    let binary = '';
    for (let start = 0; start < bytes.length; start += 0x8000) binary += String.fromCharCode(...bytes.subarray(start, start + 0x8000));
    return {csvStatus:csvResponse.status, csvType:csvResponse.headers.get('content-type'), csv, pdfStatus:pdfResponse.status, pdfType:pdfResponse.headers.get('content-type'), pdfBase64:btoa(binary)};
  })()`);
  if (result.csvStatus !== 200 || result.pdfStatus !== 200 || !result.csv.includes('CSI-2026-') || !atob(result.pdfBase64).startsWith('%PDF-1.4')) {
    throw new Error('Synthetic authenticated report exports did not match expected CSV/PDF responses.');
  }
  const outputDir = join(__dirname, 'exports');
  mkdirSync(outputDir, { recursive: true });
  writeFileSync(join(outputDir, 'manager-report.csv'), result.csv, 'utf8');
  writeFileSync(join(outputDir, 'manager-report.pdf'), Buffer.from(result.pdfBase64, 'base64'));
  const metadata = {method:'Same-origin fetch in the authenticated Edge session',csvStatus:result.csvStatus,csvType:result.csvType,csvRows:Math.max(0,result.csv.trim().split(/\r?\n/).length-1),pdfStatus:result.pdfStatus,pdfType:result.pdfType,pdfBytes:Buffer.from(result.pdfBase64,'base64').length,pdfHeader:Buffer.from(result.pdfBase64,'base64').subarray(0,8).toString('ascii')};
  writeFileSync(join(outputDir, 'export-check.json'), JSON.stringify(metadata, null, 2));
  return metadata;
}

async function runManager() {
  const full = [
    ['/dashboard', 'overview'],
    ['/csi/requests', 'requests'],
    [`/csi/requests/${managerRequest}`, 'request-file'],
    ['/csi/requests/new', 'ordinary-registration'],
    ['/csi/requests/retrospective', 'retrospective-registration'],
    ['/technician/requests', 'my-attentions'],
    [`/technician/requests/${managerCase}`, 'technical-attention'],
    ['/dashboard?section=team&tab=workload', 'team-csi'],
    [`/csi/requests/${managerRequest}#asignar-responsable`, 'individual-transfer'],
    ['/dashboard?section=team&tab=workload&transfer_from=2', 'batch-transfer'],
    ['/dashboard?section=team&tab=tasks', 'tasks-validation'],
    ['/csi/reports', 'reports'],
    ['/csi/users?tab=users', 'users'],
    ['/csi/users?tab=roles', 'roles-permissions'],
    ['/csi/users?tab=catalog#areas', 'areas'],
    ['/csi/users?tab=catalog#categories', 'catalogs'],
    ['/csi/users?tab=audit', 'administration-audit'],
    ['/csi/activity', 'csi-activity'],
    ['/dashboard?section=help', 'help'],
    ['/notifications', 'notifications'],
    ['/profile', 'profile'],
  ];
  for (const [path, name] of full) await inspect(path, name, 1440, 1000, true, path === '/csi/intern-supervision' ? 403 : 200);

  const responsive = [
    ['/dashboard', 'overview'],
    ['/csi/requests', 'requests'],
    [`/csi/requests/${managerRequest}`, 'request-file'],
    ['/csi/requests/new', 'ordinary-registration'],
    ['/csi/reports', 'reports'],
  ];
  for (const [path, name] of responsive) {
    for (const width of [320, 375, 768, 1024, 1280, 1440]) {
      if (width === 1440) continue;
      await inspect(path, name, width, 900);
    }
  }
}

async function runLocador() {
  const full = [
    ['/dashboard', 'day'],
    ['/technician/requests', 'attentions'],
    [`/technician/requests/${locadorCase}`, 'case-file'],
    [`/technician/requests/${locadorCase}?quick=1#atencion-rapida`, 'quick-attention'],
    ['/technician/available', 'available-requests'],
    ['/technician/validations', 'validations'],
    ['/technician/activity', 'activity'],
    ['/technician/reports', 'personal-reports'],
    ['/technician/validations', 'intern-supervision'],
    ['/csi/intern-supervision', 'manager-supervision-denied'],
    ['/profile', 'profile'],
    ['/notifications', 'notifications'],
  ];
  for (const [path, name] of full) {
    const expectedStatus = ['/csi/intern-supervision', '/technician/available', '/technician/validations', '/technician/reports'].includes(path) ? 403 : 200;
    await inspect(path, name, 1440, 1000, true, expectedStatus);
  }
  for (const [path, name] of [['/dashboard','day'], ['/technician/requests','attentions'], [`/technician/requests/${locadorCase}`,'case-file'], [`/technician/requests/${locadorCase}?quick=1#atencion-rapida`,'quick-attention'], ['/technician/reports','personal-reports']]) {
    for (const width of [320, 375, 768, 1024, 1280]) await inspect(path, name, width, 900, true, path === '/technician/reports' ? 403 : 200);
  }
}

async function main() {
  try {
    const port = await devtoolsPort();
    const target = await newTarget(port);
    socket = new WebSocket(target.webSocketDebuggerUrl);
    socket.addEventListener('message', event => {
      const message = JSON.parse(event.data);
      if (message.method === 'Log.entryAdded' && message.params.entry.level === 'error') {
        diagnostics.consoleErrors.push({ text: message.params.entry.text, url: message.params.entry.url ?? null });
      } else if (message.method === 'Runtime.exceptionThrown') {
        diagnostics.javascriptExceptions.push({ text: message.params.exceptionDetails.text, description: message.params.exceptionDetails.exception?.description ?? null, url: message.params.exceptionDetails.url ?? null });
      } else if (message.method === 'Network.loadingFailed') {
        diagnostics.failedRequests.push({ requestId: message.params.requestId, errorText: message.params.errorText, blockedReason: message.params.blockedReason ?? null, canceled: message.params.canceled });
      }
      const item = pending.get(message.id);
      if (!item) return;
      clearTimeout(item.timeout);
      pending.delete(message.id);
      if (message.error) item.reject(new Error(message.error.message));
      else item.resolve(message.result);
    });
    await new Promise((resolve, reject) => {
      socket.addEventListener('open', resolve, { once: true });
      socket.addEventListener('error', reject, { once: true });
    });
    for (const width of [320, 375, 768, 1024, 1280, 1440]) await inspect('/', 'login', width, 900);
    await login();
    const keyboardFocus = await checkKeyboardFocus();
    const reducedMotion = await checkReducedMotion();
    const exports = role === 'manager' ? await captureManagerExports() : null;
    if (role === 'manager') await runManager(); else await runLocador();
    writeFileSync(join(output, 'inspection.json'), JSON.stringify({ role, origin, method: 'Real Edge headless browser, form login, authenticated session; screenshots captured from rendered application.', keyboardFocus, reducedMotion, exports, diagnostics, observations }, null, 2));
  const failures = observations.filter(item => item.horizontalOverflow || (item.responseStatus && item.responseStatus !== item.expectedStatus) || (item.route !== '/' && (role === 'manager' ? !item.managerShell : item.expectedStatus === 200 && !item.technicianShell && item.layoutMode !== 'quick-attention-standalone')));
    console.log(JSON.stringify({ role, screens: observations.length, overflows: observations.filter(x => x.horizontalOverflow).length, unexpectedHttpStatuses: observations.filter(x => x.responseStatus && x.responseStatus !== x.expectedStatus).length, consoleErrors: diagnostics.consoleErrors.length, javascriptExceptions: diagnostics.javascriptExceptions.length, failedRequests: diagnostics.failedRequests.length, failures }, null, 2));
  } finally {
    try { socket?.close(); } catch {}
    browser.kill();
  }
}

main().catch(error => { console.error(error.stack ?? error); process.exitCode = 1; });
