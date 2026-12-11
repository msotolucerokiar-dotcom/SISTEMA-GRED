const { spawn } = require('node:child_process');
const { existsSync, mkdirSync, readFileSync, writeFileSync } = require('node:fs');
const { join } = require('node:path');
const { tmpdir } = require('node:os');

const origin = 'http://127.0.0.1:18085';
const role = process.env.PHASE5_ROLE;
const email = process.env.PHASE5_EMAIL;
const password = process.env.PHASE5_PASSWORD;
const code = process.env.PHASE5_REQUEST_CODE;
const taskId = process.env.PHASE5_TASK_ID;
if (!['worker', 'csi_manager', 'technician', 'intern'].includes(role) || !email || !password || !code || !taskId) {
  throw new Error('Set a synthetic profile, email, password, request code and task ID in the process environment.');
}

const paths = {
  worker: [['/dashboard', 'dashboard'], ['/requests', 'requests'], [`/requests/${code}`, 'request-detail'], ['/requests/new', 'request-create']],
  csi_manager: [['/dashboard', 'dashboard'], ['/csi/requests', 'requests'], [`/csi/requests/${code}`, 'request-detail'], ['/csi/reports', 'reports'], ['/csi/users', 'users']],
  technician: [['/dashboard', 'dashboard'], ['/technician/requests', 'attentions'], [`/technician/requests/${code}`, 'request-detail'], ['/technician/reports', 'reports']],
  intern: [['/dashboard', 'dashboard'], ['/intern/tasks', 'tasks'], [`/intern/tasks/${taskId}`, 'task-detail'], ['/intern/activity', 'activity']],
}[role];
const edge = process.env.PHASE5_EDGE ?? 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const profile = join(tmpdir(), `gred-v2-phase5-${role}-${process.pid}`);
const output = join(__dirname, 'visual', role);
mkdirSync(output, { recursive: true });
const browser = spawn(edge, ['--headless=new', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore', windowsHide: true });
let socket;
let nextId = 0;
const pending = new Map();
const diagnostics = { consoleErrors: [], javascriptExceptions: [], cspViolations: [], failedRequests: [], httpErrors: [] };
const observations = [];
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));

