# DJAM — Final Audit Report

**Date:** 2026-12-05
**Project root:** `C:\Users\ALEM\Desktop\djam_project\djam` (Laravel 13.45.0, confirmed)
**Mode:** local development only. Nothing deployed, pushed or published.

---

## A. Executive summary

The application was **not runnable** at the start of the audit. Every `php artisan` command crashed with a parse error, because the locked Symfony 8.2 packages need PHP ≥ 8.4.1 while the machine had PHP 8.2.12 (XAMPP) and the Dockerfile used PHP 8.3 with `--ignore-platform-reqs`. The local `djam` database existed but was **empty**: no tables and no data.

Current state:

- PHP is consistent at **8.4** across `composer.json`, `composer.lock`, the local runtime and the Dockerfile. Composer `validate` and `check-platform-reqs` pass with no ignored requirements.
- Artisan boots. The local MySQL schema was created with additive migrations and filled by idempotent seeders.
- **70 PHPUnit tests (277 assertions) pass** against an isolated `djam_test` database.
- **49/49 browser checks pass** in a real browser (Playwright-core driving Microsoft Edge, headless), on desktop and mobile viewports.
- 11 defects were fixed (section I lists what remains). The codebase is prepared for Render, but the Docker image has **not** been built, because Docker was intentionally not required.

## B. PHP compatibility

| Item | Before | After |
|---|---|---|
| Local PHP | XAMPP 8.2.12 (cannot parse Symfony 8.2) | Standalone **PHP 8.4.28 NTS x64** in `C:\Users\ALEM\Desktop\djam_project\php84` (official windows.php.net build, SHA-256 verified). XAMPP and `PATH` untouched |
| `composer.json` `require.php` | `^8.3` | `^8.4` |
| `composer.json` `config.platform.php` | none | `8.4.1` (stops future resolves from picking packages newer than production PHP) |
| `composer.lock` | Symfony 8.2.0, Laravel 13.45.0 | **No package version changed.** Only the content hash was refreshed (`composer update --lock`) |
| Dockerfile PHP | `php:8.3-fpm-alpine`, `composer:2` with `--ignore-platform-reqs` | `php:8.4-cli-alpine` (vendor stage) and `php:8.4-fpm-alpine` (runtime). `--ignore-platform-reqs` **removed**, and `composer check-platform-reqs --no-dev` runs during the build |

**Why Symfony 8.2 was installed:** `laravel/framework` 13.45 accepts `symfony/* ^7.4 || ^8.0`. Composer was run with platform checks ignored, so it chose the newest line (8.2). Its 16 Symfony components declare `php >= 8.4.1` and use PHP 8.4 property hooks (`vendor/symfony/http-foundation/Request.php:119`). Laravel 13 itself needs `php ^8.3`, so PHP 8.4 satisfies everything. Moving up to 8.4 was chosen over downgrading Symfony to 7.4: the lock stays unchanged, and 8.4 was the preferred target.

**Required extensions (from `composer.lock`):** ctype, dom, fileinfo, filter, hash, iconv, json, libxml, mbstring, openssl, pcre, phar, session, tokenizer, xml, xmlwriter. Runtime also needs pdo_mysql. Every one of them is enabled locally, and all are either built into or installed in the Docker image.

Evidence: `composer validate --strict` returned "./composer.json is valid". `composer check-platform-reqs` exited 0. `composer audit` found no advisories. `artisan about` reports PHP 8.4.28, Laravel 13.45.0, Environment local, Debug ENABLED.

## C. Features audited

