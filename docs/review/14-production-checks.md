# Production Checks: How-To (with results, 30 Nov 2026)

The review couldn't see the production servers, so these questions are still open. Whoever manages the server (SSH access to the backend server and access to its database) can answer them with the read-only commands below, in about an hour.

**Send back** the outputs, or just "OK / not OK" per check. **Never send** passwords, keys, tokens or the full `.env` file. Every command below prints only non-secret values.

Placeholders:

- `<backend-dir>` is the Laravel folder on the server: the `DEPLOY_PATH` used by the Bitbucket pipeline (the folder that contains `artisan`).
- `<backend-domain>` is the API's domain, for example `api.example.com`.

> **Results added 29-30 Nov 2026.** Server: 213.165.230.103 (InMotion VPS, AlmaLinux 9.7), `<backend-dir>` = `/var/www/tameer-backend`, `<backend-domain>` = `api.hemaiah.app`. Checks B1 to B4 were run read-only over SSH as root. Checks C1 to C3 were run on a full `mysqldump` of the production database taken on 25 Nov 2026, not on the live database. Nothing on the server was changed.

## Results summary

| Check | Result | Status |
|---|---|---|
| A1 Horizon dashboard | `/horizon` returns 403 | OK |
| A2 Firebase key restrictions | Not checked: needs the Google Cloud project owner (`tameeraapp`) | Open |
| A3 Real CI repository | Live is a checkout of `bitbucket.org:myclicx/tameer-backend` (backend only). Pipeline runs not seen | Partly answered |
| B1 Environment | `APP_ENV=production`, **`APP_DEBUG=true` (Debug Mode ENABLED)** | **Not OK** |
| B2 PHP from uploads | **`location ~ \.php$` in the API server block** | **Not OK (Critical)** |
| B2 phpMyAdmin (new) | **`/phpMyAdmin/` is public on the API domain and the bare IP** | **Not OK (Critical)** |
| B2 Real client IP | No `set_real_ip_from` / `real_ip_header`; `TrustProxies::$proxies` empty | **Not OK** |
| B2 Host header | Unknown hosts reach the stock nginx page, not Laravel | OK |
| B3 Scheduler and workers | One `schedule:run` (root crontab), one server; horizon, reverb and a separate `queue:work` running | OK, with a note |
| B4 Files | Both Horizon files and `public/build/manifest.json` exist; `viewHorizon` allows nobody | OK |
| C1 Seed accounts | **`superadmin@tameer.com` and `client@tameer.com` exist and are active** | **Not OK** |
| C2 Admins without sites | 0 of 12 admins | OK |
| C3 Role permissions | Captured from the 25 Nov dump (technician role edited on live on 26 Nov) | Done |
| D1 Frontend host | Not known yet | Open |
| D2 Backend servers | One | Answered |
| E Tests on MySQL 8 | Not run yet | Open |

---

## A. Quick wins (no server access needed)

### A1. Is the Horizon dashboard public?

Background jobs (e-mails, push notifications, imports/exports, daily summaries) run in queues. **Laravel Horizon** is the tool that runs them, and it has a web page at `/horizon`. That page lists every job **with its data** (which includes e-mail contents such as one-time codes) and lets you retry or delete jobs. Who may open it is set in `app/Providers/HorizonServiceProvider.php`, a file that exists only on the server, not in git (BE-01).

**Check:** open `https://<backend-domain>/horizon` in a **private/incognito window** (not logged in).

| You see | Meaning |
|---|---|
| 403, 404 or a login page | OK |
| A dashboard with jobs | **Urgent:** anyone can read job data. Restrict the `viewHorizon` gate to super admins and re-check. |

**Result (30 Nov): OK.** `https://api.hemaiah.app/horizon` and `/horizon/api/stats` both return 403 without a session. The live `HorizonServiceProvider.php` is the stock file and its `viewHorizon` gate lists no e-mail addresses, so nobody can open it in production (see B4).

