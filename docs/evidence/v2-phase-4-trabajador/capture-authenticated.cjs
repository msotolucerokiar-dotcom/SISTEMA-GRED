const { spawn } = require('node:child_process');
const { existsSync, mkdirSync, readFileSync, writeFileSync } = require('node:fs');
const { join } = require('node:path');
const { tmpdir } = require('node:os');

const origin = 'http://127.0.0.1:18084';
const email = process.env.PHASE4_VISUAL_EMAIL;
const password = process.env.PHASE4_VISUAL_PASSWORD;
const activeCode = process.env.PHASE4_ACTIVE_CODE;
const resolvedCode = process.env.PHASE4_RESOLVED_CODE;
const edge = process.env.CSI_EDGE ?? 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
if (!email || !password || !activeCode || !resolvedCode) throw new Error('Set temporary synthetic worker credentials and case codes in the process environment.');

const output = join(__dirname, 'visual', 'worker');
mkdirSync(output, { recursive: true });
const profile = join(tmpdir(), `gred-phase4-browser-${process.pid}`);
const browser = spawn(edge, ['--headless=new', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore', windowsHide: true });
let socket;
let id = 0;
const pending = new Map();
const diagnostics = { consoleErrors: [], javascriptExceptions: [], failedRequests: [], httpErrors: [] };
const observations = [];
const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));

async function port() {
  const file = join(profile, 'DevToolsActivePort');
  for (let i = 0; i < 100; i++) {
    if (existsSync(file)) return Number(readFileSync(file, 'utf8').split(/\r?\n/)[0]);
    await sleep(150);
  }
  throw new Error('Edge DevTools endpoint did not start.');
}
async function call(method, params = {}) {
  const commandId = ++id;
  return new Promise((resolve, reject) => {
    const timeout = setTimeout(() => { pending.delete(commandId); reject(new Error(`CDP timeout: ${method}`)); }, 15000);
    pending.set(commandId, { resolve, reject, timeout });
    socket.send(JSON.stringify({ id: commandId, method, params }));
  });
}
async function value(expression) {
  const result = await call('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
  if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description ?? result.exceptionDetails.text);
  return result.result?.value;
}
async function waitFor(expression) {
  for (let i = 0; i < 100; i++) { try { if (await value(expression)) return; } catch {} await sleep(100); }
  throw new Error(`Page did not settle at ${await value('location.href').catch(() => 'unknown')}`);
}
async function navigate(path) {
  await call('Page.navigate', { url: `${origin}${path}` });
  await waitFor('document.readyState === "complete" && !!document.body');
  await sleep(150);
}
async function inspect(path, name, width) {
  await call('Emulation.setDeviceMetricsOverride', { width, height: 1000, deviceScaleFactor: 1, mobile: width < 600 });
  await navigate(path);
  const result = await value(`(() => { const doc=document.documentElement, body=document.body; const controls=[...document.querySelectorAll('input:not([type="hidden"]),select,textarea')]; return {route:location.pathname+location.search,title:document.querySelector('h1')?.innerText?.trim()||document.title,viewport:innerWidth,documentWidth:doc.scrollWidth,horizontalOverflow:doc.scrollWidth>innerWidth+1,unlabelledControls:controls.filter(x=>!(x.getAttribute('aria-label')||x.getAttribute('aria-labelledby')||x.labels?.length||x.title)).length,interLoaded:document.fonts.check('16px Inter'),mainCount:document.querySelectorAll('main').length,h1Count:document.querySelectorAll('h1').length}; })()`);
  await call('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab' });
  await call('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab' });
  const firstTabFocus = await value('document.activeElement?.getAttribute("href") || document.activeElement?.outerHTML?.slice(0,120) || null');
  result.firstTabFocus = firstTabFocus;
  await value('document.activeElement?.blur()');
  result.expectedStatus = 200;
  observations.push(result);
  const screenshot = await call('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
  writeFileSync(join(output, `${name}-${width}.png`), Buffer.from(screenshot.data, 'base64'));
}

async function main() {
  try {
    const devtools = await port();
    const response = await fetch(`http://127.0.0.1:${devtools}/json/new?about:blank`, { method: 'PUT' });
    if (!response.ok) throw new Error(`Could not open Edge page: ${response.status}`);
    const target = await response.json();
    socket = new WebSocket(target.webSocketDebuggerUrl);
    socket.addEventListener('message', event => {
      const message = JSON.parse(event.data);
      if (message.method === 'Log.entryAdded' && message.params.entry.level === 'error') diagnostics.consoleErrors.push(message.params.entry.text);
      if (message.method === 'Runtime.exceptionThrown') diagnostics.javascriptExceptions.push(message.params.exceptionDetails.text);
      if (message.method === 'Network.loadingFailed') diagnostics.failedRequests.push(message.params.errorText);
      if (message.method === 'Network.responseReceived' && message.params.response.status >= 400) diagnostics.httpErrors.push({ status: message.params.response.status, url: message.params.response.url });
      const item = pending.get(message.id);
      if (!item) return;
      clearTimeout(item.timeout); pending.delete(message.id);
      if (message.error) item.reject(new Error(message.error.message)); else item.resolve(message.result);
    });
    await new Promise((resolve, reject) => { socket.addEventListener('open', resolve, { once: true }); socket.addEventListener('error', reject, { once: true }); });
    await call('Page.enable'); await call('Runtime.enable'); await call('Log.enable'); await call('Network.enable');
    await navigate('/#acceso');
    await value(`(() => { const c=${JSON.stringify({ email, password })}; document.querySelector('#email').value=c.email; document.querySelector('#password').value=c.password; document.querySelector('#login-form').requestSubmit(); return true; })()`);
    await waitFor('location.pathname === "/dashboard"');
    const paths = [
      ['/dashboard', 'inicio'], ['/requests/new', 'nueva-solicitud'], ['/requests', 'mis-solicitudes'],
      [`/requests/${encodeURIComponent(activeCode)}`, 'detalle-activo'], [`/requests/${encodeURIComponent(resolvedCode)}`, 'detalle-resuelto'],
      ['/profile', 'perfil'], ['/notifications', 'notificaciones'],
    ];
    for (const [path, name] of paths) for (const width of [320, 375, 768, 1024, 1280, 1440]) await inspect(path, name, width);
    const report = { observations, diagnostics, sizes: [320, 375, 768, 1024, 1280, 1440], data: 'synthetic' };
    writeFileSync(join(output, 'inspection.json'), JSON.stringify(report, null, 2) + '\n');
    if (observations.some(item => item.horizontalOverflow || item.unlabelledControls || !item.interLoaded || item.firstTabFocus !== '#contenido' || item.mainCount !== 1 || item.h1Count !== 1) || diagnostics.consoleErrors.length || diagnostics.javascriptExceptions.length || diagnostics.failedRequests.length || diagnostics.httpErrors.length) {
      throw new Error('Visual inspection failed. Review inspection.json.');
    }
    console.log(JSON.stringify({ routes: paths.length, observations: observations.length, diagnostics }));
  } finally {
    try { socket?.close(); } catch {}
    browser.kill();
  }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