| Feature | Status | Evidence |
|---|---|---|
| Homepage | PASS | HTTP 200. Browser: title, hero, real dept count (6), 3 recent published, 6 dept cards, CSS applied, no broken images, no overflow (desktop + 375 px). Tests: `PublicPagesTest` (branding, draft hidden, empty states, links) |
| Departments | PASS | Browser: 6 departments from MySQL, nav + `aria-current`. Tests: published-only counts ("2 announcements" with 1 draft ignored), empty state, FK `SET NULL` on department delete |
| Announcements | PASS | Browser: 7 published listed, draft hidden, dates strictly newest first. Tests: draft and scheduled hidden, pagination 9/page (page 2), empty state |
| Announcement details | PASS | Browser: open, back links. HTTP: `/announcements/8` (draft) → 404, `/99999` → 404, `/abc` → 404. Tests: department shown, "General" fallback, XSS escaped, branded 404 |
| Admin login | PASS | Browser: wrong password → error message, correct → redirect to intended page. Tests: validation, throttling (429 after 5 failures), bcrypt hashing. Live server: POST without CSRF token → **419** |
| Admin logout | PASS | Browser: logout → `/`, then `/admin` → login. Tests: session cleared, `GET /admin/logout` → 405 |
| Dashboard | PASS | Browser: displayed counts `{6, 8, 7, 1}` equal the live MySQL counts. Tests: counts vs DB including the scheduled case, 5 recent rows |
| Create announcement | PASS | Browser: server-side validation errors (HTML5 `required` removed), valid create → flash + listed in admin + visible publicly with department. Tests: 10 invalid-payload cases insert nothing, unique slugs, max-length content, long-title slug, mass-assignment ignored |
| Edit announcement | PASS | Browser: prefilled form, title/content/department change reflected on the same public URL, status → Draft gives public 404. Tests: same row updated (count stays 1), invalid updates rejected, slug stable |
| Delete announcement | PASS | Browser: cancelling the confirm dialog keeps the row, accepting removes it + flash, row gone from admin and public. Tests: only the target row deleted, department kept, 404 afterwards |
| MySQL persistence | PASS | Local MariaDB 10.4.32 `djam`: migrations + seeders verified by direct SQL. Browser create/edit/delete hit the real `djam` DB (the test row was removed again: 8 announcements before and after). Tests run on MySQL `djam_test` |
| Responsive UI | PASS | Browser at 1366×900 and 375×812: no horizontal overflow on public pages or the admin list, mobile menu opens/closes with `aria-expanded`, its links navigate. The admin mobile overflow bug was found and fixed (see F/I) |

## D. Automated tests

PHPUnit 11 via `php artisan test`. Database: **MySQL `djam_test`**, forced in `phpunit.xml` and enforced by a guard in `tests/TestCase.php`.

| File | Tests | Covers |
|---|---|---|
| `tests/Feature/PublicPagesTest.php` | 14 | home, departments, announcements, pagination, details, 404s, XSS escaping, `/health`, `/up` |
| `tests/Feature/AdminAuthTest.php` | 11 | login ok/fail/validation, hashing, throttling, logout, guest redirects on every admin route and verb, CSRF middleware registered |
| `tests/Feature/AdminAnnouncementTest.php` | 36 (incl. 2 × 10 data-provider cases) | dashboard counts, list, create/edit/delete, validation (missing title/content, too long, invalid date, out-of-range date, invalid/non-numeric department, invalid/missing status), duplicate slugs, unpublish, 404s, mass assignment |
| `tests/Feature/DatabaseIntegrityTest.php` | 7 | isolated DB, relationships, FK `SET NULL`, published scope, seeder idempotency + hashing, no overwrite, admin skip without password |
| `tests/Unit/AnnouncementModelTest.php` | 2 | `isPublished()`, `isScheduled()` |

- **Executed:** 70. **Passed:** 70 (277 assertions). **Failed:** 0. **Skipped:** 0. Duration ≈ 12 s.
- **Safety guard verified:** running with `DB_DATABASE` pointed at another database aborted with `RuntimeException: Refusing to run tests: expected database "djam_test"…` before any connection was made. The `djam` row counts were unchanged after every test run.
- Removed: the default `ExampleTest` files.
- **Known gap:** Laravel disables CSRF verification inside tests, so the suite only asserts that the middleware is registered. The real 419 behaviour was verified against the live server (section F).

## E. Browser tests

Tool: `playwright-core` 1.x (installed in a scratch folder, **not** added to the project) driving the installed **Microsoft Edge**, headless, against `http://127.0.0.1:8000` backed by the real local `djam` MySQL database. The script is saved at `tests/e2e/run.mjs`.

Workflows actually executed (final run: **49/49 checks passed**):

1. Desktop 1366×900: `/`, `/departments`, `/announcements` load with correct titles and headings, CSS applied, no broken images, no horizontal overflow.
2. Home content: department count, 3 recent announcements, 6 department cards.
3. Navigation: header links, `aria-current`, list → details → back link, branded 404.
4. Crawl: all 11 internal links found on public pages and the login page return < 400.
5. Mobile 375×812: same pages, no overflow. Hamburger menu hidden → open (`aria-expanded=true`) → link navigates → closes.
6. Admin: guest direct URL → login, CSRF field present, invalid login error, valid login → intended page, dashboard counts = MySQL, server-side validation errors, create (Physics, published) → flash → public list and details, edit (title, content, department → Mathematics) → public reflects it, change to Draft → public 404, delete cancel → still present, delete confirm → removed + flash, admin page at 375 px (mobile nav, no overflow), logout → `/admin` redirects to login.