### A2. Firebase key restrictions (SEC-20)

In the Google Cloud console for the Firebase project, go to **APIs & Services → Credentials** and open each "Android key" / "iOS key":

- **Application restrictions** should be the app's package name and signing certificate (Android) or bundle ID (iOS).
- **API restrictions** should list only the Firebase APIs the app uses.

In the Firebase console, check **App Check** (enforced or not) and the **Firestore/Storage security rules** (no `allow read, write: if true`).

**Result: open.** The Firebase project is `tameeraapp` (from the mobile source). Which Google account owns it is not known yet; this check waits for that account to move to the company.

### A3. Which CI repository is the real one? (OPS-13)

In Bitbucket, find the repository whose **Pipelines** page shows the "Build" / "Deploy to Server" runs. Is it a backend-only repository or this monorepo? Do recent runs succeed?

**Result: partly answered.** On the server, `/var/www/tameer-backend` is a Git checkout of `git@bitbucket.org:myclicx/tameer-backend.git` (a **backend-only** repository) at commit `1b8729ab78b1` (5 Nov 2026), the commit of the backend package we received, with no later commits. Only `composer.lock` (laravel/horizon v5.45.5 to v5.46.0), `package-lock.json` and `bootstrap/cache/.gitignore` differ from that commit. Whether recent pipeline runs succeed needs access to the vendor's Bitbucket.

---

## B. On the backend server (SSH)

Run these from `<backend-dir>`.

### B1. Environment, debug mode and drivers (SEC-18, OPS-11, PERF-12, PERF-13)

```bash
php artisan about --only=environment,drivers
```

```bash
grep -E '^(APP_ENV|APP_DEBUG|APP_TIMEZONE|LOAD_TEST_IPS|CACHE_DRIVER|QUEUE_CONNECTION|BROADCAST_DRIVER|SESSION_DRIVER)=' .env
```

| Value | Good | Why it matters |
|---|---|---|
| `APP_ENV` | `production` | Some safety checks only run in production |
| `APP_DEBUG` | `false` | `true` shows stack traces and settings to anyone who triggers an error |
| `LOAD_TEST_IPS` | empty | IPs listed here skip all rate limits |
| `APP_TIMEZONE` | note the value | Timestamps are returned without a timezone (API-16) |
| `CACHE_DRIVER` / `QUEUE_CONNECTION` | note the values | `sync` means e-mails, pushes and listeners run inside the request; `redis` + Horizon is expected |

**Result (30 Nov): not OK (debug mode).**

| Value | Live |
|---|---|
| `APP_ENV` | `production` (OK) |
| `APP_DEBUG` | **`true`**; `php artisan about` shows **Debug Mode ENABLED** |
| `LOAD_TEST_IPS` | not set (OK) |
| `APP_TIMEZONE` | not set, so `config/app.php` uses its default `Africa/Cairo` |
| `CACHE_DRIVER` | `file` |
| `QUEUE_CONNECTION` | `redis` |
| `BROADCAST_DRIVER` | `reverb` |
| `SESSION_DRIVER` | `file` |

Also from `php artisan about`: Laravel 10.50.0, PHP 8.2.31, Composer 2.9.7, mail `smtp`, logs `stack / single`, maintenance mode off.

Evidence that debug mode leaks: on 26 Nov the API's 403 responses to the mobile app were 12,885 bytes each in the nginx access log, the size of a full trace rather than a short error.

### B2. Can PHP files run from uploads? (SEC-04, Critical if yes)

Uploaded files go to `public/storage`. If the web server runs any `.php` file under `public/`, an uploaded `.php` file would be executed (remote code execution).

```bash
sudo nginx -T 2>/dev/null | grep -nE 'server_name|root |location .*php|fastcgi_pass|default_server|real_ip|set_real_ip_from'
```

