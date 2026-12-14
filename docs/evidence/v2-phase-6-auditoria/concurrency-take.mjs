const base = process.env.PHASE6_ORIGIN ?? 'http://127.0.0.1:18086';
const password = process.env.PHASE6_PASSWORD;
let code = process.env.PHASE6_REQUEST_CODE ?? '';
if (!password) throw new Error('Set the ephemeral synthetic fixture password.');

function setCookie(headers) {
  return (headers.getSetCookie?.()[0] ?? headers.get('set-cookie') ?? '').split(';', 1)[0];
}
async function login(email) {
  const home = await fetch(`${base}/`, { redirect: 'manual' });
  const initialCookie = setCookie(home.headers);
  const html = await home.text();
  const csrf = html.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1];
  if (!initialCookie || !csrf) throw new Error('Could not prepare a synthetic session.');
  const response = await fetch(`${base}/login`, {
    method: 'POST', redirect: 'manual',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: initialCookie },
    body: new URLSearchParams({ _csrf: csrf, email, password }),
  });
  const cookie = setCookie(response.headers);
  if (response.status !== 303 || !cookie) throw new Error(`Synthetic profile login failed: HTTP ${response.status}.`);
  return cookie;
}
async function prepare(cookie) {
  const response = await fetch(`${base}/technician/available`, { headers: { Cookie: cookie } });
  const html = await response.text();
  const csrf = html.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1];
  if (response.status !== 200 || !csrf) throw new Error(`Synthetic technician could not open the available-work list: HTTP ${response.status}.`);
  return { csrf, codes: [...new Set(html.match(/(?:SOL|CSI)-\d{4}-\d+/g) ?? [])] };
}

const identities = ['phase6.technician01@example.invalid', 'phase6.technician02@example.invalid'];
const cookies = await Promise.all(identities.map(login));
const prepared = await Promise.all(cookies.map(prepare));
if (!code) code = prepared[0].codes.find(candidate => prepared[1].codes.includes(candidate)) ?? '';
if (!code || prepared.some(item => !item.codes.includes(code))) throw new Error('No shared eligible synthetic request was visible to both technicians.');
const tokens = prepared.map(item => item.csrf);
const started = performance.now();
const results = await Promise.all(cookies.map(async (cookie, i) => {
  const response = await fetch(`${base}/technician/available/${code}/take`, {
    method: 'POST', redirect: 'manual',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookie },
    body: new URLSearchParams({ _csrf: tokens[i] }),
  });
  return { status: response.status, location: response.headers.get('location') };
}));
const output = { scenario: 'two independent technicians simultaneously take one synthetic request', code, statuses: results.map(x => x.status).sort(), elapsed_ms: Number((performance.now() - started).toFixed(2)), only_one_winner: results.filter(x => x.status === 303).length === 1 && results.filter(x => [409, 422].includes(x.status)).length === 1, no_credentials_saved: true };
console.log(JSON.stringify(output, null, 2));
if (!output.only_one_winner) process.exitCode = 1;