async function port() {
  const file = join(profile, 'DevToolsActivePort');
  for (let i = 0; i < 100; i++) {
    if (existsSync(file)) return Number(readFileSync(file, 'utf8').split(/\r?\n/)[0]);
    await wait(100);
  }
  throw new Error('Edge DevTools endpoint did not start.');
}
function command(method, params = {}) {
  const id = ++nextId;
  return new Promise((resolve, reject) => {
    const timeout = setTimeout(() => { pending.delete(id); reject(new Error(`CDP timeout: ${method}`)); }, 15000);
    pending.set(id, { resolve, reject, timeout });
    socket.send(JSON.stringify({ id, method, params }));
  });
}
async function value(expression) {
  const result = await command('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
  if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description ?? result.exceptionDetails.text);
  return result.result?.value;
}
async function waitFor(expression) {
  for (let i = 0; i < 100; i++) { try { if (await value(expression)) return; } catch {} await wait(100); }
  throw new Error(`Page did not settle at ${await value('location.href').catch(() => 'unknown')}`);
}
async function navigate(path, width) {
  await command('Emulation.setDeviceMetricsOverride', { width, height: 1000, deviceScaleFactor: 1, mobile: width < 600 });
  await command('Page.navigate', { url: `${origin}${path}` });
  await waitFor('document.readyState === "complete" && !!document.body');
  await wait(180);
}
async function inspect(path, name, width) {
  await navigate(path, width);
  const result = await value(`(() => { const doc=document.documentElement; const controls=[...document.querySelectorAll('input:not([type="hidden"]),select,textarea')]; return {path:location.pathname+location.search,title:document.querySelector('h1')?.innerText?.trim()||document.title,viewport:innerWidth,documentWidth:doc.scrollWidth,horizontalOverflow:doc.scrollWidth>innerWidth+1,unlabelledControls:controls.filter(x=>!(x.getAttribute('aria-label')||x.getAttribute('aria-labelledby')||x.labels?.length||x.title)).length,interLoaded:document.fonts.check('16px Inter'),mainCount:document.querySelectorAll('main').length,h1Count:document.querySelectorAll('h1').length,inlineScripts:document.querySelectorAll('script:not([src])').length,inlineHandlers:[...document.querySelectorAll('*')].reduce((n,e)=>n+[...e.attributes].filter(a=>/^on/i.test(a.name)).length,0),localCspScript:(["worker","intern"].includes('${role}')||!!document.querySelector('script[src^="/assets/csp-interactions.js"]'))}; })()`);
  result.expectedStatus = 200;
  observations.push(result);
  if (width === 1440 || width === 375) {
    const screenshot = await command('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    writeFileSync(join(output, `${name}-${width}.png`), Buffer.from(screenshot.data, 'base64'));
  }
}
async function login() {
  await navigate('/#acceso', 1440);
  const credentials = JSON.stringify({ email, password });
  await value(`(() => { const c=${credentials}; document.querySelector('#email').value=c.email; document.querySelector('#password').value=c.password; document.querySelector('#login-form').requestSubmit(); return true; })()`);
  await waitFor('location.pathname === "/dashboard"');
}
async function checkManagerInteractions() {
  if (role !== 'csi_manager') return;
  await navigate('/csi/reports', 1440);
  const rangeWorks = await value(`(() => { const button=document.querySelector('[data-open-report-period]'); if(!button)return false; button.click(); return document.querySelector('#report-period')?.open===true && document.activeElement?.id==='report-from'; })()`);
  if (!rangeWorks) throw new Error('The report custom-period control did not work under the local CSP script.');
  await navigate('/csi/users', 1440);
  const rowWorks = await value(`(() => { const button=document.querySelector('[data-user-row]'); if(!button)return true; button.click(); return button.getAttribute('aria-expanded')==='true' && document.getElementById(button.dataset.userRow)?.hidden===false; })()`);
  if (!rowWorks) throw new Error('The user-row disclosure did not work under the local CSP script.');
  await navigate('/csi/requests', 1440);
  const nextArea = await value(`(() => { const select=document.querySelector('select[name="area"][data-submit-on-change]'); if(!select || select.options.length<2)return null; select.value=select.options[1].value; select.dispatchEvent(new Event('change',{bubbles:true})); return select.value; })()`);
  if (nextArea === null) throw new Error('The CSI area filter did not expose a second synthetic option.');
  await waitFor(`new URLSearchParams(location.search).get('area') === ${JSON.stringify(nextArea)}`);
  if (!(await value(`new URLSearchParams(location.search).get('area') === ${JSON.stringify(nextArea)}`))) throw new Error('The CSI area filter did not submit its selection under the local CSP script.');
}

async function main() {
  try {
    const devtools = await port();
    const response = await fetch(`http://127.0.0.1:${devtools}/json/new?about:blank`, { method: 'PUT' });
    if (!response.ok) throw new Error(`Could not create Edge target: ${response.status}`);
    const target = await response.json();
    socket = new WebSocket(target.webSocketDebuggerUrl);
    socket.addEventListener('message', event => {
      const message = JSON.parse(event.data);
      if (message.method === 'Runtime.exceptionThrown') diagnostics.javascriptExceptions.push(message.params.exceptionDetails.text);
      if (message.method === 'Log.entryAdded' && message.params.entry.level === 'error') {
        const text = message.params.entry.text;
        if (/content security policy|refused to execute inline|violates the following/i.test(text)) diagnostics.cspViolations.push(text);
        else diagnostics.consoleErrors.push(text);
      }
      if (message.method === 'Network.loadingFailed' && message.params.errorText !== 'net::ERR_ABORTED') diagnostics.failedRequests.push(message.params.errorText);
      if (message.method === 'Network.responseReceived' && message.params.response.status >= 400) diagnostics.httpErrors.push({ url: message.params.response.url, status: message.params.response.status });
      if (message.id) {
        const item = pending.get(message.id);
        if (item) { clearTimeout(item.timeout); pending.delete(message.id); message.error ? item.reject(new Error(message.error.message)) : item.resolve(message.result ?? {}); }
      }
    });
    await new Promise((resolve, reject) => { socket.addEventListener('open', resolve, { once: true }); socket.addEventListener('error', reject, { once: true }); });
    await command('Page.enable'); await command('Runtime.enable'); await command('Network.enable'); await command('Log.enable');
    await login();
    await checkManagerInteractions();
    for (const [path, name] of paths) for (const width of [320, 375, 768, 1024, 1280, 1440]) await inspect(path, name, width);
    const outputData = { role, origin, syntheticDataOnly: true, observations, diagnostics };
    writeFileSync(join(output, 'inspection.json'), JSON.stringify(outputData, null, 2));
    const failures = observations.filter(row => row.horizontalOverflow || row.unlabelledControls > 0 || row.inlineScripts > 0 || row.inlineHandlers > 0 || row.mainCount !== 1 || row.h1Count !== 1 || !row.localCspScript);
    if (failures.length || diagnostics.cspViolations.length || diagnostics.javascriptExceptions.length || diagnostics.httpErrors.length) throw new Error(JSON.stringify({ failures, diagnostics }, null, 2));
    console.log(JSON.stringify({ role, screens: observations.length, screenshotCount: observations.length / 3, overflows: 0, cspViolations: diagnostics.cspViolations.length }, null, 2));
  } finally {
    socket?.close();
    browser.kill();
  }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