| You see | Meaning |
|---|---|
| `location ~ \.php$ {` in the API's server block | **Not OK:** PHP anywhere under `public/` runs, including `/storage`. Add this inside the server block, **before** the PHP location, then run `sudo nginx -t && sudo systemctl reload nginx`: `location ^~ /storage/ { location ~ \.php$ { return 403; } }` |
| Only `location ~ ^/index\.php(/|$)` or `location = /index.php` | OK: only `index.php` runs |

The same output answers two more questions:

- **Real client IP (SEC-14):** if the server sits behind Cloudflare or a load balancer, there should be `set_real_ip_from …` + `real_ip_header …` lines (or Laravel `TrustProxies` configured). Otherwise every user looks like the same IP and per-IP rate limits act as one global limit.
- **Host header:** a separate `server { listen 443 default_server; … return 444; }` block should catch unknown host names. If the API's own block is the `default_server`, any `Host` header reaches Laravel, which has `TrustHosts` disabled.

**Result (30 Nov): not OK (Critical).**

Relevant lines of `nginx -T`:

```
42:        server_name  _;
43:        root         /usr/share/nginx/html;
197:    server_name ws.hemaiah.app;
215:    server_name 213.165.230.103 api.hemaiah.app;
218:    root /var/www/tameer-backend/public;
224:    location = /phpMyAdmin {
228:    location /phpMyAdmin/ {
229:        root /usr/share;
232:        location ~ ^/phpMyAdmin/(.+\.php)$ {
236:            fastcgi_pass unix:/run/php-fpm/www.sock;
246:    location ~ \.php$ {
250:        fastcgi_pass unix:/run/php-fpm/www.sock;
```

- **PHP from uploads: not OK.** The API block has `location ~ \.php$` (line 246), so any `.php` file under `public/` is executed, `/storage` included. The upload endpoint (`POST /api/v1/media/upload`, `MediaController::upload`) only requires a signed-in user of any role and validates `file|max:20480` with no type or extension rule; `MediaService` keeps the original file name and extension, and an attached file is moved to the `public` disk (`storage/app/public`, served at `/storage`). The path from upload to execution is therefore open. It was **deliberately not tested on production**.
- **phpMyAdmin (new finding): not OK, Critical.** The API block also serves phpMyAdmin (lines 224-236). `https://api.hemaiah.app/phpMyAdmin/` returns 200 with the phpMyAdmin login page, and so does `http://213.165.230.103/phpMyAdmin/`. The database administration login is open to the internet. It should be removed from the public server block or limited to an allow-listed IP.
- **Real client IP: not OK.** No `set_real_ip_from` or `real_ip_header` line, and in the code `TrustProxies::$proxies` is empty. The nginx access log records Cloudflare addresses (for example 162.158.x, 172.69.x, 172.70.x) as the client, so Laravel sees a handful of Cloudflare IPs for all users.
- **Host header: OK.** The default server is the stock block (`server_name _;`, root `/usr/share/nginx/html`); unknown host names do not reach Laravel. All blocks listen on port 80 only: there is no TLS on the server, and Cloudflare reaches it over plain HTTP.

### B3. Scheduler and queue workers (OPS-05, OPS-10, BE-13)

```bash
sudo crontab -l 2>/dev/null; crontab -l 2>/dev/null; sudo crontab -u www-data -l 2>/dev/null
```

```bash
sudo supervisorctl status 2>/dev/null || systemctl list-units --type=service | grep -iE 'horizon|queue|reverb'
```

- There should be **exactly one** `* * * * * … php artisan schedule:run` line **across all servers**. If several servers have it, nightly PPM generation and summaries run once per server.
- Note whether `horizon` or `queue:work`, and `reverb`, are running.

**Result (29-30 Nov): OK, with a note.**

