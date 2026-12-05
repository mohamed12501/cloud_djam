// Browser end-to-end test (Playwright-core + installed Microsoft Edge). Not part of the PHPUnit suite.
// Run against a local server (php artisan serve on 127.0.0.1:8000):
//   npm i --no-save playwright-core@1   (or install it in a separate folder)
//   node tests/e2e/run.mjs .env <screenshot-dir> '{"departments":6,"total":8,"published":7,"drafts":1}'
// The last argument must be the CURRENT MySQL counts (the dashboard is compared against them).
// It creates one 'E2E Browser Test <timestamp>' announcement and deletes it again.
import { chromium } from 'playwright-core';
import fs from 'node:fs';

const [envPath, shotDir, countsJson] = process.argv.slice(2);
const env = Object.fromEntries(fs.readFileSync(envPath, 'utf8').split(/\r?\n/)
  .map(l => l.match(/^([A-Z_]+)=(.*)$/)).filter(Boolean).map(m => [m[1], m[2].replace(/^["']|["']$/g, '')]));
const dbCounts = JSON.parse(countsJson);
const BASE = 'http://127.0.0.1:8000';
const results = [];
const issues = [];
const check = (name, ok, detail = '') => { results.push({ name, ok: !!ok, detail }); console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${detail ? ' — ' + detail : ''}`); };

const browser = await chromium.launch({ channel: 'msedge', headless: true });

function instrument(page, label) {
  page.on('console', m => { if (m.type() === 'error') issues.push(`[${label}] console error: ${m.text()}`); });
  page.on('pageerror', e => issues.push(`[${label}] page error: ${e.message}`));
  page.on('requestfailed', r => issues.push(`[${label}] request failed: ${r.url()} ${r.failure()?.errorText}`));
  page.on('response', r => { if (r.status() >= 400 && !r.url().includes('/announcements/999') && !r.url().endsWith('/nope')) issues.push(`[${label}] HTTP ${r.status()} ${r.url()}`); });
}

async function brokenImages(page) {
  return page.evaluate(() => [...document.images].filter(i => !i.complete || i.naturalWidth === 0).map(i => i.src));
}
async function stylesLoaded(page) {
  return page.evaluate(() => getComputedStyle(document.body).backgroundColor !== 'rgba(0, 0, 0, 0)');
}
async function horizontalOverflow(page) {
  return page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
}

// ---------------------------------------------------------------- public, desktop + mobile
for (const vp of [{ name: 'desktop', width: 1366, height: 900 }, { name: 'mobile', width: 375, height: 812 }]) {
  const ctx = await browser.newContext({ viewport: { width: vp.width, height: vp.height } });
  const page = await ctx.newPage();
  instrument(page, `public-${vp.name}`);

  for (const [path, title, text] of [
    ['/', 'DJAM University - Official Portal', 'Shaping minds, building the future.'],
    ['/departments', 'Departments - DJAM University', 'Academic Departments'],
    ['/announcements', 'Announcements - DJAM University', 'Official Updates'],
  ]) {
    const res = await page.goto(BASE + path);
    check(`[${vp.name}] ${path} loads (200, title, heading)`, res.status() === 200 && (await page.title()) === title && await page.getByText(text).first().isVisible());
    check(`[${vp.name}] ${path} CSS applied, no broken images, no horizontal overflow`,
      (await stylesLoaded(page)) && (await brokenImages(page)).length === 0 && !(await horizontalOverflow(page)));
    await page.screenshot({ path: `${shotDir}/${vp.name}${path === '/' ? '-home' : path.replace(/\//g, '-')}.png`, fullPage: true });
  }

  if (vp.name === 'desktop') {
    await page.goto(BASE + '/');
    check('[desktop] homepage shows real department count (6)', await page.locator('text=Academic Excellence').locator('..').getByText('6', { exact: true }).isVisible());
    check('[desktop] homepage shows 3 recent announcements', (await page.locator('main article').count()) === 3);
    check('[desktop] homepage department preview shows 6 cards', (await page.locator('section', { has: page.getByRole('heading', { name: 'Our Departments' }) }).locator('h3').count()) === 6);
    await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Departments', exact: true }).click();
    check('[desktop] nav → Departments works + aria-current', page.url() === BASE + '/departments' &&
      (await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Departments', exact: true }).getAttribute('aria-current')) === 'page');
    check('[desktop] departments page shows 6 departments from MySQL', (await page.locator('main article').count()) === 6);
    await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Announcements', exact: true }).click();
    check('[desktop] announcements page lists 7 published (draft hidden)', (await page.locator('main article').count()) === 7 &&
      !(await page.getByText('Library Digital Resources Maintenance Notice').count()));
    const dates = await page.locator('main article span:nth-child(2)').allInnerTexts();
    const sorted = [...dates].sort((a, b) => new Date(b) - new Date(a));
    check('[desktop] announcements sorted newest first', JSON.stringify(dates) === JSON.stringify(sorted), dates.join(' | '));
    await page.locator('main article').first().getByRole('link', { name: /Read full announcement/ }).click();
    check('[desktop] announcement details open', /\/announcements\/\d+$/.test(page.url()) && await page.getByRole('link', { name: /Back to announcements/ }).isVisible());
    await page.screenshot({ path: `${shotDir}/desktop-announcement-detail.png`, fullPage: true });
    await page.getByRole('link', { name: 'Back to all announcements' }).click();
    check('[desktop] back link returns to listing', page.url() === BASE + '/announcements');
    const r404 = await page.goto(BASE + '/announcements/999999');
    check('[desktop] invalid announcement → branded 404', r404.status() === 404 && await page.getByText('Page not found').isVisible());
    await page.screenshot({ path: `${shotDir}/desktop-404.png` });

    // Crawl every internal link on public pages
    const links = new Set();
    for (const p of ['/', '/departments', '/announcements', '/admin/login']) {
      await page.goto(BASE + p);
      for (const h of await page.locator('a[href]').evaluateAll(as => as.map(a => a.href))) if (h.startsWith(BASE)) links.add(h.split('#')[0]);
    }
    const bad = [];
    for (const l of links) { const r = await page.request.get(l, { maxRedirects: 0 }); if (r.status() >= 400) bad.push(`${r.status()} ${l}`); }
    check(`[desktop] all ${links.size} internal links resolve`, bad.length === 0, bad.join(', '));
  } else {
    await page.goto(BASE + '/');
    const menu = page.locator('#mobile-menu');
    const btn = page.locator('#mobile-menu-button');
    check('[mobile] menu hidden initially, toggle visible', !(await menu.isVisible()) && await btn.isVisible());
    await btn.click();
    check('[mobile] menu opens, aria-expanded=true', await menu.isVisible() && (await btn.getAttribute('aria-expanded')) === 'true');
    await page.screenshot({ path: `${shotDir}/mobile-menu-open.png` });
    await menu.getByRole('link', { name: 'Announcements', exact: true }).click();
    check('[mobile] menu link navigates', page.url() === BASE + '/announcements');
    await btn.click(); await btn.click();
    check('[mobile] menu closes again', !(await menu.isVisible()) && (await btn.getAttribute('aria-expanded')) === 'false');
  }
  await ctx.close();
}

// ---------------------------------------------------------------- admin workflow (desktop)
const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
const page = await ctx.newPage();
instrument(page, 'admin');
const TITLE = `E2E Browser Test ${Date.now()}`;

let r = await page.goto(BASE + '/admin/announcements');
check('[admin] direct URL as guest redirects to login', page.url() === BASE + '/admin/login');
check('[admin] login page has CSRF token', (await page.locator('input[name=_token]').count()) === 1);

await page.fill('#email', env.ADMIN_EMAIL);
await page.fill('#password', 'definitely-wrong-password');
await page.click('button[type=submit]');
check('[admin] invalid credentials rejected with message', page.url() === BASE + '/admin/login' &&
  await page.getByText('The provided credentials do not match our records.').isVisible());
await page.screenshot({ path: `${shotDir}/admin-login-error.png` });

await page.fill('#email', env.ADMIN_EMAIL);
await page.fill('#password', env.ADMIN_PASSWORD);
await page.click('button[type=submit]');
// intended() → returns to the originally requested page
check('[admin] valid credentials authenticate (redirected to intended page)', page.url() === BASE + '/admin/announcements');

await page.goto(BASE + '/admin');
const stat = async label => Number(await page.locator(`p:text-is("${label}") + p`).innerText());
const shown = { departments: await stat('Total Departments'), total: await stat('Total Announcements'), published: await stat('Published'), drafts: await stat('Drafts') };
check('[admin] dashboard counts match MySQL', JSON.stringify(shown) === JSON.stringify(dbCounts), `shown ${JSON.stringify(shown)} db ${JSON.stringify(dbCounts)}`);
check('[admin] dashboard recent list shows 5 rows', (await page.locator('tbody tr').count()) === 5);
await page.screenshot({ path: `${shotDir}/admin-dashboard.png`, fullPage: true });

// Create — server-side validation (bypass HTML5 required)
await page.getByRole('link', { name: 'New Announcement' }).click();
check('[admin] create form opens', page.url() === BASE + '/admin/announcements/create');
await page.evaluate(() => document.querySelectorAll('[required]').forEach(e => e.removeAttribute('required')));
await page.click('button:text("Create Announcement")');
check('[admin] empty submit shows server validation errors', await page.getByText('The title field is required.').isVisible() &&
  await page.getByText('The content field is required.').isVisible());
await page.screenshot({ path: `${shotDir}/admin-validation.png`, fullPage: true });

await page.fill('#title', TITLE);
await page.selectOption('#department_id', { label: 'Physics' });
await page.selectOption('#status', 'published');
await page.fill('#content', 'Created by the automated browser test.\nSecond line.');
await page.click('button:text("Create Announcement")');
check('[admin] create succeeds with flash message', page.url() === BASE + '/admin/announcements' &&
  await page.getByText('Announcement created successfully.').isVisible());
check('[admin] new announcement in admin list', await page.getByText(TITLE, { exact: true }).first().isVisible());

const pub = await ctx.newPage();
instrument(pub, 'public-after-create');
await pub.goto(BASE + '/announcements');
check('[public] created announcement appears publicly', await pub.getByText(TITLE, { exact: true }).first().isVisible());
await pub.getByRole('link', { name: TITLE }).click();
const publicUrl = pub.url();
check('[public] created announcement detail shows department', await pub.getByText('Physics').first().isVisible());

// Edit
await page.locator('tr', { hasText: TITLE }).getByRole('link', { name: /^Edit/ }).click();
check('[admin] edit form prefilled', (await page.inputValue('#title')) === TITLE);
await page.fill('#title', TITLE + ' (edited)');
await page.fill('#content', 'Edited content.');
await page.selectOption('#department_id', { label: 'Mathematics' });
await page.click('button:text("Save Changes")');
check('[admin] update succeeds with flash', await page.getByText('Announcement updated successfully.').isVisible() &&
  await page.getByText(TITLE + ' (edited)', { exact: true }).first().isVisible());
await pub.goto(publicUrl);
check('[public] edit reflected publicly (same URL, new title/department)', await pub.getByRole('heading', { name: TITLE + ' (edited)' }).isVisible() &&
  await pub.getByText('Mathematics').first().isVisible() && await pub.getByText('Edited content.').isVisible());

await page.locator('tr', { hasText: TITLE }).getByRole('link', { name: /^Edit/ }).click();
await page.selectOption('#status', 'draft');
await page.fill('#published_at', '');
await page.click('button:text("Save Changes")');
check('[admin] status changed to Draft', await page.locator('tr', { hasText: TITLE }).getByText('Draft').isVisible());
const rDraft = await pub.goto(publicUrl);
check('[public] drafted announcement now 404', rDraft.status() === 404);

// Delete: cancel then confirm
page.once('dialog', d => d.dismiss());
await page.locator('tr', { hasText: TITLE }).getByRole('button', { name: /^Delete/ }).click();
await page.waitForTimeout(300);
check('[admin] delete cancelled in confirm dialog keeps row', await page.getByText(TITLE + ' (edited)', { exact: true }).first().isVisible());
let dialogMsg = '';
page.once('dialog', d => { dialogMsg = d.message(); d.accept(); });
await page.locator('tr', { hasText: TITLE }).getByRole('button', { name: /^Delete/ }).click();
await page.waitForURL(BASE + '/admin/announcements');
check('[admin] delete confirmed removes row + flash', dialogMsg.includes('Are you sure') &&
  await page.getByText('Announcement deleted successfully.').isVisible() && !(await page.getByText(TITLE).count()));
await page.screenshot({ path: `${shotDir}/admin-announcements.png`, fullPage: true });

// Mobile admin layout
await page.setViewportSize({ width: 375, height: 812 });
await page.goto(BASE + '/admin/announcements');
check('[admin-mobile] nav visible, no page overflow', await page.getByRole('navigation', { name: 'Admin (mobile)' }).isVisible() && !(await horizontalOverflow(page)));
await page.screenshot({ path: `${shotDir}/admin-mobile.png`, fullPage: true });
await page.setViewportSize({ width: 1366, height: 900 });

// Logout
await page.getByRole('button', { name: 'Logout' }).click();
check('[admin] logout returns to homepage', page.url() === BASE + '/');
await page.goto(BASE + '/admin');
check('[admin] after logout, /admin redirects to login', page.url() === BASE + '/admin/login');

await browser.close();
const failed = results.filter(r => !r.ok);
fs.writeFileSync(`${shotDir}/results.json`, JSON.stringify({ results, issues, title: TITLE }, null, 2));
console.log(`\n${results.length - failed.length}/${results.length} checks passed; ${issues.length} browser issues`);
issues.forEach(i => console.log('  ISSUE ' + i));
process.exit(failed.length ? 1 : 0);
