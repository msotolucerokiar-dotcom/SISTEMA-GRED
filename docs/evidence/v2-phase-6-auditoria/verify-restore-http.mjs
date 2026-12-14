import { createHash } from 'node:crypto';
import { writeFile } from 'node:fs/promises';

const password = process.env.PHASE6_PASSWORD;
if (!password || password.length < 16) throw new Error('Set the ephemeral synthetic fixture password.');

function cookie(headers) {
  return (headers.getSetCookie?.()[0] ?? headers.get('set-cookie') ?? '').split(';', 1)[0];
}

async function login(origin, email) {
  const page = await fetch(`${origin}/`, { redirect: 'manual' });
  const initialCookie = cookie(page.headers);
  const html = await page.text();
  const csrf = html.match(/name="_csrf" value="([a-f0-9]+)"/)?.[1];
  if (!initialCookie || !csrf) throw new Error(`Missing initial CSRF/session at ${origin}`);
  const response = await fetch(`${origin}/login`, {
    method: 'POST', redirect: 'manual',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: initialCookie },
    body: new URLSearchParams({ _csrf: csrf, email, password }),
  });
  if (response.status !== 303 || response.headers.get('location') !== '/dashboard' || !cookie(response.headers)) {
    throw new Error(`Synthetic login failed at ${origin}: HTTP ${response.status}`);
  }
  return cookie(response.headers);
}

const restored = 'http://127.0.0.1:18087';
const source = 'http://127.0.0.1:18086';
const restoredWorker = await login(restored, 'phase6.worker04@example.invalid');
const requestPath = '/requests/CSI-2026-800100';
const requestResponse = await fetch(`${restored}${requestPath}`, { headers: { Cookie: restoredWorker } });
const requestHtml = await requestResponse.text();
if (requestResponse.status !== 200 || !requestHtml.includes('CSI-2026-800100')) throw new Error('Restored worker request is not usable.');

const attachment = await fetch(`${restored}/attachments/1`, { headers: { Cookie: restoredWorker } });
const attachmentBytes = Buffer.from(await attachment.arrayBuffer());
if (attachment.status !== 200 || attachment.headers.get('content-type') !== 'application/pdf' || attachmentBytes.subarray(0, 4).toString() !== '%PDF') {
  throw new Error(`Restored private attachment download failed: HTTP ${attachment.status}`);
}

const anonymous = await fetch(`${restored}/attachments/1`, { redirect: 'manual' });
const unrelatedWorker = await login(restored, 'phase6.worker01@example.invalid');
const denied = await fetch(`${restored}/attachments/1`, { headers: { Cookie: unrelatedWorker }, redirect: 'manual' });
if (anonymous.status !== 404 || denied.status !== 404) throw new Error(`Restored attachment access controls changed: anonymous=${anonymous.status}; unrelated=${denied.status}`);

const reportPath = '/csi/reports.csv?from=2026-06-14&to=2026-12-13';
const reportCookies = await Promise.all([
  login(source, 'phase6.manager@example.invalid'),
  login(restored, 'phase6.manager@example.invalid'),
]);
const [sourceReport, restoredReport] = await Promise.all([
  fetch(`${source}${reportPath}`, { headers: { Cookie: reportCookies[0] } }),
  fetch(`${restored}${reportPath}`, { headers: { Cookie: reportCookies[1] } }),
]);
const [sourceCsv, restoredCsv] = await Promise.all([sourceReport.text(), restoredReport.text()]);
const reportsMatch = sourceReport.status === 200 && restoredReport.status === 200 && sourceCsv === restoredCsv;
if (!reportsMatch) throw new Error(`Restored report differs: source=${sourceReport.status}; restored=${restoredReport.status}; same=${sourceCsv === restoredCsv}`);

const result = {
  restored_login: 'passed',
  restored_request: { status: requestResponse.status, code: 'CSI-2026-800100' },
  restored_attachment: {
    status: attachment.status,
    content_type: attachment.headers.get('content-type'),
    bytes: attachmentBytes.length,
    sha256: createHash('sha256').update(attachmentBytes).digest('hex'),
  },
  attachment_access: { anonymous_status: anonymous.status, unrelated_worker_status: denied.status },
  report_csv: {
    source_status: sourceReport.status,
    restored_status: restoredReport.status,
    bytes: Buffer.byteLength(restoredCsv),
    sha256: createHash('sha256').update(restoredCsv).digest('hex'),
    matches_source: reportsMatch,
  },
  credentials_saved: false,
};
await writeFile(new URL('./backup-http-verification.json', import.meta.url), `${JSON.stringify(result, null, 2)}\n`);
console.log(JSON.stringify(result, null, 2));