- One scheduler line, in root's crontab: `* * * * * /usr/bin/php -d memory_limit=1024M /var/www/tameer-backend/artisan schedule:run >> /dev/null 2>&1`. No crontab for `nginx`, `apache` or `www-data`; `/etc/cron.d` holds only the system's `0hourly`. One backend server (D2).
- supervisord runs three programs: `horizon`, `reverb` and `tameer-worker` (`queue:work --queue=default --sleep=3 --tries=1 --timeout=3600`, one process).
- Note: Horizon and `tameer-worker` both consume the `default` queue. The live `config/horizon.php` allows up to 10 processes in production with an 800-second timeout and one try; `tameer-worker` allows 3600 seconds. A long export succeeds or times out depending on which consumer takes it. The 25 Nov database holds 844 failed jobs, including 16 site full exports that timed out or ran out of attempts.

### B4. Files that should exist (BE-01, OPS-03, OPS-14)

```bash
ls -l app/Providers/HorizonServiceProvider.php config/horizon.php public/build/manifest.json 2>&1
```

```bash
grep -n -A8 'viewHorizon' app/Providers/HorizonServiceProvider.php
```

- The two Horizon files should be **copied into git** (fix plan Phase 0).
- If `public/build/manifest.json` is missing, `GET /` returns 500.

**Result (29-30 Nov): OK.**

- `app/Providers/HorizonServiceProvider.php` and `config/horizon.php` exist on the server. The vendor's `.gitignore` excludes both, which is why they are missing from the package. Copies were taken on 29 Nov with the live `composer.lock`, ready for the baseline commit:

```
HorizonServiceProvider.php     915 bytes   sha256 2552d1f0844bf11e64ab6c68c357d71d32f980cadfdf2553c7727d563c3bfb77
horizon.php                  8,135 bytes   sha256 0db844a8d57f0d491dd246378ca0bfb70bd74bd69c7315d563e200909a3fc70b
composer.lock              392,449 bytes   sha256 5f257446b5d66669ee4e131bcb6730b67c16f476585db39db8f7e1fcce55af3c
```

- `viewHorizon` returns true only for e-mails in an empty list, so nobody is allowed outside a local environment. All three files hold no credentials.
- `public/build/manifest.json` exists (292 bytes, dated 4 Jun).

---

## C. In the production database (read-only SQL)

### C1. Seed accounts with known passwords (SEC-09, DB-02)

The code has two ways to create ready-made accounts whose passwords are **written in the code**. Anyone who has ever seen the code (current or former developers, or a leaked copy) knows them:

- `php artisan seed:super-admin` creates `superadmin@tameer.com` (a **super admin**).
- `php artisan db:seed` (`UserSeeder`) creates demo accounts: `admin@tameer.com`, `manager@tameer.com`, `supervisor@tameer.com`, `technician@tameer.com`, `client@tameer.com`, `cleaning.supervisor@tameer.com`, `security.officer@tameer.com`, `it.technician@tameer.com`, `sara.ali@hospitalclient.com`.

```sql
SELECT id, email, status, created_at, updated_at
FROM users
WHERE email IN ('superadmin@tameer.com','admin@tameer.com','manager@tameer.com','supervisor@tameer.com',
                'technician@tameer.com','client@tameer.com','cleaning.supervisor@tameer.com',
                'security.officer@tameer.com','it.technician@tameer.com','sara.ali@hospitalclient.com')
  AND deleted_at IS NULL;
```

**If any rows come back:** you don't need to find out whether the password was changed. Just **reset the password** of every account that's in use (super admin first), and delete or suspend the demo ones nobody uses.

**Result (25 Nov dump): not OK, two rows.**

| id | email | role | status | created | updated |
|---|---|---|---|---|---|
| 1 | superadmin@tameer.com | super_admin | 1 (active) | 2026-04-30 | 2026-11-19 |
| 9 | client@tameer.com | client_user | 1 (active) | 2026-05-11 | 2026-10-15 |

The other eight seed accounts are not present. Action: reset the super admin's password now (it is the shared administration login), and suspend `client@tameer.com` if nobody uses it.

### C2. Company admins with no site membership (INT-01, Critical)

