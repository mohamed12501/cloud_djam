# DJAM — University Information and Announcement Management System

DJAM is a university information and announcement portal built with **Laravel 13**, **PHP 8.4**, **Blade**, **Tailwind CSS 4** and **MySQL/MariaDB**. It runs locally against a local MySQL server and is prepared, but not yet deployed, for a **Render Free Web Service** (Docker runtime) backed by an external MySQL-compatible database.

> **Scope:** this repository implements the Render/PaaS portion of the Cloud Computing assignment. It does **not** implement the separate local Ubuntu/VirtualBox/Docker infrastructure environment, and none is claimed.
>
> **Status (2026-12-05):** see [`FINAL_AUDIT_REPORT.md`](FINAL_AUDIT_REPORT.md) for what was tested, how, and what remains.

---

## 1. Project overview

DJAM University is a fictional university. The portal provides:

- public university information and branding;
- academic departments loaded from MySQL;
- official announcements loaded from MySQL, with draft / published / scheduled states;
- a protected administrator area for announcement management (CRUD).

All dynamic content is stored in MySQL and rendered server-side with Blade.

## 2. Technology stack

| Component | Technology |
|---|---|
| Backend | Laravel 13.45 |
| Language | **PHP 8.4** (minimum 8.4.1, required by the locked Symfony 8.2 components) |
| Views | Blade |
| CSS | Tailwind CSS 4 (via `@tailwindcss/vite`) |
| JavaScript | Vanilla JS (mobile menu, delete confirmation) |
| Build | Vite 7 |
| ORM | Eloquent |
| Database | MySQL / MariaDB via PDO MySQL (local: MariaDB 10.4 from XAMPP) |
| Auth | Laravel session authentication |
| Tests | PHPUnit 11 (Laravel feature tests) on an isolated MySQL database |
| Hosting target | Render Free Web Service, Docker runtime (Nginx + PHP-FPM 8.4) |

## 3. Features

### Implemented and tested (automated + browser)

**Public website**

| Route | Description |
|---|---|
| `/` | Hero with live statistics (department count, public announcement count), 3 most recent published announcements, 6-department preview, empty states |
| `/departments` | All departments with their number of *published* announcements, empty state |
| `/departments/{id}` | Department detail: description and its published announcements (9 per page), empty state, 404 for unknown IDs |
| `/announcements` | Published announcements, newest first, 9 per page, empty state |
| `/announcements/{id}` | Announcement details. Drafts, scheduled (future) and missing IDs return a branded 404 |
| `/health` | `{"status":"ok"}` for the Render health check (does not touch the database) |
| `/up` | Laravel's built-in health route |

**Administration** (all behind the `auth` middleware)

| Route | Description |
|---|---|
| `GET /admin/login` | Login form (guest only; signed-in users are redirected to the dashboard) |
| `POST /admin/login` | Session login with CSRF, validation, rate limit (5 attempts / minute) |
| `POST /admin/logout` | Logout (POST only), invalidates the session |
| `GET /admin` | Dashboard, all counted live: total departments, total announcements, published (publicly visible now) + scheduled, drafts, 5 most recently updated |
| `/admin/announcements` | List (10 per page), create, edit, delete (with a browser confirmation dialog) |
| `/admin/departments` | List with total/public announcement counts (15 per page), create, edit, delete |

Department rules:

- `name` is required, 2–255 characters, with whitespace collapsed. It must be unique **case-insensitively** on both MySQL and PostgreSQL, and is also backed by a database unique index.
- `description` is required, ≤ 5,000 characters. The slug is generated from the name.
- A department that still has announcements **cannot be deleted**. The button is disabled, and the server refuses a forced request. Reassign or delete its announcements first.
- Every public page reads departments from the database, so changes show up immediately.

Statistics: every number on the homepage and dashboard comes from an Eloquent `count()`, with nothing hard-coded. "Published" uses the same `published()` scope as the public site, so scheduled and draft announcements are never counted as public.

Announcement rules:

