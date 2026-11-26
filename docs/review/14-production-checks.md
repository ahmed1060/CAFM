# Production Checks: How-To

The review couldn't see the production servers, so these questions are still open. Whoever manages the server (SSH access to the backend server and access to its database) can answer them with the read-only commands below, in about an hour.

**Send back** the outputs, or just "OK / not OK" per check. **Never send** passwords, keys, tokens or the full `.env` file. Every command below prints only non-secret values.

Placeholders:

- `<backend-dir>` is the Laravel folder on the server: the `DEPLOY_PATH` used by the Bitbucket pipeline (the folder that contains `artisan`).
- `<backend-domain>` is the API's domain, for example `api.example.com`.

---

## A. Quick wins (no server access needed)

### A1. Is the Horizon dashboard public?

Background jobs (e-mails, push notifications, imports/exports, daily summaries) run in queues. **Laravel Horizon** is the tool that runs them, and it has a web page at `/horizon`. That page lists every job **with its data** (which includes e-mail contents such as one-time codes) and lets you retry or delete jobs. Who may open it is set in `app/Providers/HorizonServiceProvider.php`, a file that exists only on the server, not in git (BE-01).

**Check:** open `https://<backend-domain>/horizon` in a **private/incognito window** (not logged in).

| You see | Meaning |
|---|---|
| 403, 404 or a login page | OK |
| A dashboard with jobs | **Urgent:** anyone can read job data. Restrict the `viewHorizon` gate to super admins and re-check. |

### A2. Firebase key restrictions (SEC-20)

In the Google Cloud console for the Firebase project, go to **APIs & Services → Credentials** and open each "Android key" / "iOS key":

- **Application restrictions** should be the app's package name and signing certificate (Android) or bundle ID (iOS).
- **API restrictions** should list only the Firebase APIs the app uses.

In the Firebase console, check **App Check** (enforced or not) and the **Firestore/Storage security rules** (no `allow read, write: if true`).

### A3. Which CI repository is the real one? (OPS-13)

In Bitbucket, find the repository whose **Pipelines** page shows the "Build" / "Deploy to Server" runs. Is it a backend-only repository or this monorepo? Do recent runs succeed?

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

### B3. Scheduler and queue workers (OPS-05, OPS-10, BE-13)

```bash
sudo crontab -l 2>/dev/null; crontab -l 2>/dev/null; sudo crontab -u www-data -l 2>/dev/null
```

```bash
sudo supervisorctl status 2>/dev/null || systemctl list-units --type=service | grep -iE 'horizon|queue|reverb'
```

- There should be **exactly one** `* * * * * … php artisan schedule:run` line **across all servers**. If several servers have it, nightly PPM generation and summaries run once per server.
- Note whether `horizon` or `queue:work`, and `reverb`, are running.

### B4. Files that should exist (BE-01, OPS-03, OPS-14)

```bash
ls -l app/Providers/HorizonServiceProvider.php config/horizon.php public/build/manifest.json 2>&1
```

```bash
grep -n -A8 'viewHorizon' app/Providers/HorizonServiceProvider.php
```

- The two Horizon files should be **copied into git** (fix plan Phase 0).
- If `public/build/manifest.json` is missing, `GET /` returns 500.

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

### C3. Exact role permissions (for the record)

Already captured from screenshots in `13-roles-and-permissions.md`. This gives the exact list if ever needed:

```sql
SELECT r.name AS role, p.name AS permission
FROM roles r
JOIN role_has_permissions rp ON rp.role_id = r.id
JOIN permissions p ON p.id = rp.permission_id
ORDER BY 1, 2;
```

---

## D. Questions for the team (no commands)

| # | Question | Why it matters |
|---|---|---|
| D1 | **Where is the web frontend built and hosted?** (developer laptop and upload? Vercel/Netlify? Docker? which OS?) | The frontend build fails on Linux because of file-name casing (FE-02). If production builds on Linux, the deployed build isn't coming from this repository's current code. |
| D2 | **How many backend servers are there?** | Needed for B3 (scheduler) and for cache/lock behaviour |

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
