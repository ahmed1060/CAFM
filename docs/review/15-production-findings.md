# Production Findings (from the checks of 29–30 Nov 2026)

**Source:** [`14-production-checks.md`](14-production-checks.md), with the results. Checks B1–B4 were run read-only on the live server (`api.hemaiah.app`, one AlmaLinux VPS running the API, Reverb, the queue workers, MySQL 8.0.46 and Redis). C1–C3 were run on the 25 Nov database dump. Nothing on the server was changed.

**Bottom line:** the live server (V1) has **two Critical problems open right now**: phpMyAdmin on the internet and PHP execution under `/storage`. Both are configuration fixes that take minutes. The seeded super-admin password has been changed by the owner (30 Nov). Debug mode is on while the team is still testing.

**Scope (owner, 2026-11-30):** V1 stays with the vendor until the team's **V2** is released. Section 1 is the list to **report to the vendor** for V1. Every item is also designed out of V2 in the fix plan (`12-fix-plan-addendum.md`, workstream **1.I** and the **release checklist**, section 7).

---

## 1. Live system (V1): report to the vendor

Send this list to the vendor. Each step is a configuration change on the live server or in an admin screen. Before any change: take a **database backup** (`mysqldump`) and keep a copy of every file edited. Steps 1–3 are the urgent ones.

