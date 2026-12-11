const { spawn } = require('node:child_process');
const { existsSync, mkdirSync, readFileSync, writeFileSync } = require('node:fs');
const { join } = require('node:path');
const { tmpdir } = require('node:os');

const origin = 'http://127.0.0.1:18083';
const email = process.env.PHASE3_VISUAL_EMAIL;
const password = process.env.PHASE3_VISUAL_PASSWORD;
const edge = process.env.CSI_EDGE ?? 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const returnedTask = process.env.PHASE3_RETURNED_TASK;
if (!email || !password || !returnedTask) throw new Error('Set ephemeral synthetic login and task ID environment variables.');

const output = join(__dirname, 'visual', 'practitioner');
mkdirSync(output, { recursive: true });
const profile = join(tmpdir(), `gred-phase3-browser-${process.pid}`);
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
    if (existsSync(file)) {
      try { return Number(readFileSync(file, 'utf8').split(/\r?\n/)[0]); } catch (error) { if (error.code !== 'EBUSY' && error.code !== 'EPERM') throw error; }
    }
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
  throw new Error(`Page did not settle: ${await value('location.href').catch(() => 'unknown')}`);
}
async function navigate(path) {
  await call('Page.navigate', { url: `${origin}${path}` });
  await waitFor('document.readyState === "complete" && !!document.body');
  await sleep(200);
}
async function inspect(path, name, width, height = 900, capture = true) {
  await call('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 600 });
  await navigate(path);
  const result = await value(`(() => {
    const doc=document.documentElement, body=document.body;
    const active=document.querySelector('[aria-current="page"]');
    const controls=[...document.querySelectorAll('input:not([type="hidden"]),select,textarea')];
    const unnamed=controls.filter(x=>!(x.getAttribute('aria-label')||x.getAttribute('aria-labelledby')||x.labels?.length||x.title));
    return {route:location.pathname+location.search,title:document.querySelector('h1')?.innerText?.trim()||document.title,viewport:innerWidth,documentWidth:doc.scrollWidth,horizontalOverflow:doc.scrollWidth>innerWidth+1,activeNavigation:active?.innerText?.trim()||null,responseStatus:performance.getEntriesByType('navigation')[0]?.responseStatus||null,mainCount:document.querySelectorAll('main').length,navCount:document.querySelectorAll('nav').length,h1Count:document.querySelectorAll('h1').length,language:doc.lang,unlabelledControls:unnamed.length,interLoaded:document.fonts.check('16px Inter'),font:getComputedStyle(body).fontFamily,overflowCandidates:[...document.querySelectorAll('body *')].filter(x=>x.scrollWidth>x.clientWidth+8&&!['hidden','clip','auto','scroll'].includes(getComputedStyle(x).overflowX)).slice(0,5).map(x=>({tag:x.tagName,id:x.id,width:x.scrollWidth,client:x.clientWidth}))};
  })()`);
  result.expectedStatus = 200;
  observations.push(result);
  if (capture) {
    const screenshot = await call('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    writeFileSync(join(output, `${name}-${width}.png`), Buffer.from(screenshot.data, 'base64'));
  }
}

async function main() {
  try {
    const devtools = await port();
    const targetResponse = await fetch(`http://127.0.0.1:${devtools}/json/new?about:blank`, { method: 'PUT' });
    if (!targetResponse.ok) throw new Error(`Could not open Edge page: ${targetResponse.status}`);
    const target = await targetResponse.json();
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
      ['/dashboard', 'inicio'], ['/intern/tasks', 'mis-tareas'], [`/intern/tasks/${returnedTask}`, 'detalle-correccion'], ['/intern/activity', 'mi-actividad'], ['/profile', 'perfil'], ['/notifications', 'notificaciones'],
    ];
    for (const [path, name] of paths) await inspect(path, name, 1440, 1000, true);
    for (const [path, name] of paths.slice(0, 4)) for (const width of [320, 375, 768, 1024, 1280]) await inspect(path, name, width, 900, true);
    await navigate('/dashboard');
    await call('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    await call('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    const focus = await value(`(() => {const e=document.activeElement,c=getComputedStyle(e);return {element:e.tagName,text:(e.innerText||e.textContent||'').trim().slice(0,60),visible:e.matches(':focus-visible'),outline:c.outlineStyle,width:c.outlineWidth,color:c.outlineColor}})()`);
    await call('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    const reducedMotion = await value(`matchMedia('(prefers-reduced-motion: reduce)').matches`);
    const failures = observations.filter(x => x.horizontalOverflow || (x.responseStatus && x.responseStatus !== 200) || x.unlabelledControls > 0);
    const report = { role: 'Practicante CSI', origin, capturedAt: new Date().toISOString(), method: 'Edge headless, autenticación de formulario, sesión real y datos sintéticos en Compose temporal.', viewports: [320, 375, 768, 1024, 1280, 1440], observations, keyboardFocus: focus, reducedMotion: { emulationApplied: reducedMotion }, diagnostics, failures };
    writeFileSync(join(output, 'inspection.json'), JSON.stringify(report, null, 2));
    console.log(JSON.stringify({ screens: observations.length, overflow: observations.filter(x => x.horizontalOverflow).length, unnamedControls: observations.reduce((n,x)=>n+x.unlabelledControls,0), consoleErrors: diagnostics.consoleErrors.length, javascriptExceptions: diagnostics.javascriptExceptions.length, failedRequests: diagnostics.failedRequests.length, failures }, null, 2));
    if (failures.length || diagnostics.consoleErrors.length || diagnostics.javascriptExceptions.length || diagnostics.failedRequests.length || diagnostics.httpErrors.length) process.exitCode = 1;
  } finally { try { socket?.close(); } catch {} browser.kill(); }
}
main().catch(error => { console.error(error.stack ?? error); process.exitCode = 1; });