Browser errors observed: **only the 3 intentional 404 responses** (the invalid-ID check and the drafted announcement, each logged by the browser as "Failed to load resource: 404"). No JavaScript errors, no failed network requests, no missing assets.

Bug found by the browser tests: the admin announcements table made the **whole page about 709 px wide on a 375 px phone**. The screen-reader-only button labels were absolutely positioned and escaped the non-positioned `overflow-x-auto` wrapper. **Fixed**, re-tested, and it passes now.

## F. Security audit

| # | Finding | Severity | Status |
|---|---|---|---|
| 1 | Production image ran PHP 8.3 against PHP 8.4-only dependencies, hidden by `--ignore-platform-reqs` (would crash on boot) | Critical (availability) | **Fixed**: PHP 8.4 image, real platform check |
| 2 | `AdminUserSeeder` used `env()`. After `config:cache` (done in `start.sh`) `env()` returns null, so the admin would never be created on Render | High (functional) | **Fixed**: `config/djam.php` + `config('djam.admin.*')`. Verified with a cached production config |
| 3 | Unbounded `content`: input above the MySQL TEXT limit (65,535 bytes) caused SQL errors / HTTP 500 | Medium | **Fixed**: `max:15000` |
| 4 | `published_at` after 2038 overflows MySQL `TIMESTAMP` (SQL error / 500) | Medium | **Fixed**: `after_or_equal:2000-01-01`, `before:2038-01-01` |
| 5 | A 255-character title + `-2` suffix exceeded the 255-character slug column (SQL error / 500) | Low | **Fixed**: base slug capped at 200 |
| 6 | Production PHP had no hardening ini (`expose_php`, `display_errors`) | Low | **Fixed**: `docker/php.ini` |
| 7 | `target="_blank"` links without `rel="noopener"` | Low | **Fixed** |
| 8 | `.gitignore` did not cover `.env.*` variants, SQL dumps, or test artifacts | Low | **Fixed** (verified with `git check-ignore` in a throwaway repo) |
| 9 | Startup caches were written as root after the `chown` | Low | **Fixed**: `chown` moved after the caches |

Verified as already correct: `auth` middleware on all admin routes (tests cover every verb, and live guest requests get 302 to login). CSRF is active (live POST without token → 419 on login, delete and logout). Passwords use bcrypt via the `hashed` cast (`$2y$` in DB). Login is throttled (429). Logout is POST-only. Session is regenerated on login and invalidated on logout. Views use Blade `{{ }}` only, with no `{!! !!}`. Mass assignment is limited to validated fields (test confirmed). There is no raw SQL. Production config has `APP_DEBUG=false`. `/.env` is not served (404 locally, and Nginx denies dotfiles). Render secrets are `sync: false`. Session cookies are `httponly`, `samesite=lax`, and `secure` + encrypted in production.

Not changed (accepted): every user is an admin (single-role app, no registration). `trustProxies('*')` is appropriate behind Render's proxy. `npm audit` could not run because the registry endpoint returned `NOT_IMPLEMENTED`.

## G. Database audit