| # | Action | Closes | How |
|---|---|---|---|
| 1 | **Take phpMyAdmin off the internet** | PROD-01 | Remove the two `location … /phpMyAdmin` blocks (nginx lines 224–236) from the API server block, then `sudo nginx -t && sudo systemctl reload nginx`. Check that `https://api.hemaiah.app/phpMyAdmin/` and `http://213.165.230.103/phpMyAdmin/` now return 404. When you need it, reach it through an SSH tunnel. An IP allow-list won't work behind Cloudflare until step 6 is done, because nginx only sees Cloudflare's addresses. |
| 2 | **Stop PHP from running anywhere except `index.php`** | PROD-02 / SEC-04 | In the API server block, replace `location ~ \.php$ { … }` with `location = /index.php { …same fastcgi lines… }` and add `location ~ \.php$ { return 404; }` after it. Reload nginx and check that the API still answers. |
| 3 | **Check nothing was already uploaded and run** | PROD-02 | Run the two read-only commands under the table. **If either finds anything, treat the server as compromised:** don't delete it yet, keep the evidence, and get help. |
| 4 | ~~Reset the super-admin password~~ **Done by the owner (30 Nov).** | PROD-03 / SEC-09 | Recommended addition: delete that account's **existing tokens** with the tinker line under the table. In V1, changing a password doesn't sign out other sessions, and tokens never expire (SEC-07). Suspend `client@tameer.com` if nobody uses it. |
| 5 | **Turn debug mode off** when testing ends | PROD-04 / SEC-18 | The owner keeps it on while testing. When done: in `/var/www/tameer-backend/.env` set `APP_DEBUG=false`, then run `php artisan config:cache` and `sudo supervisorctl restart all`, and check that an API error response is short, with no `trace`. For V2 this is in the release checklist (fix plan 7.1). |
| 6 | **Send real client IPs to Laravel** | PROD-05 / SEC-14 | In the nginx `http` block, add `set_real_ip_from` for each [Cloudflare IP range](https://www.cloudflare.com/ips/) and `real_ip_header CF-Connecting-IP;`. Rate limits and logs then use real user IPs. |
| 7 | **Close direct access to the server** | PROD-06 | Remove `213.165.230.103` from the API `server_name`. Restrict ports 80/443 in `firewalld` to Cloudflare's ranges. Switch Cloudflare SSL to **Full (strict)** with a Cloudflare Origin Certificate on nginx port 443, for both `api.` and `ws.hemaiah.app`. Do this in a quiet hour and test logins and websockets afterwards. |

**Step 3 commands** (read-only):

```bash
find /var/www/tameer-backend/storage/app -type f \( -iname '*.php*' -o -iname '*.phtml' -o -iname '*.phar' \)
```

```bash
sudo grep -hiE '/storage/[^ "]*\.ph(p|tml|ar)' /var/log/nginx/access.log*
```

**Step 4: delete the tokens of the reset accounts** (run `php artisan tinker` in `/var/www/tameer-backend`):

```php
App\Models\User::whereIn('email', ['superadmin@tameer.com', 'client@tameer.com'])->get()->each(fn ($u) => $u->tokens()->delete());
```

Afterwards, re-run checks B1 and B2 from `14-production-checks.md` and confirm the results.

---

## 2. New findings from production

| ID | Severity | Finding | Evidence | Fix | Plan |
|---|---|---|---|---|---|
| **PROD-01** | **Critical** | **phpMyAdmin is public** on the API domain and on the bare IP over plain HTTP. Anyone on the internet can try database passwords, and logging in through the IP would send them unencrypted. | `nginx -T` lines 224–236; `/phpMyAdmin/` returns 200 on both addresses | Remove it from public server blocks and use an SSH tunnel (section 1, step 1) | V1: vendor · V2: 1.I step 3 |
| **PROD-02** | **Critical** | **Uploaded PHP files would execute.** The API block runs any `.php` under `public/`, including `/storage`. Any signed-in user can upload any file type, and attached files move to `/storage` with their original extension (SEC-04). It was **not** tested on production, deliberately. | `nginx -T` line 246; `MediaController::upload` validates only `file|max:20480` | Section 1, steps 2–3; code fix SEC-04 (Phase 1) | V1: vendor · V2: 1.I step 2 + SEC-04 |
| **PROD-03** | ~~Critical~~ **Resolved for V1** (password changed 30 Nov) | **The seeded super-admin is active.** `superadmin@tameer.com` was created by `seed:super-admin`, whose password is in the code. Whether it was ever changed is unknown. `client@tameer.com` (demo) is also active. | C1 (25 Nov dump): ids 1 and 9, status active | Section 1, step 4 (done); guard the seed commands (SEC-09, Phase 1) | V1: done (password changed) · V2: SEC-09 + release 7.2 |
| **PROD-04** | **High** (accepted while testing) | **Debug mode is on in production.** Errors return full stack traces, file paths and SQL messages to any caller. API 403 responses were 12,885 bytes each. | B1: `APP_DEBUG=true`, `php artisan about`: Debug Mode ENABLED | Section 1, step 5 | V1: vendor, after testing · V2: release 7.1 |
| **PROD-05** | **High** | **Laravel doesn't see real client IPs.** Every user appears as one of a few Cloudflare addresses, so per-IP rate limits (login, OTP, API) are shared by many users, and audit logs can't tell users apart. | B2: no `set_real_ip_from`/`real_ip_header`; `TrustProxies::$proxies` empty; Cloudflare IPs in the access log | Section 1, step 6; configure `TrustProxies` in code (Phase 1) | V1: vendor · V2: 1.I step 4 |
| **PROD-06** | **High** | **No encryption between Cloudflare and the server, and the server is reachable directly.** Every server block listens on port 80 only, and the API also answers on the bare IP, which bypasses Cloudflare's protection entirely. | B2: all blocks on port 80; `server_name 213.165.230.103 api.hemaiah.app` | Step 7 | V1: vendor · V2: 1.I step 5 |
| **PROD-07** | **Medium** | **Two different workers consume the same queue** with different settings: Horizon allows 800 s, `tameer-worker` allows 3600 s, both with 1 try. Long exports succeed or fail depending on which one picks them up. There are **844 failed jobs**, including 16 site full exports. | B3: supervisord programs; horizon config; failed jobs in the dump | Run only Horizon, with a dedicated `exports` queue (3600 s timeout, below `retry_after` 3700). Review the failed jobs, then prune them. | V1: vendor · V2: 1.I step 7 |
| **PROD-08** | **High** (operational) | **Production isn't deployed from your repository,** and some accounts are outside the company. Live is a checkout of the vendor's Bitbucket repo `myclicx/tameer-backend` (backend only) at commit `1b8729ab` (5 Nov). The pipeline runs there, the Firebase project's owner account isn't known, and the frontend host (`hemaiah.app`) isn't known. Fixes made in this GitHub repo won't reach production until deployment moves. | A2, A3, D1 | **Take ownership:** Bitbucket repo and pipeline (or move deploys to the company's GitHub), Firebase/Google Cloud project, Cloudflare, the frontend host, Google Play / App Store accounts, the server's root access and SSH keys (rotate the deploy key afterwards). Decide one source of truth for the code. | V1: owner reports to vendor · V2: 1.I step 1 |
| **PROD-09** | **Medium** | **Is the database backed up?** Not checked. MySQL runs on the same single server, and the deploy runs `migrate --force` with no backup (OPS-02). | — | Confirm automatic daily backups exist, stored **off** this server, with at least one restore test | V1: vendor · V2: 1.I step 6 |

---

## 3. How the results change earlier findings

| Finding | Before | After the production checks |
|---|---|---|
| **SEC-04** (any file type uploaded to the public folder) | High (Critical if PHP runs under `/storage`) | **Critical, confirmed:** PHP does run there (PROD-02) |
| **SEC-09 / DB-02** (seed accounts) | High | **Critical, confirmed:** the super admin from the seed is active (PROD-03) |
| **SEC-18** (internal errors returned to clients) | Low | **High, confirmed:** debug mode is on (PROD-04) |
| **SEC-14** (weak brute-force protection) | Medium | **High, confirmed:** rate limits are shared across users behind Cloudflare (PROD-05) |
| **INT-01** (admin with no site sees every company) | Critical | **Not happening today:** all 12 admins have a site. The fail-closed fix stays in Phase 1 for future admins. |
| **CLS-01 / FRM-01** (technicians can't execute PPMs; supervisors and site managers can't assign) | Rated against the seed | **Was real in production until 26 Nov.** The 25 Nov dump shows technicians without `work_orders.edit` (403s on live on 26 Nov) and no `work_orders.assign` for supervisors and site managers. The owner's role update on 26 Nov fixed it, and the seed now matches the updated roles. |
| **R8** (clients can complete PPMs) | High | **Fixed:** the owner unticked Work Orders → Edit for client_user on 30 Nov, so production and the seed agree (25 permissions) |
| **BE-01 / OPS-03** (Horizon files missing from git) | High | Files confirmed on the server, and copies taken on 29 Nov (sha256 in `14-production-checks.md`). **Add them to the repository** in the baseline commit. |
| **OPS-10 / BE-13** (scheduler) | Medium | **OK:** one scheduler on one server |
| **Horizon dashboard exposure** | Needs confirmation | **OK:** `/horizon` returns 403 to everyone |
| **API-16** (timestamps without timezone) | Medium | Production timezone is **Africa/Cairo** (the `config/app.php` default; `APP_TIMEZONE` is not set) |
| **DEP-01** (versions) | High | Confirmed: Laravel 10.50.0, PHP 8.2.31 (PHP 8.2 security support ends 31 Dec 2026) |
| **OPS-13** (which CI repo is real) | Medium | Answered: the vendor's backend-only Bitbucket repo (PROD-08) |

**Good news:** the code in this repository is what production runs. Live is at the same commit as the package received, with only `composer.lock` (a Horizon patch version), `package-lock.json` and a cache `.gitignore` differing. So every finding in this review applies to production.

---

## 4. Still open

| Item | Who |
|---|---|
| A2: Firebase key restrictions, App Check, security rules | The Google Cloud project owner (`tameeraapp`), once the account moves to the company |
| D1: where the web frontend is built and hosted | Ask the vendor |
| E: run the backend tests on MySQL 8 | A developer (the company test VM has the same MySQL version as live) |
| C3: re-run the role query on live to confirm it matches `13-roles-and-permissions.md` (the roles were edited on 26 Nov) | Server admin |
| PROD-09: database backups | Server admin |
