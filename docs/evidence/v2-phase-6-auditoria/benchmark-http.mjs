const base = process.env.PHASE6_ORIGIN ?? 'http://127.0.0.1:18086';
const email = process.env.PHASE6_EMAIL;
const password = process.env.PHASE6_PASSWORD;
if (!email || !password) throw new Error('Set the synthetic manager credentials in the process environment.');

function cookieFrom(headers) {
  const line = headers.getSetCookie?.()[0] ?? headers.get('set-cookie') ?? '';
  return line.split(';', 1)[0];
}
async function login() {
  const landing = await fetch(`${base}/`, { redirect: 'manual' });
  const cookie = cookieFrom(landing.headers);
  const html = await landing.text();
  const csrf = html.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1] ?? '';
  if (!cookie || !csrf) throw new Error('Login page did not issue temporary session/CSRF values.');
  const response = await fetch(`${base}/login`, {
    method: 'POST', redirect: 'manual',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookie },
    body: new URLSearchParams({ _csrf: csrf, email, password }),
  });
  const nextCookie = cookieFrom(response.headers);
  if (response.status !== 303 || response.headers.get('location') !== '/dashboard' || !nextCookie) throw new Error(`Synthetic login failed: HTTP ${response.status}.`);
  return nextCookie;
}
async function request(path, cookie) {
  const start = performance.now();
  const response = await fetch(`${base}${path}`, { headers: { Cookie: cookie }, redirect: 'manual', cache: 'no-store' });
  const body = await response.arrayBuffer();
  return { status: response.status, duration_ms: performance.now() - start, bytes: body.byteLength };
}
function percentile(values, fraction) {
  const sorted = [...values].sort((a, b) => a - b);
  return sorted[Math.min(sorted.length - 1, Math.ceil(sorted.length * fraction) - 1)];
}
async function measure(name, path, cookie, iterations) {
  await request(path, cookie);
  const samples = [];
  const statuses = new Set();
  const sizes = new Set();
  for (let i = 0; i < iterations; i++) {
    const result = await request(path, cookie);
    samples.push(result.duration_ms);
    statuses.add(result.status);
    sizes.add(result.bytes);
  }
  return { name, path, iterations, status: [...statuses], response_bytes: [...sizes], median_ms: Number(percentile(samples, 0.50).toFixed(2)), p95_ms: Number(percentile(samples, 0.95).toFixed(2)) };
}

const cookie = await login();
const period = 'from=2026-11-14&to=2026-12-13';
const scenarios = [
  ['manager_dashboard', '/dashboard', 15],
  ['request_list', '/csi/requests?view=all&per_page=10', 15],
  ['request_search', '/csi/requests?view=all&search=synthetic%20audit%20request%20009999&per_page=10', 15],
  ['request_detail', '/csi/requests/CSI-2026-800051', 15],
  ['report_summary', `/csi/reports?${period}`, 10],
  ['report_csv', `/csi/reports.csv?${period}`, 5],
  ['report_pdf', `/csi/reports.pdf?${period}`, 5],
];
const endpoints = [];
for (const [name, path, iterations] of scenarios) endpoints.push(await measure(name, path, cookie, iterations));

const concurrency = [];
for (const count of [5, 10, 20]) {
  const sessions = await Promise.all(Array.from({ length: count }, () => login()));
  const rounds = [];
  for (let round = 0; round < 5; round++) {
    const start = performance.now();
    const results = await Promise.all(sessions.map(session => request('/dashboard', session)));
    rounds.push({ wall_ms: performance.now() - start, failures: results.filter(x => x.status !== 200).length, status_set: [...new Set(results.map(x => x.status))] });
  }
  const times = rounds.map(x => x.wall_ms);
  concurrency.push({ concurrent_sessions: count, rounds: rounds.length, median_wall_ms: Number(percentile(times, 0.5).toFixed(2)), p95_wall_ms: Number(percentile(times, 0.95).toFixed(2)), failed_responses: rounds.reduce((sum, x) => sum + x.failures, 0), status_sets: rounds.map(x => x.status_set) });
}

console.log(JSON.stringify({
  node: process.version,
  base,
  fixture: 'synthetic only; manager identity and credentials are not included',
  started_at: new Date().toISOString(),
  endpoints,
  concurrency,
}, null, 2));
