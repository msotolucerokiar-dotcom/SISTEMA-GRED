const base = process.env.PHASE6_ORIGIN ?? 'http://127.0.0.1:18086';
const password = process.env.PHASE6_PASSWORD;
const email = 'phase6.worker01@example.invalid';
if (!password) throw new Error('Set the ephemeral synthetic fixture password.');

function setCookie(headers) { return (headers.getSetCookie?.()[0] ?? headers.get('set-cookie') ?? '').split(';', 1)[0]; }
async function login() {
  const home = await fetch(`${base}/`, { redirect: 'manual' });
  const initialCookie = setCookie(home.headers);
  const html = await home.text();
  const csrf = html.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1];
  if (!initialCookie || !csrf) throw new Error('Could not prepare a synthetic session.');
  const response = await fetch(`${base}/login`, { method: 'POST', redirect: 'manual', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: initialCookie }, body: new URLSearchParams({ _csrf: csrf, email, password }) });
  const cookie = setCookie(response.headers);
  if (response.status !== 303 || !cookie) throw new Error(`Synthetic worker login failed: HTTP ${response.status}.`);
  return cookie;
}
async function form(cookie) {
  const response = await fetch(`${base}/requests/new`, { headers: { Cookie: cookie } });
  const html = await response.text();
  const csrf = html.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1];
  const token = html.match(/name="submission_token" value="([a-f0-9]{64})"/)?.[1];
  const area = html.match(/<select[^>]*name="area"[^>]*>[\s\S]*?<option value="(\d+)"[^>]*selected/)?.[1]
    ?? html.match(/<select[^>]*name="area"[^>]*>[\s\S]*?<option value="(\d+)"/)?.[1];
  if (response.status !== 200 || !csrf || !token || !area) throw new Error('Could not read CSRF, submission token and area from the synthetic worker form.');
  return { csrf, token, area };
}

const cookies = await Promise.all([login(), login()]);
const forms = await Promise.all(cookies.map(form));
const token = forms[0].token;
const title = `Synthetic idempotency race ${Date.now()}`;
const started = performance.now();
const responses = await Promise.all(forms.map(async (item, i) => {
  const response = await fetch(`${base}/requests/new`, { method: 'POST', redirect: 'manual', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookies[i] }, body: new URLSearchParams({ _csrf: item.csrf, submission_token: token, title, description: 'Synthetic simultaneous submission; contains no personal information.', area: item.area, work_impact: 'no' }) });
  return { status: response.status, location: response.headers.get('location') };
}));
const output = { scenario: 'same worker idempotency token submitted simultaneously in two independent sessions', statuses: responses.map(item => item.status), locations_match: responses[0].location === responses[1].location, same_request: responses[0].location?.match(/CSI-[0-9]{4}-[0-9]+/)?.[0] ?? null, elapsed_ms: Number((performance.now() - started).toFixed(2)), one_request_created: responses.every(item => item.status === 303) && responses[0].location === responses[1].location, no_credentials_saved: true };
console.log(JSON.stringify(output, null, 2));
if (!output.one_request_created) process.exitCode = 1;