- **Server:** MariaDB 10.4.32 (XAMPP) on 127.0.0.1:3306. `sql_mode` includes `STRICT_TRANS_TABLES`.
- **Initial state:** database `djam` existed with **zero tables and zero rows**, so no data could be lost.
- **Actions (non-destructive only):** `php artisan migrate` (created 5 migrations' tables) and `php artisan db:seed` (run twice to prove idempotency). No `migrate:fresh`, `db:wipe`, `migrate:reset` or rollback was run at any point.
- **Current contents:** users 1 (bcrypt), departments 6, announcements 8 (7 published, 1 draft), migrations 5.
- **Schema vs code:** matches. FK `announcements.department_id → departments.id ON DELETE SET NULL`. Unique slugs. Indexes on `status`, `published_at`, `(status, published_at)`, `departments.name`. No corrective migration was needed.
- **Seeders:** all use `firstOrCreate` or an exists-check, never update or delete, and a test proves they don't overwrite an edited department.
- **Test database:** `djam_test` was created separately (`CREATE DATABASE IF NOT EXISTS`). `RefreshDatabase` only runs there.
- **Persistence:** browser create → row inserted, edit → same row updated, delete → that row removed. Department rows were untouched throughout.

## H. Production readiness

| Area | State |
|---|---|
| Dockerfile | 3 stages on PHP 8.4. Composer install verified against the platform, plus `check-platform-reqs`. Authoritative classmap. `npm ci` + Vite build. Runtime: Nginx + PHP-FPM with pdo_mysql, intl, bcmath, opcache. **Not built yet** (Docker not used, per instructions) |
| PHP runtime | 8.4 everywhere. `config.platform.php = 8.4.1` guards future updates |
| Composer | `--no-dev`, `--ignore-platform-reqs` removed, lock unchanged |
| Assets | Tailwind now also scans Laravel's pagination views, so pagination links are styled (they had no styling before) |
| Environment variables | Documented in README §10 and declared in `render.yaml`. Secrets are `sync: false`. `.env.example` is the production template |
| Render config | `render.yaml`: free Docker web service, `dockerfilePath`, `/health`, session encryption added, opt-in seeding flags. `render.toml` removed: Render does not read it, nothing referenced it, and it duplicated `render.yaml` |
| Health check | `/health` returns `{"status":"ok"}` without touching the DB (200 verified) |
| Startup | `start.sh`: fails fast without `APP_KEY`, then config/route/view cache (verified to work with production env values, then cleared locally), `migrate --force` (additive), optional idempotent seeding (`SEED_ADMIN_ON_BOOT`, `SEED_DEMO_DATA_ON_BOOT`), permissions, `$PORT` templating, FPM + Nginx |
| Logging | `LOG_CHANNEL=stderr`, PHP errors to stderr, `display_errors=Off` |

## I. Remaining blockers

1. **Docker image not built or tested.** Docker Desktop is not running and the brief said not to require it. The first real build will be on Render, or run `docker build .` locally whenever Docker is available.
2. **No production MySQL database** has been provisioned. Credentials, TLS/CA requirements and network access are unknown, so `MYSQL_ATTR_SSL_CA` may need setting.
3. **Not a Git repository.** Render needs a Git remote. It was not initialised, as instructed.
4. **Local runtime depends on `..\php84`.** XAMPP's PHP 8.2 still cannot run the project. Use `..\php84\php.exe` or prepend it to `PATH` per terminal (README §7.1).
5. `npm audit` was unavailable (registry endpoint error), so JS dev-dependency advisories are unverified. Composer audit is clean.
6. Minor / not fixed: Pint reports style-only issues in pre-existing migrations and seeders. The `Instrument Sans` font is declared but not loaded, so a system font is used. `axios` is bundled but unused (about 59 kB JS). There is no department management UI.

## J. Final deployment readiness

**The codebase is ready for an eventual Render deployment, with conditions.** Code, configuration, PHP version, startup script and documentation are consistent and tested locally. Deployment still requires items 1–3 from section I: a successful first image build, an external MySQL database with credentials and TLS settings, and a Git repository. None of these were done, because each one involves infrastructure or external services that this task explicitly ruled out.

## K. Local environment status

- **Local database preserved:** `djam` had no data to begin with. Only additive migrations and idempotent seeders ran, and the browser test's single temporary row was deleted. Final counts: 1 user, 6 departments, 8 announcements.
- **Local configuration preserved:** `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=djam`, `DB_USERNAME=root`, with the existing password unchanged. Changes to `.env`: `APP_URL` set to `http://127.0.0.1:8000`, and an `ADMIN_NAME/ADMIN_EMAIL/ADMIN_PASSWORD` block appended for the local admin (random password, stored only in `.env`). Original backed up outside the project.
- **No production database connected**, and no production credentials were added anywhere.
- **No deployment, no Git init, commit or push** was performed.
- **XAMPP untouched.** PHP 8.4 lives in the separate `php84` folder.
- **Local URL:** <http://127.0.0.1:8000>. Admin: <http://127.0.0.1:8000/admin/login>.

## Appendix: files changed

Modified: `composer.json`, `composer.lock` (hash only), `Dockerfile`, `docker/start.sh`, `render.yaml`, `.env.example`, `.gitignore`, `.dockerignore`, `phpunit.xml`, `README.md`, `resources/css/app.css`, `app/Models/Announcement.php`, `app/Http/Controllers/HomeController.php`, `app/Http/Controllers/Admin/AnnouncementController.php`, `database/seeders/AdminUserSeeder.php`, `database/seeders/AnnouncementSeeder.php` (unused import), `resources/views/home.blade.php`, `resources/views/layouts/{public,admin}.blade.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/admin/announcements/index.blade.php`, `tests/TestCase.php`, `public/build/*` (rebuilt), local `.env`.

Added: `config/djam.php`, `docker/php.ini`, `resources/views/errors/404.blade.php`, `resources/views/admin/announcements/_status.blade.php`, `database/factories/{Department,Announcement}Factory.php`, `tests/Feature/{PublicPages,AdminAuth,AdminAnnouncement,DatabaseIntegrity}Test.php`, `tests/Unit/AnnouncementModelTest.php`, `tests/e2e/run.mjs`, `FINAL_AUDIT_REPORT.md`.

Removed: `render.toml` (unused duplicate, backup kept outside the project), `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`.

---

# Addendum: departments, statistics and functional checklist (2026-12-05)

Local only: no production connection, no deployment, no commit or push. All local commands ran with process-level overrides pointing at local MariaDB `djam`, because the current `.env` points at the production Supabase database. Laravel and PHP versions are unchanged.

## 1. What was static, what was implemented

| Area | Before | Now |
|---|---|---|
| Departments (public) | Database-driven list only; no detail page | List + **new detail page** `/departments/{id}` (description, published announcements, pagination, empty state). Cards and announcement badges link to it |
| Department admin | **None.** Departments could only change through the seeder | Full CRUD at `/admin/departments` (`Admin\DepartmentController`, 4 views, nav links on desktop and mobile) |
| Validation | n/a | Name required, 2–255, whitespace collapsed, unique **case-insensitively on MySQL and PostgreSQL**. Description required, ≤ 5,000. Slug generated, not mass-assignable |
| Delete safety | FK `ON DELETE SET NULL` would silently relabel announcements "General" | Delete **refused** while the department has announcements (disabled button + server-side check + error flash). Deletion works once they are reassigned or deleted |
| DB constraint | Index on `name` only | Additive migration `2026_12_05_000005` adds a unique index on `departments.name` (skipped with a log warning if duplicates exist, so a deploy never fails) |
| Seeders | `firstOrCreate`: **re-created deleted departments and announcements on every run** | Sample seeders run **only on an empty table**. Admin edits and deletions are never undone |
| Homepage stats | Department count dynamic (was hard-coded "6" originally). **"Community: Open"** was an invented value | Both cards are Eloquent counts: departments, and publicly visible announcements |
| Dashboard stats | Counts dynamic, but "Published" included **scheduled (future)** announcements, so it disagreed with the public site | Published = `published()` scope (public now), plus a scheduled count, plus drafts (`draft()` scope). published + scheduled + drafts = total |
| Authorization | n/a | All department routes are behind `auth`. The app has a single role (every user is an admin) |
| Numeric route IDs | announcements only | `{department}` restricted to digits too (avoids PostgreSQL 500s) |

## 2. Tests

**PHPUnit: 103 passed, 0 failed, 0 skipped (442 assertions)**, on isolated MySQL `djam_test`. `phpunit.xml` now forces local host, port, user, password and `APP_URL`, and the guard refuses non-local hosts. New since the first report:

- `tests/Feature/AdminDepartmentTest.php` (22): guest blocking, list counts, create (whitespace normalisation), public pages and announcement form reflect a new department, 7 invalid payloads, case-insensitive duplicates, edit reflected on public pages and announcements, slug stability, rename collision, delete empty, delete refused with announcements (UI + server), delete after reassigning, 404s, mass assignment, escaping.
- `tests/Feature/StatisticsTest.php` (6): dashboard = direct DB counts, rendered numbers, live update across create/edit/delete, homepage counts, no "Open", public counts exclude scheduled and drafts.
- `PublicPagesTest` (+3): department detail content and empty state, announcement → department link.
- `DatabaseIntegrityTest` (+2): seeders don't re-create deleted records, DB-level unique name.

**Browser** (Playwright-core + Edge, local server on local MySQL): `tests/e2e/departments.mjs` **44/44**, and the original `tests/e2e/run.mjs` **49/49** (its only logged issues are the 3 intentional 404 checks). Every test record was deleted afterwards. Local counts were 6 departments / 8 announcements / 1 user before and after.

Found and fixed during this work:
- a crash (`Array to string conversion`) when `name[]` was posted as an array;
- duplicate names differing only in case would have passed on PostgreSQL;
- a CSRF test artefact: a same-origin `fetch()` created a "Forged" department, because Laravel 13 trusts `Sec-Fetch-Site: same-origin`, which is intended behaviour. The test now simulates real cross-site attacks (419), and the stray row was removed.

## 3. Functional checklist (40 items)

| # | Item | Status | Evidence |
|---|---|---|---|
| 1.1 | Homepage loads without errors | PASS | browser desktop + mobile, feature tests |
| 1.2 | All departments displayed from DB | PASS | browser (6 from MySQL), create/delete reflected |
| 1.3 | Department detail pages correct | PASS | new page. Browser + `PublicPagesTest` |
| 1.4 | Announcements displayed correctly | PASS | browser order/visibility, tests |
| 1.5 | Announcement detail shows full content | PASS | browser + tests |
| 1.6 | Empty states | PASS | feature tests (home, departments, announcements, department detail) |
| 1.7 | Navigation links and pagination | PASS | browser link crawl + nav. Pagination feature tests |
| 2.1 | Valid login | PASS | browser + tests |
| 2.2 | Invalid credentials rejected | PASS | browser + tests |
| 2.3 | Logout | PASS | browser + tests |
| 2.4 | Guests cannot reach dashboard | PASS | browser direct URL + tests |
| 2.5 | Visitors cannot reach admin CRUD directly | PASS | tests for every verb on announcements and departments, browser after logout |
| 3.1 | Create department | PASS | browser + tests |
| 3.2 | Edit department | PASS | browser + tests |
| 3.3 | Delete department safely | PASS | refused with announcements (UI + forced request), deleted when empty |
| 3.4 | Validation (empty / duplicate) | PASS | browser (empty, case-different duplicate, too long) + 7-case data provider |
| 3.5 | Changes appear on public pages immediately | PASS | browser create/rename/delete → list, detail, homepage count |
| 3.6 | Seeder does not overwrite admin changes | PASS | tests + live run on local DB ("already exist, skipping") |
| 4.1 | Create announcement | PASS | browser + tests |
| 4.2 | Edit announcement | PASS | browser + tests |
| 4.3 | Delete announcement | PASS | browser + tests |
| 4.4 | Required fields / invalid dates rejected | PASS | browser (empty, 2045 date, 20k chars) + data providers |
| 4.5 | Correct department association | PASS | browser (department page lists it, detail links back) + tests |
| 4.6 | Public pages reflect changes | PASS | browser + tests |
| 5.1 | Department count = DB | PASS | browser (dashboard vs DB) + `StatisticsTest` |
| 5.2 | Announcement count = DB | PASS | same |
| 5.3 | Other stats dynamic | PASS | published / scheduled / drafts / homepage cards from scopes |
| 5.4 | Stats update after create/delete | PASS | browser (+1 then back to baseline) + `StatisticsTest` |
| 6.1 | CSRF | PASS | live server: cross-site POST without token → 419, with forged token while logged in → 419 |
| 6.2 | Server-side validation | PASS | HTML5 attributes removed in browser; server errors shown |
| 6.3 | Unauthorized users cannot modify | PASS | tests: guest POST/PUT/DELETE leave DB unchanged |
| 6.4 | Long/invalid content → validation, not crash | PASS | 20k-char content, 6k description, array name: no 5xx |
| 6.5 | No broken relationships on delete | PASS | department delete refused while referenced. FK `SET NULL` as backstop (tested) |
| 6.6 | No important errors in Laravel logs | PASS | no new log entries during both browser runs. The single earlier ERROR was the array-name bug above (fixed) |
| 7.1 | Homepage desktop + mobile | PASS | browser 1366 px / 375 px |
| 7.2 | Department pages on mobile | PASS | list + detail at 375 px |
| 7.3 | Announcement pages on mobile | PASS | list + detail at 375 px |
| 7.4 | Admin dashboard on mobile | PASS | 375 px |
| 7.5 | Admin forms and tables fit | PASS | both forms + both tables. Every input inside the viewport |
| 7.6 | No horizontal scrolling | PASS | `scrollWidth ≤ innerWidth` on 10 pages at 375 px |

## 4. Remaining notes

- The current `.env` is configured for **production (Supabase)**. Running the app locally with it would use the live database. Restore local values (see README §7.2) or use process overrides as was done here.
- The new migration has not run on Supabase yet. It runs automatically on the next deploy (`migrate --force` in `start.sh`) and is additive.
- Nothing was committed or pushed.
