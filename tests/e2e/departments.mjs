// Browser test: department management, live statistics, security and mobile layouts.
// Playwright-core + installed Microsoft Edge, against a LOCAL server (127.0.0.1:8000).
//   node tests/e2e/departments.mjs .env <screenshot-dir>
// Creates "E2E Dept <ts>" records and deletes them again; existing data is only read.
import { chromium } from 'playwright-core';
import fs from 'node:fs';

const [envPath, shotDir] = process.argv.slice(2);
const env = Object.fromEntries(fs.readFileSync(envPath, 'utf8').split(/\r?\n/)
  .map(l => l.match(/^([A-Z_]+)=(.*)$/)).filter(Boolean).map(m => [m[1], m[2].replace(/^["']|["']$/g, '')]));
const BASE = 'http://127.0.0.1:8000';
const TS = Date.now();
const DEPT = `E2E Dept ${TS}`;
const results = [];
const issues = [];
const check = (name, ok, detail = '') => { results.push({ name, ok: !!ok, detail }); console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${detail ? ' — ' + detail : ''}`); };
const expected404 = new Set();

const browser = await chromium.launch({ channel: 'msedge', headless: true });
const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
const page = await ctx.newPage();
page.on('console', m => { if (m.type() === 'error' && !m.text().includes('404') && !m.text().includes('419')) issues.push(`console: ${m.text()}`); });
page.on('pageerror', e => issues.push(`page error: ${e.message}`));
page.on('response', r => { if (r.status() >= 500) issues.push(`HTTP ${r.status()} ${r.url()}`); if (r.status() === 404 && !expected404.has(r.url())) issues.push(`unexpected 404 ${r.url()}`); });

const overflow = p => p.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
const stat = async label => Number((await page.locator(`p:text-is("${label}") + p`).innerText()).trim());
const dashboard = async () => { await page.goto(BASE + '/admin'); return { departments: await stat('Total Departments'), total: await stat('Total Announcements'), published: await stat('Published'), drafts: await stat('Drafts') }; };
const homeStats = async () => {
  await page.goto(BASE + '/');
  const card = l => page.locator('p', { hasText: l }).first().locator('xpath=following-sibling::p[1]');
  return { departments: Number(await card('Academic Excellence').innerText()), published: Number(await card('Official Updates').innerText()) };
};

// ---------------------------------------------------------------- public department detail
await page.goto(BASE + '/departments');
const firstCard = page.locator('main article').first();
const firstName = (await firstCard.locator('h2').innerText()).trim();
await firstCard.getByRole('link', { name: /View department/ }).click();
check('[public] department card opens detail page', /\/departments\/\d+$/.test(page.url()) && await page.getByRole('heading', { level: 1, name: firstName }).isVisible());
check('[public] department detail lists its published announcements or empty state',
  (await page.locator('main article').count()) > 0 || await page.getByText('No announcements yet').isVisible());
await page.screenshot({ path: `${shotDir}/dept-detail-desktop.png`, fullPage: true });
const r404 = BASE + '/departments/999999'; expected404.add(r404);
check('[public] unknown department → 404', (await page.goto(r404)).status() === 404);

// ---------------------------------------------------------------- CSRF
// Laravel 13 (PreventRequestForgery) trusts browser requests marked "Sec-Fetch-Site: same-origin";
// every other request (cross-site, no Fetch Metadata) must carry a valid token. Simulate attacks:
const attack = async (path, form) => (await page.request.post(BASE + path, {
  form, maxRedirects: 0, headers: { 'Sec-Fetch-Site': 'cross-site', Origin: 'https://evil.example' },
})).status();
check('[security] cross-site POST without CSRF token → 419', (await attack('/admin/login', { email: 'a@b.c', password: 'x' })) === 419);

// ---------------------------------------------------------------- login
await page.goto(BASE + '/admin/departments');
check('[security] guest direct URL /admin/departments → login', page.url() === BASE + '/admin/login');
await page.fill('#email', env.ADMIN_EMAIL);
await page.fill('#password', env.ADMIN_PASSWORD);
await page.click('button[type=submit]');
check('[admin] login → intended departments page', page.url() === BASE + '/admin/departments');
if (page.url() !== BASE + '/admin/departments') { console.log('Login failed; aborting.'); await browser.close(); process.exit(1); }

const tamper = await attack('/admin/departments', { _token: 'forged', name: 'Forged', description: 'x' });
check('[security] logged-in cross-site POST with forged token → 419 (session cookie present)', tamper === 419, `got ${tamper}`);

const before = await dashboard();
const homeBefore = await homeStats();
check('[stats] homepage stats equal dashboard (departments / public announcements)', homeBefore.departments === before.departments && homeBefore.published === before.published, JSON.stringify({ homeBefore, before }));

// ---------------------------------------------------------------- create department (validation first)
await page.goto(BASE + '/admin/departments');
await page.getByRole('link', { name: 'Create Department' }).click();
await page.evaluate(() => document.querySelectorAll('[required],[minlength],[maxlength]').forEach(e => { e.removeAttribute('required'); e.removeAttribute('minlength'); e.removeAttribute('maxlength'); }));
await page.click('button:text("Create Department")');
check('[validation] empty department rejected', await page.getByText('The name field is required.').isVisible() && await page.getByText('The description field is required.').isVisible());

await page.evaluate(() => document.querySelectorAll('[required],[minlength],[maxlength]').forEach(e => { e.removeAttribute('required'); e.removeAttribute('minlength'); e.removeAttribute('maxlength'); }));
await page.fill('#name', firstName.toUpperCase());
await page.fill('#description', 'x'.repeat(6000));
await page.click('button:text("Create Department")');
check('[validation] duplicate name (different case) + over-long description rejected, no 500',
  await page.getByText('A department with this name already exists.').isVisible() && await page.getByText(/description field must not be greater than 5000/).isVisible());
await page.screenshot({ path: `${shotDir}/dept-validation.png`, fullPage: true });

await page.fill('#name', DEPT);
await page.fill('#description', 'Created by the browser test.');
await page.click('button:text("Create Department")');
check('[admin] department created + flash', page.url() === BASE + '/admin/departments' && await page.getByText('Department created successfully.').isVisible() && await page.getByText(DEPT, { exact: true }).first().isVisible());
let after = await dashboard();
check('[stats] dashboard department count +1 after create', after.departments === before.departments + 1, `${before.departments} → ${after.departments}`);
check('[stats] homepage department count +1 after create', (await homeStats()).departments === before.departments + 1);

await page.goto(BASE + '/departments');
check('[public] new department on /departments', await page.getByRole('heading', { name: DEPT }).isVisible());
await page.getByRole('link', { name: DEPT }).click();
const deptUrl = page.url();
check('[public] new department detail page', await page.getByRole('heading', { level: 1, name: DEPT }).isVisible() && await page.getByText('No announcements yet').isVisible());

// ---------------------------------------------------------------- edit department
await page.goto(BASE + '/admin/departments');
await page.locator('tr', { hasText: DEPT }).getByRole('link', { name: /^Edit/ }).click();
check('[admin] department edit form prefilled', (await page.inputValue('#name')) === DEPT);
await page.fill('#name', DEPT + ' Renamed');
await page.fill('#description', 'Edited description.');
await page.click('button:text("Save Changes")');
check('[admin] department updated + flash', await page.getByText('Department updated successfully.').isVisible() && await page.getByText(DEPT + ' Renamed', { exact: true }).first().isVisible());
await page.goto(deptUrl);
check('[public] edit reflected on detail page (same URL)', await page.getByRole('heading', { level: 1, name: DEPT + ' Renamed' }).isVisible() && await page.getByText('Edited description.').isVisible());

// ---------------------------------------------------------------- announcement in this department
await page.goto(BASE + '/admin/announcements/create');
const ANN = `E2E Dept Announcement ${TS}`;
await page.fill('#title', ANN);
await page.selectOption('#department_id', { label: DEPT + ' Renamed' });
await page.selectOption('#status', 'published');
await page.fill('#content', 'Belongs to the renamed department.');
await page.click('button:text("Create Announcement")');
check('[admin] announcement created in the new department', await page.getByText('Announcement created successfully.').isVisible());
after = await dashboard();
check('[stats] total and published +1 after publishing', after.total === before.total + 1 && after.published === before.published + 1, JSON.stringify(after));
await page.goto(deptUrl);
check('[public] department page lists its announcement', await page.getByRole('link', { name: ANN }).isVisible() && await page.getByText('1 published announcement').isVisible());
await page.getByRole('link', { name: ANN }).click();
check('[public] announcement detail links back to the correct department', await page.getByRole('link', { name: DEPT + ' Renamed' }).isVisible());

// Long content → validation error, not a crash
await page.goto(BASE + '/admin/announcements/create');
await page.fill('#title', 'Too long');
await page.fill('#content', 'y'.repeat(20000));
await page.click('button:text("Create Announcement")');
check('[validation] 20,000-char announcement rejected without 500', await page.getByText(/content field must not be greater than 15000/).isVisible());
await page.fill('#title', 'Bad date');
await page.fill('#content', 'ok');
await page.fill('#published_at', '2045-01-01T10:00');
await page.click('button:text("Create Announcement")');
check('[validation] out-of-range publication date rejected', await page.getByText(/must be a date before 2038-01-01/).isVisible());

// ---------------------------------------------------------------- delete protection, then delete
await page.goto(BASE + '/admin/departments');
const row = page.locator('tr', { hasText: DEPT + ' Renamed' });
check('[admin] delete disabled while department has announcements', await row.getByRole('button', { name: /^Delete/ }).isDisabled());
const forced = await page.evaluate(async ({ b, id }) => {
  const token = document.querySelector('input[name=_token]').value;
  const r = await fetch(`${b}/admin/departments/${id}`, { method: 'POST', redirect: 'follow', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: `_token=${encodeURIComponent(token)}&_method=DELETE` });
  return (await r.text()).includes('Cannot delete');
}, { b: BASE, id: deptUrl.split('/').pop() });
check('[security] forced DELETE request still refused by server', forced);

await page.goto(BASE + '/admin/announcements');
page.once('dialog', d => d.accept());
await page.locator('tr', { hasText: ANN }).getByRole('button', { name: /^Delete/ }).click();
await page.waitForURL(BASE + '/admin/announcements');
check('[admin] announcement deleted', !(await page.getByText(ANN, { exact: true }).count()));

await page.goto(BASE + '/admin/departments');
let dialogMsg = '';
page.once('dialog', d => { dialogMsg = d.message(); d.accept(); });
await page.locator('tr', { hasText: DEPT + ' Renamed' }).getByRole('button', { name: /^Delete/ }).click();
await page.waitForURL(BASE + '/admin/departments');
check('[admin] empty department deleted after confirmation', dialogMsg.includes('Are you sure') && await page.getByText('Department deleted successfully.').isVisible() && !(await page.getByText(DEPT + ' Renamed', { exact: true }).count()));
expected404.add(deptUrl);
check('[public] deleted department detail → 404', (await page.goto(deptUrl)).status() === 404);
await page.goto(BASE + '/departments');
check('[public] deleted department gone from list', !(await page.getByText(DEPT, { exact: false }).count()));

after = await dashboard();
check('[stats] dashboard back to original numbers after deletes', JSON.stringify(after) === JSON.stringify(before), `${JSON.stringify(before)} → ${JSON.stringify(after)}`);
const homeAfter = await homeStats();
check('[stats] homepage back to original numbers', JSON.stringify(homeAfter) === JSON.stringify(homeBefore));

// ---------------------------------------------------------------- mobile layouts (375 px)
await page.setViewportSize({ width: 375, height: 812 });
const mobilePages = [
  ['/', 'home'], ['/departments', 'departments'], [deptUrl.replace(/\d+$/, '1'), 'department-detail'],
  ['/announcements', 'announcements'], ['/announcements/1', 'announcement-detail'],
  ['/admin', 'admin-dashboard'], ['/admin/departments', 'admin-departments'], ['/admin/departments/create', 'admin-department-form'],
  ['/admin/announcements', 'admin-announcements'], ['/admin/announcements/create', 'admin-announcement-form'],
];
for (const [path, name] of mobilePages) {
  const url = path.startsWith('http') ? path : BASE + path;
  const r = await page.goto(url);
  const ok = r.status() === 200 && !(await overflow(page));
  check(`[mobile] ${name} fits 375 px (200, no horizontal scroll)`, ok, ok ? '' : `status ${r.status()}, scrollWidth ${await page.evaluate(() => document.documentElement.scrollWidth)}`);
  await page.screenshot({ path: `${shotDir}/m-${name}.png`, fullPage: true });
}
await page.goto(BASE + '/admin/departments/create');
check('[mobile] admin form inputs fit the screen', await page.evaluate(() => [...document.querySelectorAll('input,textarea,select,button')].every(e => e.getBoundingClientRect().right <= window.innerWidth + 1)));

// ---------------------------------------------------------------- logout
await page.setViewportSize({ width: 1366, height: 900 });
await page.goto(BASE + '/admin');
await page.getByRole('button', { name: 'Logout' }).click();
await page.goto(BASE + '/admin/departments/create');
check('[security] after logout, admin CRUD route redirects to login', page.url() === BASE + '/admin/login');

await browser.close();
const failed = results.filter(r => !r.ok);
console.log(`\n${results.length - failed.length}/${results.length} checks passed; ${issues.length} unexpected browser issues`);
issues.forEach(i => console.log('  ISSUE ' + i));
process.exit(failed.length ? 1 : 0);