- `title` is required, ≤ 255 characters. `content` is required, ≤ 15,000 characters (fits a MySQL `TEXT` column even with 4-byte UTF-8).
- `department_id` is optional and must exist. `status` is `draft` or `published`.
- `published_at` is optional and must fall between 2000-01-01 and 2037-12-31 (MySQL `TIMESTAMP` range). A published announcement with no date is published "now". A future date makes it **Scheduled**: it is listed in the admin area but hidden publicly until that time.
- The slug is generated from the title (unique, max 200 + suffix). Slugs are not user-editable.

## 4. Architecture

```text
Browser ──HTTPS──► Render (TLS, proxy) ──► Docker container
                                            ├─ Nginx  (port $PORT)
                                            └─ PHP-FPM 8.4 ─► Laravel 13 ──PDO/TLS──► External MySQL
```

Locally: `php artisan serve` (PHP 8.4) → local MySQL/MariaDB (`djam` database).

Key code:

- `routes/web.php`: all routes
- `app/Http/Controllers/*`: public controllers. `app/Http/Controllers/Admin/*`: admin controllers
- `app/Models/{Department,Announcement,User}.php`
- `resources/views/layouts/{public,admin}.blade.php`, page views, and `errors/404.blade.php`
- `config/djam.php`: initial admin account settings (read by `AdminUserSeeder`)
- `docker/`: `start.sh`, `nginx.conf.template`, `php.ini`

## 5. Database schema

| Table | Columns (main) | Notes |
|---|---|---|
| `users` | id, name, email (unique), password (bcrypt), remember_token, timestamps | Every user is an administrator |
| `departments` | id, name (indexed), slug (unique), description (TEXT), timestamps | |
| `announcements` | id, department_id (FK, nullable), title, slug (unique), content (TEXT), status (varchar 20, default `draft`), published_at (TIMESTAMP, nullable), timestamps | Indexes on status, published_at, (status, published_at) |
| `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` | Laravel defaults | `sessions`/`cache` are used locally (`database` driver) |

Relationships: `Department hasMany Announcement`, `Announcement belongsTo Department`.
`announcements.department_id` uses `ON DELETE SET NULL`: deleting a department keeps its announcements, and they show as "General".

## 6. Authentication

- Session guard `web` with the Eloquent `User` provider. Passwords use the `hashed` cast (bcrypt).
- Admin routes use the `auth` middleware. Guests are redirected to `/admin/login`.
- Login is rate-limited twice over: route `throttle:5,1` plus a per email+IP limiter in `AuthController`.
- The session is regenerated on login and invalidated on logout. CSRF protection covers all POST/PUT/DELETE requests.
- There is no self-registration. The administrator is created by `AdminUserSeeder` (see §11).

## 7. Local setup (Windows)

### 7.1 PHP 8.4 runtime

XAMPP ships PHP 8.2, which **cannot** run this project: the locked Symfony 8.2 packages use PHP 8.4 syntax, and Artisan crashes with a parse error. A standalone PHP 8.4 runtime is installed **next to** the project, leaving XAMPP and `PATH` untouched:

```text
C:\Users\ALEM\Desktop\djam_project\php84\php.exe   (official windows.php.net build 8.4.28 NTS x64)
```

Enabled extensions in `php84\php.ini`: curl, fileinfo, intl, mbstring, openssl, pdo_mysql, pdo_sqlite, sqlite3, zip.

To set it up on another machine: download the *Non Thread Safe x64* zip of PHP 8.4 from <https://windows.php.net/download/>, extract it, copy `php.ini-development` to `php.ini`, and uncomment `extension_dir = "ext"` plus the extensions above.

Use it explicitly (from the `djam` folder):

```powershell
..\php84\php.exe -v
..\php84\php.exe artisan about
```

or put it first on `PATH` **for the current terminal only**:

```powershell
$env:Path = "C:\Users\ALEM\Desktop\djam_project\php84;" + $env:Path
```

### 7.2 Install and configure

```powershell
..\php84\php.exe C:\composer\composer.phar install
npm install
copy .env.example .env        # then edit for local use, see below
..\php84\php.exe artisan key:generate
npm run build
```

