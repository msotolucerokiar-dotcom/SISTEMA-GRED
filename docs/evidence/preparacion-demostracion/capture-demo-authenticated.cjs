const { spawn } = require('node:child_process');
const { existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } = require('node:fs');
const { join } = require('node:path');
const { tmpdir } = require('node:os');

const origin = process.env.PHASE6_ORIGIN ?? 'http://127.0.0.1:18089';
const role = process.env.PHASE6_ROLE;
const email = process.env.PHASE6_EMAIL;
const password = process.env.PHASE6_PASSWORD;
const code = process.env.PHASE6_REQUEST_CODE;
const taskId = process.env.PHASE6_TASK_ID;
if (!['worker', 'csi_manager', 'technician', 'intern'].includes(role) || !email || !password || !code || !taskId) {
  throw new Error('Set a synthetic profile, email, password, request code and task ID in the process environment.');
}

const paths = {
  worker: [['/dashboard', 'dashboard'], ['/dashboard?section=help', 'help'], ['/requests', 'requests'], [`/requests/${code}`, 'request-detail'], ['/requests/new', 'request-create'], ['/profile', 'profile'], ['/notifications', 'notifications'], ['/change-password', 'change-password']],
  csi_manager: [['/dashboard', 'dashboard'], ['/dashboard?section=team&tab=workload', 'team-workload'], ['/dashboard?section=team&tab=tasks', 'team-tasks'], ['/dashboard?section=team&tab=validation', 'team-validations'], ['/dashboard?section=help', 'help'], ['/csi/requests', 'requests'], [`/csi/requests/${code}`, 'request-detail'], ['/csi/requests/new', 'request-create'], ['/csi/requests/retrospective', 'request-retrospective'], ['/csi/activity', 'activity'], ['/technician/requests', 'my-attentions'], ['/csi/reports', 'reports'], ['/csi/users?tab=users', 'users'], ['/csi/users/new', 'user-create'], ['/csi/users?tab=roles', 'roles-permissions'], ['/csi/users?tab=catalog', 'catalogs'], ['/csi/users?tab=audit', 'admin-audit'], ['/csi/intern-supervision', 'intern-supervision'], ['/profile', 'profile'], ['/notifications', 'notifications'], ['/change-password', 'change-password']],
  technician: [['/dashboard', 'dashboard'], ['/dashboard#ayuda', 'help'], ['/technician/requests', 'attentions'], [`/technician/requests/${code}`, 'request-detail'], ['/technician/activity', 'activity'], ['/technician/validations', 'validations'], ['/technician/reports', 'reports'], ['/technician/available', 'available-requests'], ['/profile', 'profile'], ['/notifications', 'notifications'], ['/change-password', 'change-password']],
  intern: [['/dashboard', 'dashboard'], ['/dashboard#ayuda', 'help'], ['/intern/tasks', 'tasks'], [`/intern/tasks/${taskId}`, 'task-detail'], ['/intern/activity', 'activity'], ['/profile', 'profile'], ['/notifications', 'notifications'], ['/change-password', 'change-password']],
}[role];
const edge = process.env.PHASE6_EDGE ?? 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const profile = join(tmpdir(), `gred-demo-${role}-${process.pid}`);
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
  for (let i = 0; i < 300; i++) { try { if (await value(expression)) return; } catch {} await wait(100); }
  throw new Error(`Page did not settle at ${await value('location.href').catch(() => 'unknown')}; readyState=${await value('document.readyState').catch(() => 'unknown')}; body=${await value('!!document.body').catch(() => 'unknown')}; text=${await value('document.body?.innerText?.slice(0,500)').catch(() => 'unknown')}`);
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
  result.expectedStatus = role === 'technician' && path === '/technician/reports' ? 403 : 200;
  observations.push(result);
  if (width === 1440 || width === 375) {
    const screenshot = await command('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    writeFileSync(join(output, `${name}-${width}.png`), Buffer.from(screenshot.data, 'base64'));
  }
}
async function login() {
  const landing = await fetch(`${origin}/`, { redirect: 'manual' });
  const cookieHeader = landing.headers.getSetCookie?.()[0] ?? landing.headers.get('set-cookie') ?? '';
  const cookiePair = cookieHeader.split(';', 1)[0];
  const html = await landing.text();
  const csrf = html.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1] ?? '';
  if (!cookiePair || !csrf) throw new Error('The isolated login page did not issue a session cookie and CSRF token.');
  const loginResponse = await fetch(`${origin}/login`, {
    method: 'POST', redirect: 'manual',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookiePair },
    body: new URLSearchParams({ _csrf: csrf, email, password }),
  });
  const authenticatedCookie = (loginResponse.headers.getSetCookie?.()[0] ?? loginResponse.headers.get('set-cookie') ?? '').split(';', 1)[0];
  const session = authenticatedCookie.match(/^([^=]+)=(.+)$/);
  const responseHtml = loginResponse.status === 303 ? '' : await loginResponse.text();
  const loginMessage = responseHtml.match(/<p id="login-note"[^>]*>([\s\S]*?)<\/p>/)?.[1]?.replace(/<[^>]*>/g, '').trim() ?? '';
  if (loginResponse.status !== 303 || loginResponse.headers.get('location') !== '/dashboard' || !session) {
    throw new Error(`Synthetic HTTP login failed with status ${loginResponse.status}: ${loginMessage}`);
  }
  const cookieSet = await command('Network.setCookie', { name: session[1], value: session[2], url: origin, httpOnly: true, sameSite: 'Lax' });
  if (cookieSet.success === false) throw new Error('Edge rejected the temporary authenticated session cookie.');
  await navigate('/dashboard', 1440);
}
async function checkKeyboardFocus() {
  await navigate('/dashboard', 1440);
  await command('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9, nativeVirtualKeyCode: 9 });
  await command('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9, nativeVirtualKeyCode: 9 });
  await wait(80);
  const focus = await value(`(() => { const e=document.activeElement; const s=getComputedStyle(e); return {tag:e.tagName.toLowerCase(),href:e.getAttribute('href'),focusVisible:e.matches(':focus-visible'),outline:s.outlineStyle+':'+s.outlineWidth,boxShadow:s.boxShadow!=='none'}; })()`);
  diagnostics.keyboardFocus = focus;
  if (!focus.focusVisible || (focus.outline.endsWith(':0px') && !focus.boxShadow)) throw new Error(`Keyboard focus was not visibly indicated: ${JSON.stringify(focus)}`);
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
    await checkKeyboardFocus();
    await checkManagerInteractions();
    for (const [path, name] of paths) for (const width of [320, 375, 768, 1024, 1280, 1440]) await inspect(path, name, width);
    const outputData = { role, origin, syntheticDataOnly: true, observations, diagnostics };
    writeFileSync(join(output, 'inspection.json'), JSON.stringify(outputData, null, 2));
    const failures = observations.filter(row => row.horizontalOverflow || row.unlabelledControls > 0 || row.inlineScripts > 0 || row.inlineHandlers > 0 || row.mainCount !== 1 || row.h1Count !== 1);
    const expectedForbiddenHttpErrors = diagnostics.httpErrors.filter(item => role === 'technician' && item.url.endsWith('/technician/reports') && item.status === 403).length;
    const expectedForbiddenConsoleErrors = diagnostics.consoleErrors.filter(text => /status of 403 \(Forbidden\)/i.test(text)).length;
    const unexpectedHttpErrors = diagnostics.httpErrors.filter(item => !(role === 'technician' && item.url.endsWith('/technician/reports') && item.status === 403));
    const unexpectedConsoleErrors = diagnostics.consoleErrors.filter(text => !(role === 'technician' && /status of 403 \(Forbidden\)/i.test(text)));
    const forbiddenConsoleMismatch = expectedForbiddenHttpErrors !== expectedForbiddenConsoleErrors;
    if (failures.length || unexpectedConsoleErrors.length || forbiddenConsoleMismatch || diagnostics.javascriptExceptions.length || diagnostics.cspViolations.length || diagnostics.failedRequests.length || unexpectedHttpErrors.length) throw new Error(JSON.stringify({ failures, unexpectedConsoleErrors, forbiddenConsoleMismatch, diagnostics: { ...diagnostics, httpErrors: unexpectedHttpErrors } }, null, 2));
    console.log(JSON.stringify({ role, screens: observations.length, screenshotCount: observations.filter(row => row.viewport === 1440 || row.viewport === 375).length, overflows: observations.filter(row => row.horizontalOverflow).length, expectedForbiddenReports: role === 'technician', expectedForbiddenHttpErrors, expectedForbiddenConsoleErrors, cspViolations: diagnostics.cspViolations.length }, null, 2));
  } finally {
    await command('Browser.close').catch(() => {});
    socket?.close();
    browser.kill();
    await new Promise(resolve => {
      if (browser.exitCode !== null || browser.signalCode !== null) return resolve();
      browser.once('exit', resolve);
      setTimeout(resolve, 10000).unref();
    });
    rmSync(profile, { recursive: true, force: true, maxRetries: 10, retryDelay: 500 });
  }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