These admins currently get **no site filter**, so they see every company's data in 12 lists.

```sql
SELECT u.id, u.email
FROM users u
JOIN model_has_roles mr ON mr.model_id = u.id AND mr.model_type = 'App\\Models\\User'
JOIN roles r ON r.id = mr.role_id AND r.name = 'admin'
LEFT JOIN site_memberships sm ON sm.user_id = u.id
WHERE sm.user_id IS NULL AND u.current_site_id IS NULL AND u.deleted_at IS NULL;
```

**If any rows come back:** add those admins to their company's sites (temporary fix) until fix plan 1.A step 3 ships.

**Result (25 Nov dump): OK.** No rows: all 12 active admins have a site membership or a current site.

### C3. Exact role permissions (for the record)

Already captured from screenshots in `13-roles-and-permissions.md`. This gives the exact list if ever needed:

```sql
SELECT r.name AS role, p.name AS permission
FROM roles r
JOIN role_has_permissions rp ON rp.role_id = r.id
JOIN permissions p ON p.id = rp.permission_id
ORDER BY 1, 2;
```

**Result (25 Nov dump): captured.** Permission counts per role: super_admin 98, site_manager 59, supervisor 49, admin 48, technician 29, client_user 24 (100 permissions in total). Points that match the review: `technician` lacks `work_orders.edit` (cannot tick checklist tasks or complete a PPM; confirmed on live on 26 Nov with 403 responses); `site_manager` and `supervisor` lack `work_orders.assign`; `admin` has no `users.*` permission.

Note: the `technician` role was edited on live on 26 Nov during a PPM test. At the last check (26 Nov) it had `work_orders.edit`, `corrective_requests.edit` and four `settings.*` permissions added, and ten earlier permissions still missing (`corrective_requests.create`, `dashboard.home.view`, `departments.view_list`, `departments.view_details`, `incidents.create`, `incidents.edit`, `incidents.view_list`, `incidents.view_details`, `sites.view_list`, `sites.view_details`). Re-run the query above on live before relying on the 25 Nov list.

---

## D. Questions for the team (no commands)

| # | Question | Why it matters |
|---|---|---|
| D1 | **Where is the web frontend built and hosted?** (developer laptop and upload? Vercel/Netlify? Docker? which OS?) | The frontend build fails on Linux because of file-name casing (FE-02). If production builds on Linux, the deployed build isn't coming from this repository's current code. |
| D2 | **How many backend servers are there?** | Needed for B3 (scheduler) and for cache/lock behaviour |

**Answers (30 Nov):**

- **D1: not known yet.** The backend server serves only `api.hemaiah.app` and `ws.hemaiah.app`; `hemaiah.app` is hosted elsewhere. To ask the vendor.
- **D2: one.** 213.165.230.103 runs the API, websockets (Reverb), the queue workers, MySQL 8.0.46 and Redis 6.2.20.

---

## E. Running the backend tests on MySQL 8 (TEST-01)

The test suite has never been run during the review, because there was no MySQL. A developer with Docker can run it locally:

```bash
docker run -d --name cafm-mysql -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=cafm_test -p 3307:3306 mysql:8.0
```

```bash
cd Website/Backend && composer install
```

Then, in that folder:

1. If `composer install` fails on `nette/utils`, run `composer update nette/utils nette/schema` (DEP-04).
2. Create a local environment file: `cp .env.example .env && php artisan key:generate`.
3. If `app/Providers/HorizonServiceProvider.php` is missing, run `php artisan horizon:install` (or copy it from the server, per B4).
4. Run the tests against the container:

```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3307 DB_DATABASE=cafm_test DB_USERNAME=root DB_PASSWORD=root php artisan test
```

**Send back** the summary line (tests, passed, failed) and the names of the failing tests.

**Result: not run yet.** Step 3 can now use the copied live files (B4) instead of `horizon:install`. The company test VM (MySQL 8.0.46, the same version as live) is an alternative to Docker.