Local `.env` values (MySQL from XAMPP):

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=djam
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=database
CACHE_STORE=database
ADMIN_NAME="DJAM Administrator"
ADMIN_EMAIL=admin@djam-university.edu
ADMIN_PASSWORD=<choose a password>
```

### 7.3 Database

Create the database once (e.g. in phpMyAdmin): `CREATE DATABASE djam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`

```powershell
..\php84\php.exe artisan migrate          # additive only
..\php84\php.exe artisan db:seed          # idempotent, see §8
```

**Never** run `migrate:fresh`, `migrate:reset`, `db:wipe` or `migrate:rollback` against a database that holds real data.

### 7.4 Run

```powershell
..\php84\php.exe artisan serve --host=127.0.0.1 --port=8000
```

Open <http://127.0.0.1:8000>. The admin area is at <http://127.0.0.1:8000/admin/login>, using `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env`.
For live asset reloading during UI work, run `npm run dev` in a second terminal.

## 8. Safe seeding

`php artisan db:seed` runs three seeders. All of them are **idempotent** and **never update or delete** existing rows. The sample-data seeders only run on an **empty** table, so administrator edits are never overwritten and deleted records never come back:

| Seeder | Behaviour |
|---|---|
| `AdminUserSeeder` | Creates the admin from `config('djam.admin.*')` (`ADMIN_*` env vars) only if that email does not exist. Skips with a warning when `ADMIN_PASSWORD` is empty. Works with `config:cache`. |
| `DepartmentSeeder` | Inserts the 6 sample departments **only if the `departments` table is empty** |
| `AnnouncementSeeder` | Inserts 8 sample announcements (7 published, 1 draft) **only if the `announcements` table is empty** |

Seed only the admin: `php artisan db:seed --class=Database\Seeders\AdminUserSeeder`.

## 9. Running the tests

The test suite **never touches the development database**:

- `phpunit.xml` forces `DB_CONNECTION=mysql` and `DB_DATABASE=djam_test` (host and credentials come from `.env`).
- `tests/TestCase.php` aborts the run if the active database is not `djam_test`, or if the configuration is cached.

One-time setup: `CREATE DATABASE djam_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`

```powershell
..\php84\php.exe artisan config:clear
..\php84\php.exe artisan test
```

Current result: **103 tests, 442 assertions, all passing**. These are Unit and Feature tests covering public pages, auth, announcement and department CRUD, validation, visibility rules, relationships, statistics and seeders.

Browser tests (`tests/e2e/run.mjs`, `tests/e2e/departments.mjs`) need `playwright-core` and Microsoft Edge, plus a local server. See the header of each file.

## 10. Production environment variables (Render)

| Variable | Value | Secret |
|---|---|---|
| `APP_NAME` | `DJAM` | |
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | |
| `APP_KEY` | output of `php artisan key:generate --show` | ✔ |
| `APP_URL` | `https://<service>.onrender.com` | |
| `LOG_CHANNEL` / `LOG_LEVEL` | `stderr` / `warning` | |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | from the MySQL provider | ✔ |
| `MYSQL_ATTR_SSL_CA` | CA bundle path if the provider requires TLS verification (Alpine: `/etc/ssl/certs/ca-certificates.crt`) | |
| `SESSION_DRIVER` / `SESSION_ENCRYPT` / `SESSION_SECURE_COOKIE` / `SESSION_LIFETIME` | `cookie` / `true` / `true` / `120` | |
| `CACHE_STORE` / `QUEUE_CONNECTION` | `file` / `sync` | |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | initial admin | ✔ |
| `SEED_ADMIN_ON_BOOT` | `true` for the first deploy, then `false` | |
| `SEED_DEMO_DATA_ON_BOOT` | `true` only if you want the sample departments and announcements | |

All secrets are declared `sync: false` in `render.yaml`, so they must be entered in the Render dashboard and are never committed.

## 11. Render deployment preparation (not yet performed)

Files:

- **`render.yaml`**: Blueprint with one free Docker web service, `dockerfilePath: ./Dockerfile`, health check `/health`, and the environment variables above. (The former `render.toml` was a duplicate that Render does not read, so it was removed.)
- **`Dockerfile`**: three stages, all on PHP **8.4**:
  1. `php:8.4-cli-alpine` + Composer: `composer install --no-dev` **with platform verification** (no `--ignore-platform-reqs`), then `composer check-platform-reqs`, then an optimized, authoritative classmap.
  2. `node:20-alpine`: `npm ci && npm run build` (Vite/Tailwind).
  3. `php:8.4-fpm-alpine` + Nginx: extensions `pdo_mysql`, `intl`, `bcmath`, `opcache`, plus production `docker/php.ini` (errors not displayed, opcache on).
- **`docker/start.sh`**: fails fast if `APP_KEY` is missing. Then it runs `package:discover`, `config:cache`, `route:cache`, `view:cache` and `migrate --force` (additive only), runs the optional opt-in seeders, fixes `storage`/`bootstrap/cache` ownership, renders `nginx.conf` with Render's `$PORT`, and starts PHP-FPM and Nginx.
- **`docker/nginx.conf.template`**: listens on `${PORT}`, serves `public/`, sends PHP to FPM, denies dotfiles, and sets `X-Frame-Options`, `X-Content-Type-Options` and `Referrer-Policy`.

Steps (when you decide to deploy):

1. Create the external MySQL database (see §12) and note the host, port, user, password and TLS requirements.
2. `git init`, commit, push to GitHub (`.env` is git-ignored).
3. In Render: **New → Blueprint**, select the repository, then fill in every `sync: false` variable.
4. Deploy. The first boot runs the migrations, and also seeds the admin if `SEED_ADMIN_ON_BOOT=true`.
5. Log in, then set `SEED_ADMIN_ON_BOOT=false`.

> The Docker image has **not been built** in this environment (Docker Desktop is not running and was intentionally not required). The first Render build is the first real build.

## 12. External MySQL provider

Render's managed databases are PostgreSQL, so the app needs an external **MySQL-compatible** provider. TiDB Cloud Starter (PingCAP) is one candidate: it is MySQL-compatible, offers TLS and has a free allowance. Its quotas, inactivity rules and TLS requirements change over time, so **check the provider's current official pages before choosing**. Do not switch the app to PostgreSQL.

If the provider needs TLS verification, set `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`. That system CA bundle ships with the Alpine image, which covers providers using public CAs.

## 13. Security summary

- `APP_DEBUG=false` in production config, and PHP `display_errors=Off` in the image.
- CSRF on every form (live server returns **419** without a token).
- `auth` middleware on every admin route, verified by tests and direct URL requests.
- Passwords hashed with bcrypt, and login throttled.
- All output escaped with Blade `{{ }}`. There is no `{!! !!}` in the views. XSS payloads are covered by a test.
- Only validated fields are mass-assigned. `id`, `slug` and timestamps cannot be injected.
- Eloquent / query builder only, with no raw SQL.
- `.env` and `.env.*` (except `.env.example`) are git-ignored and docker-ignored.
- HTTPS URLs forced in production, and Render's proxy is trusted (`trustProxies('*')`).

## 14. Known limitations

- **Not deployed**, and the Docker image has not been built locally (see §11).
- The local runtime depends on the standalone PHP 8.4 in `..\php84`. XAMPP's PHP 8.2 cannot run the project.
- There are no roles: every row in `users` is an administrator, and authorization is "logged in" (the `auth` middleware).
- There is no rich-text editor. Announcement content is plain text with preserved line breaks.
- `published_at` is a `TIMESTAMP`, so dates are limited to before 2038 (enforced by validation).
- The `Instrument Sans` web font is not loaded. The system UI font is used as the fallback.
- Render Free: the instance sleeps after inactivity (slow first request), the filesystem is ephemeral, and there is no shell, workers or cron.
- Free MySQL tiers have quota, connection and inactivity limits.
- The local Ubuntu/VirtualBox/Docker infrastructure part of the assignment is out of scope.
