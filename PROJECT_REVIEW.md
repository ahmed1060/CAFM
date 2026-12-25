# Tameer CAFM — Full Project Review

| | |
|---|---|
| **Date** | 2026-11-23 |
| **Commit reviewed** | `990b3f7` (Rename tameer_client-v2 to tameer_client) |
| **Scope** | `Website/Backend` (Laravel 10), `Website/Frontend` (React 19), `Mobile App/tameer_client` (Flutter) |
| **Areas** | Backend · Frontend · Security · Mobile · Database · Performance · Testing · CI/CD & config · API contract · Dependencies & licensing · Accessibility & UX · Repo hygiene & docs |
| **Type** | Read-only review: findings and fix plan. No application code was changed. |

> **Final report (10 Dec 2026):** [`docs/CAFM_System_Review_and_Development_Plan.html`](docs/CAFM_System_Review_and_Development_Plan.html) combines the current state, the decisions, the industrial review, the three-phase V2 plan, the release checklist and the work in progress. This file stays the detailed reference.

> **Implementing Phase 1 with a coding agent (Codex):** start at [`AGENTS.md`](AGENTS.md). It points to [`docs/v2/DECISIONS.md`](docs/v2/DECISIONS.md), the task list [`docs/v2/PHASE-1.md`](docs/v2/PHASE-1.md), the log [`docs/v2/PHASE-1-LOG.md`](docs/v2/PHASE-1-LOG.md) and the setup guide [`docs/v2/CODEX-SETUP.md`](docs/v2/CODEX-SETUP.md).

**How to read this document**

- This file is the entry point. It has the executive summary, the scorecard, the issues that several reviewers found from different angles, a phased **fix plan** that covers every finding, the things only production can confirm, and an index of all findings.
- Each finding has its full write-up in one of the detail files below: exact `file:line` locations, a code excerpt as evidence, the impact, a concrete fix and an effort estimate.

| # | Detail file | Areas |
|---|---|---|
| 1 | [`docs/review/01-security.md`](docs/review/01-security.md) | Security (`SEC-*`), OWASP-tagged, with attack scenarios |
| 2 | [`docs/review/02-backend-code.md`](docs/review/02-backend-code.md) | Backend architecture & code quality (`BE-*`) |
| 3 | [`docs/review/03-database-performance.md`](docs/review/03-database-performance.md) | Database (`DB-*`) and backend performance (`PERF-*`) |
| 4 | [`docs/review/04-frontend.md`](docs/review/04-frontend.md) | Frontend code (`FE-*`), frontend performance (`PERF-FE-*`), accessibility & UX (`A11Y-*`) |
| 5 | [`docs/review/05-mobile.md`](docs/review/05-mobile.md) | Flutter mobile app (`MOB-*`) |
| 6 | [`docs/review/06-api-contract.md`](docs/review/06-api-contract.md) | API contract between backend, web and mobile (`API-*`) |
| 7 | [`docs/review/07-testing-ci-deps-hygiene.md`](docs/review/07-testing-ci-deps-hygiene.md) | Testing (`TEST-*`), CI/CD & config (`OPS-*`), dependencies & licensing (`DEP-*`), repo hygiene & docs (`HYG-*`) |
| 8 | [`docs/review/08-work-order-type-department.md`](docs/review/08-work-order-type-department.md) | Work-order type & department investigation (`WO-*`), see [section 8](#8-addendum-work-order-type-and-department-investigation-and-a-system-wide-consistency-sweep) |
| 9 | [`docs/review/09-sweep-backend-integrity.md`](docs/review/09-sweep-backend-integrity.md) | Sweep: optional, unscoped and stale fields (`INT-*`) |
| 10 | [`docs/review/10-sweep-classifications.md`](docs/review/10-sweep-classifications.md) | Sweep: duplicated classifications & reference data (`CLS-*`) |
| 11 | [`docs/review/11-sweep-forms-notifications.md`](docs/review/11-sweep-forms-notifications.md) | Sweep: form rules across clients & notifications (`FRM-*`) |
| 12 | [`docs/review/12-fix-plan-addendum.md`](docs/review/12-fix-plan-addendum.md) | **Fix plan for V2** in the three development phases: files 8–11, the **PPM department** feature, the **V2 environment and server hardening** (1.I) and the **V2 release checklist** (section 7) |
| 13 | [`docs/review/13-roles-and-permissions.md`](docs/review/13-roles-and-permissions.md) | **Production roles and permissions** (from the owner's screenshots, 2026-11-26), changes from the old seed, re-rated findings, and role settings to confirm |
| 14 | [`docs/review/14-production-checks.md`](docs/review/14-production-checks.md) | **Production checks: how-to and results** (29–30 Nov 2026) |
| 15 | [`docs/review/15-production-findings.md`](docs/review/15-production-findings.md) | **What the production results mean:** steps to take today, new findings PROD-01…09, and re-rated findings |

**Severity scale**

| Severity | Meaning |
|---|---|
| **Critical** | Exploitable security hole, data loss, or a core feature broken right now |
| **High** | Serious bug, security weakness, or performance problem likely to hit real users |
| **Medium** | Real but limited impact, or high maintenance cost |
| **Low** | Cleanup, consistency, nice-to-have |

**Effort:** **S** = under half a day · **M** = half a day to 2 days · **L** = more than 2 days.

---

## 1. Executive summary

Tameer has a **sound skeleton**:

- Routes sit behind Sanctum.
- Write endpoints use FormRequests and every model declares `$fillable`.
- Statuses are enums, and queries are parameterised (no SQL injection found).
- Exports stream in constant memory.
- The PPM generator is idempotent and well tested.
- The web app is code-split and strict-mode TypeScript.
- The Flutter app has a clean layering and full English/Arabic parity.

**Production checks on 29–30 Nov confirmed live problems in V1:** phpMyAdmin is open to the internet, uploaded PHP files would execute under `/storage`, and debug mode is on (the seeded super-admin password has since been changed). They're reported to the vendor (Phase 0) and designed out of **V2**, which this plan builds (fix plan 1.I and section 7).

**It is not yet safe to run as a multi-tenant product.** Authorization is enforced by hand, controller by controller, and about a third of controllers skip it:

- **A company admin can promote themselves to `super_admin`, or reset the super admin's password** (SEC-01).
- **About 35 endpoints in 8 controllers read, change or delete other tenants' records by ID** (SEC-02, SEC-08).
- **Public sign-up lets the registrant choose any role** (SEC-06).
- **Two-factor authentication is enforced only by the web UI.** The API hands out a fully working token before the code is checked (SEC-05).
- **The mobile app switches off TLS certificate checking for all traffic in every build** (MOB-01). Logins and tokens can be intercepted on any shared Wi-Fi.

**Several user-facing flows are broken today:**

- Mobile supervisors cannot assign corrective work orders (API-01).
- Any mobile validation error logs the user out (MOB-03).
- Mobile account deletion always fails (MOB-04). This also breaks an App Store rule.
- Four web screens are unreachable for every user because of permission names the backend doesn't have (FE-05).
- The web app cannot be built on Linux (FE-02).
- Real-time notifications stop after every login until the page is reloaded (FE-04).
- Arabic users see raw keys such as `validation.required` (BE-06).

**There is no safety net.**

- The backend test suite cannot run from a clean checkout. A gitignored `HorizonServiceProvider` is registered in config, so a fresh clone or a new server can't boot (BE-01).
- Every push to `main` deploys straight to production, with no tests and no backup before `migrate --force` (OPS-01, OPS-02).
- Laravel 10 has been out of security support since Feb 2025. `composer audit` lists 71 advisories, including a PhpSpreadsheet XXE reachable from user uploads (DEP-01, DEP-02, SEC-10).

**Recommended order:**

| When | What |
|---|---|
| Today | Production checks and password rotation (Phase 0), which need no code |
| Week 1 | The security fixes (Phase 1), most of them small |
| Weeks 2–3 | Repair broken features and data integrity (Phase 2) while building CI and tests (Phase 3) |
| Then | Performance (Phase 4), the Laravel upgrade (Phase 5), and ongoing consistency and UX work (Phase 6) |

Phases 0–2 are roughly **3–4 developer-weeks**. Most items are S or M.

---

## 2. Scorecard

The counts are as rated by each area's reviewer. The same root issue sometimes appears in two or three areas; section 3 merges those, and the fix plan uses the merged view.

| Area | Rating | Critical | High | Medium | Low | Detail |
|---|---|---:|---:|---:|---:|---|
| Security | **Poor** | 2 | 8 | 6 | 4 | [01](docs/review/01-security.md) |
| Backend code | **Needs work** | 0 | 7 | 15 | 4 | [02](docs/review/02-backend-code.md) |
| Database | **Fair** | 0 | 3 | 8 | 3 | [03](docs/review/03-database-performance.md) |
| Backend performance | **Needs work** | 0 | 7 | 6 | 1 | [03](docs/review/03-database-performance.md) |
| Frontend code | **Needs work** | 1 | 5 | 8 | 4 | [04](docs/review/04-frontend.md) |
| Frontend performance | **Fair** | 0 | 0 | 3 | 3 | [04](docs/review/04-frontend.md) |
| Accessibility & UX | **Needs work** | 0 | 2 | 5 | 2 | [04](docs/review/04-frontend.md) |
| Mobile app | **Needs work** | 1 | 5 | 16 | 12 | [05](docs/review/05-mobile.md) |
| API contract | **Needs work** | 1 | 7 | 13 | 3 | [06](docs/review/06-api-contract.md) |
| Testing | **Poor** | 0 | 3 | 3 | 1 | [07](docs/review/07-testing-ci-deps-hygiene.md) |
| CI/CD & configuration | **Poor** | 0 | 4 | 9 | 1 | [07](docs/review/07-testing-ci-deps-hygiene.md) |
| Dependencies & licensing | **Needs work** | 0 | 3 | 5 | 2 | [07](docs/review/07-testing-ci-deps-hygiene.md) |
| Repo hygiene & docs | **Fair** | 0 | 0 | 2 | 4 | [07](docs/review/07-testing-ci-deps-hygiene.md) |
| **Total (202 findings)** | | **5** | **54** | **99** | **44** | |

**Measured facts from the review:**

| Check | Result |
|---|---|
| Backend tests | 122 tests in 35 files. **0 can run from a clean checkout.** In a patched scratch copy on SQLite, 11 passed and 110 DB tests were blocked by MySQL-only migrations; their real status needs a MySQL 8 run. |
| `composer audit` | 71 advisories in 15 packages (2 critical, 24 high) |
| `npm audit`, Frontend | 31 vulnerabilities (2 critical, 19 high); runtime `axios`, `react-router` and `zod` are affected |
| `npm audit`, Backend | 12 vulnerabilities (Vite 5 toolchain) |
| Frontend `eslint` | 51 errors, 33 warnings |
| Frontend `tsc -b` / `vite build` | **Fails** on Linux with 5 errors, all caused by import-path casing |
| Frontend bundle (built with casing fixed) | Every page, including `/login`, loads about 1.67 MB raw / about 490 KB gzip of JS |
| API surface | 271 routes (252 handlers), all under `/api/v1`. Web uses 157 endpoints, mobile 48, both 24. **75 handlers are used by neither client.** |
| Mobile tests | 1 file, the default Flutter counter template, which would fail |

---

## 3. Issues found by several reviewers

Each row is one root cause seen from different angles. Fix it once, then close every listed ID.

| Root issue | Reported as | Merged severity |
|---|---|---|
| User management has no role hierarchy or tenant check (privilege escalation) | SEC-01 | **Critical** |
| Object endpoints not scoped to the user's company/site (IDOR, cross-tenant writes) | SEC-02, SEC-08, TEST-03 | **Critical** |
| Mobile disables TLS certificate validation | MOB-01 | **Critical** |
| Mobile supervisors assign corrective WOs through a PPM-only endpoint | API-01 | **Critical** (core feature broken) |
| 2FA enforced only by the clients; server issues a full token before OTP; OTP not rate-limited | SEC-05, FE-01, MOB-05, API-06 | **High** |
| Public registration accepts any role, including `super_admin` | SEC-06, BE-07, API-20 | **High** |
| Unauthenticated test/debug routes live in production | BE-02, SEC-16, OPS-04, API-21 | **High** |
| Seed accounts and `seed:super-admin` use fixed, public passwords with no production guard | SEC-09, DB-02, BE-07, BE-22 | **High** |
| `HorizonServiceProvider` registered but gitignored, so a fresh checkout can't boot or test | BE-01, OPS-03, TEST-01 | **High** |
| Tokens never expire or get revoked; stored in `localStorage` and plaintext `SharedPreferences` | SEC-07, MOB-02, FE-13 | **High** |
| Uploads accept any file type into the public web root | SEC-04 | **High** (Critical if PHP runs under `/storage`) |
| Vulnerable and end-of-life dependencies | SEC-10, DEP-01, DEP-02, DEP-03, DEP-08 | **High** |
| Mobile treats every 422 as "unauthorized" and logs the user out | MOB-03, API-02 | **High** |
| Mobile delete-account uses POST; the route is DELETE-only | MOB-04, API-03 | **High** |
| Mobile login outcomes don't match the backend (inactive / no-site) | API-05, MOB-19 | **High** |
| Arabic validation messages missing; `Accept-Language` matched exactly | BE-06, API-07, MOB-11, FE-12 | **High** |
| Web realtime client captures the token at page load | FE-04, API-08 | **High** |
| Work-order status changes: no state machine, transactions or locking | BE-03, BE-04, DB-06, PERF-10 | **High** |
| `MAX()+1` number generation races; PPM generator silently drops work orders | BE-05, PERF-04, PERF-03 | **High** |
| Lists return the whole table unless `?page` is sent; `per_page` uncapped | PERF-01, BE-10, API-10, SEC-19 | **High** |
| Imports re-parse the workbook per chunk; retries insert duplicates | BE-14, PERF-05 | **High** |
| No quality gates or safe deploy | OPS-01, OPS-02, OPS-05, OPS-07, SEC-11, OPS-06 | **High** |
| `env()` used outside `config/`, so it's ignored after `config:cache` | BE-17, OPS-08 | Medium |
| Jobs/scheduler not single-server; workers not restarted on deploy | BE-13, OPS-05, OPS-10, PERF-12 | Medium |
| Push notifications: token per request, no timeouts, no refresh/unregister | BE-12, PERF-11, MOB-08, API-18 | Medium |
| Response envelope / pagination / error shapes inconsistent | BE-11, BE-18, API-09, API-10, API-12 | Medium |
| Soft deletes don't propagate; hard-delete cascades would erase history | BE-20, DB-04, DB-01 | Medium–High |
| Long exports run inside HTTP requests | BE-16, PERF-09 | Medium |
| Hard-coded English strings despite en/ar support | BE-19, FE-12, MOB-29 | Medium |
| Only mobile test is the default counter template | MOB-21, TEST-06 | Medium |
| Frontend dependency hygiene (devtools, duplicate router, `moment`) | PERF-FE-04, DEP-06 | Low–Medium |
| Flutter dependency hygiene | MOB-24, DEP-07 | Low–Medium |
| Template READMEs, no root README | HYG-01, MOB-34 | Medium |

---

## 4. Fix plan

Tick the boxes as items land. Each item lists the findings it closes; the detail files have the exact locations and code sketches.

### Phase 0 — Live system (V1): report to the vendor

**Scope (owner, 2026-11-30):** this plan builds **V2**. V1 keeps running under the vendor until V2 is released. Production was checked on 29–30 Nov: results in [`docs/review/14-production-checks.md`](docs/review/14-production-checks.md), meaning and steps in [`docs/review/15-production-findings.md`](docs/review/15-production-findings.md). **Section 1 of that file is the list to send the vendor.** The same problems are designed out of V2 in fix plan workstream **1.I**, and debug mode is switched off in the **V2 release checklist** (fix plan section 7).

For the vendor (V1):

- [ ] **Take phpMyAdmin off the internet.** *(PROD-01, Critical)*
- [ ] **Stop PHP from running outside `index.php`**, then check that no `.php` file was already uploaded. *(PROD-02 / SEC-04, Critical)*
- [ ] **Pass real client IPs from Cloudflare**, and close direct IP access with TLS between Cloudflare and the server. *(PROD-05, PROD-06)*
- [ ] **Confirm database backups** (daily, off the server, restore-tested). *(PROD-09)*
- [ ] **Run only one queue consumer** and review the 844 failed jobs. *(PROD-07)*
- [ ] **Turn debug mode off** when testing ends. *(PROD-04)*
- [ ] **Firebase key restrictions** (needs the `tameeraapp` owner). *(SEC-20)*
- [x] ~~Seeded super-admin password~~: **changed by the owner, 30 Nov.** Recommended: also delete that account's old tokens. *(PROD-03)*
- [x] ~~Client users completing PPMs~~: **fixed**, Work Orders → Edit unticked for client_user (30 Nov).
- [x] ~~Horizon dashboard~~ OK (403) · ~~admins without a site~~ OK (0 of 12) · ~~several schedulers~~ OK (one).

For V2 (the team): the Horizon files copied from the server on 29 Nov go into the baseline commit (fix plan 1.I step 1). Production ownership is moved to the company (PROD-08): V2 is deployed from this repository, on company accounts.

### Phase 1 — Week 1: close the security holes

| ✓ | Fix | Closes | Effort |
|---|---|---|---|
| [x] | **Delete the unauthenticated test routes** (`test-notification-mail`, the broadcast test) from `routes/api/v1/api.php`. | BE-02, SEC-16, OPS-04, API-21 | S |
| [x] | **Remove `role` from `RegisterRequest`** and assign `client_user` on the server. Notify active approvers of pending registrations. | SEC-06, BE-07 (registration), API-20, INT-24 | S |
| [x] | **Mobile hotfix release:** delete `MyHttpOverrides` / `HttpOverrides.global` in `lib/main.dart`. | MOB-01 | S |
| [x] | **Role hierarchy and tenant check for user management.** Use a `UserPolicy` (or `authorize()` in the FormRequests): an actor can only touch users in their own company/sites and can't assign a role above their own. Only `super_admin` can create or edit `admin`/`super_admin` or change another user's email/password. | SEC-01 | M |
| [x] | **Tenant scoping on every object endpoint.** Apply the existing `AuthorizesSiteAccess` / `HandlesSiteScoping` traits (already used correctly by about 13 controllers) to the remaining controllers: Incidents, Checklists, MaintenanceTasks, WorkPermit tasks, AssetMedia, Users, the Companies export, and the rest listed in SEC-02. On create and import, derive `site_id`/`company_id` from the authenticated user, or validate them against the user's allowed sites. Add a cross-tenant feature test per controller. | SEC-02, SEC-08, part of TEST-03 | L |
| [x] | **Add permission middleware to unprotected controllers** (AssetCategory, department assignment, and the rest listed in SEC-03). | SEC-03 | M |
| [x] | **Enforce 2FA on the server.** At login, issue a token with only a `2fa:pending` ability. Swap it for a full token after `/2fa/verify`. Add middleware on the protected group that rejects pending tokens. Throttle OTP attempts per user (for example 5 per 15 minutes) and expire the code. Then make the mobile app handle `two_factor_required`. | SEC-05, FE-01, MOB-05, API-06, SEC-14 (OTP only) | M |
| [x] | **Lock down uploads.** Use an allowlist of mimes/extensions, save under a server-generated name with a server-chosen extension, keep files on a private disk and serve them through an authorized controller or temporary signed URLs. | SEC-04 | M |
| [x] | **Token lifecycle.** Set `sanctum.expiration`. Revoke all tokens on suspend, deactivate, password change and reset. On mobile, move the token to `flutter_secure_storage` and set `android:allowBackup="false"`. On the web, stop exposing the query cache on `window`. Longer term, move to Sanctum's cookie-based SPA auth instead of a bearer token in `localStorage` (not done in P1-14). | SEC-07, MOB-02, FE-13 | M |
| [x] | **Patch dependencies within the current constraints.** Run `composer update phpoffice/phpspreadsheet laravel/framework league/commonmark symfony/* phpseclib/phpseclib guzzlehttp/* nette/utils nette/schema --with-all-dependencies` and re-run `composer audit`. Run `npm audit fix` for runtime `axios`/`react-router`/`zod`. Remove unused devtools packages from `dependencies`. | SEC-10, DEP-02, DEP-03, DEP-04 | S |
| [x] | **Guard dev-only commands and seeders** (`seed:super-admin`, demo/debug seeders) with `app()->isProduction()` checks. Generate random passwords instead of fixed ones. | SEC-09, DB-02, BE-22, PROD-03 (V2 seed tooling) | S |
| [x] | **Preserve custom role grants when reseeding.** Add missing defaults and reserve a full reset for an explicit option on existing installations. | DB-10 | S |
| [x] | **Remaining Medium security items:** per-account login/reset throttling, unauthenticated tenant/user enumeration, quota/licence self-edit, formula injection in exports (prefix `= + - @` cells with `'`), plaintext passwords in emails, raw error messages, CORS/websocket origins. | SEC-12, SEC-13, SEC-14, SEC-15, SEC-17, SEC-18, SEC-19 | S each |

### Phase 2 — Weeks 2–3: fix broken features and data integrity

**Mobile app**

- [x] Add a corrective-assignment path. Either let `assign` accept corrective WOs, or point the app at the corrective assign endpoint. *(API-01)* · S
- [x] Map 422 to a validation exception that shows the server's `errors`. Only 401 should log the user out. *(MOB-03, API-02)* · S–M
- [x] Send DELETE for delete-account. *(MOB-04, API-03)* · S
- [x] Send the incident classification as the field the backend expects. *(API-04)* · S
- [x] Align login outcomes for inactive and no-site accounts. The backend and app should agree on status codes and payload. *(API-05, MOB-19)* · S
- [x] Harden the offline queue. A 401 must not wipe it, syncs must merge instead of overwrite, and permanently failing items must be shown to the user. *(MOB-06)* · M
- [x] Fix logout and push. Make logout work offline, clear state, and unregister the FCM token. Handle token refresh. *(MOB-07, MOB-08, MOB-09, API-18)* · M · *API-18 server side done in P1-21 (15 Dec 2026); mobile side open.*
- [x] Save the chosen language and send it as `Accept-Language`. *(MOB-11)* · S

**Web app**

- [x] Fix import-path casing (`@/core/theme` → `@/core/Theme`, `layout/sidebar` → the real case) and delete the six `* (2).ts(x)` duplicates. Add a Linux build to CI so this can't come back. *(FE-02)* · S
- [x] Call `queryClient.clear()` and disconnect Echo on logout. *(FE-03)* · S
- [x] Create the Echo client lazily with the current token, reconnect on login, and `leave()` channels on logout. *(FE-04, API-08)* · M
- [x] Use the real permission names (`work_permits.view_list`, `incidents.view_list`, …). Generate a shared permission-name list from `PermissionEnum` so they can't drift again. *(FE-05)* · S–M
- [x] Add route `errorElement`s or error boundaries, plus error states in tables and lists. *(FE-06)* · M
- [x] Make the axios interceptor handle missing `response`, add timeouts, and map 422 `errors` to form fields. *(FE-07, FE-09, API-12)* · M
- [x] Fix the optimistic "mark as read" for notifications. *(FE-11)* · S

**Backend**

- [x] Add `lang/ar/validation.php`. Parse `Accept-Language` with `$request->getPreferredLanguage(['en','ar'])`. Set `fallback_locale` to `en` unless Arabic must be the default. *(BE-06, API-07)* · S
- [x] Add a work-order state machine: an allowed-transitions table, `DB::transaction` plus `lockForUpdate()` around each transition, and idempotent hold/resume for the SLA timer. *(BE-03, PERF-10)* · M
- [x] Wrap multi-step writes in `DB::transaction`: user create, register, asset + media + QR, company create, PPM task linking. Move file moves to after commit. *(BE-04, DB-06, BE-21)* · M
- [x] Generate numbers safely with a per-year counter row updated under `lockForUpdate()`, or retry on unique violation. In the PPM generator, tell a real duplicate from a number collision, log skips, and don't advance `next_due` when creation failed. *(BE-05, PERF-04)* · M
- [x] Propagate soft deletes. Stop PPM generation for deleted sites, and change history-bearing FKs from `cascade` to `restrict`. *(DB-04, BE-20, DB-01)* · M
- [ ] Make import chunks idempotent with an upsert keyed on the row number, and parse the workbook once. *(BE-14, PERF-05)* · M
- [x] Remaining data-integrity items. *(DB-05, DB-07, DB-08, DB-09)* · S–M each

### Phase 3 — Weeks 2–4, in parallel: tests, CI and safe deploys

- [x] **Make the suite runnable.** Use a MySQL 8 service in CI (the migrations are MySQL-only). Commit the Horizon files (Phase 0). Build or stub the Vite manifest for `Feature\ExampleTest`. Make `migrate:fresh` and rollbacks reproducible from an empty database, adding a schema dump if needed. *(TEST-01, DB-11)* · S–M
  - [x] **TEST-01 (P1-00 portion).** Run the suite on MySQL 8 in Codex Cloud, record the baseline, and guard the test database before migrations.
  - [x] **BE-01, OPS-03, DEP-04 and TEST-01 (P1-01 portion).** Track Horizon's configuration and provider, restrict the dashboard to super admins, update the withdrawn dependency versions, and run `Feature\ExampleTest` without a Vite manifest.
  - [x] **TEST-01 (P1-02 portion).** Run the suite on MySQL 8 in pull-request CI, upload the JUnit report and reject new failures against the Phase 1 baseline.
- [x] **Factories** for the models the new tests need. *(DB-14)* · M
- [x] **Regression tests for Phase 1.** Login, register, 2FA, reset, logout, token revocation, cross-tenant access per controller, role escalation, and channel authorization. *(TEST-02, TEST-03)* · M–L
- [x] **Tests for core workflows.** Corrective WO lifecycle and SLA, incidents, work permits, exports, media, notifications. *(TEST-04, TEST-07)* · M
- [x] **CI gates before deploy.** `composer validate`, `pint --test`, `phpunit`, `composer audit`, frontend `eslint` + `tsc -b` + `vite build` on Linux, `flutter analyze` + `flutter test`. Deploy only from a green `main` or a tag, with a manual approval step. Move the pipeline to the monorepo root. *(OPS-01, OPS-12, OPS-13, HYG-02)* · M
  - [x] **OPS-01, OPS-12, OPS-13 and HYG-02 (P1-02 CI portion).** Add a root GitHub Actions workflow for backend, frontend and mobile checks on pull requests. Backend tests and the Linux web build block regressions. Audit, formatting, lint and mobile checks report their results.
- [x] **Safer deploys.** Use release directories with an atomic symlink switch (Deployer/Envoyer style). Back up before migrations, `php artisan down` around non-trivial migrations, run `horizon:terminate` / `queue:restart` and restart Reverb, and keep a rollback command. *(OPS-02, OPS-05, OPS-07)* · M
- [x] **Harden the pipeline's SSH and sudo setup.** Pin the server host key instead of `StrictHostKeyChecking=no`, stop printing key lines to the log, and narrow the sudo rules. *(SEC-11, OPS-06)* · S
- [x] **Scheduler and jobs.** Add `onOneServer()` + `withoutOverlapping()`, idempotent summary jobs, and a documented cron. *(BE-13, OPS-10, PERF-12)* · S–M
- [x] **Configuration.** Move `env()` calls into `config/` files and complete `.env.example`. *(BE-17, OPS-08, OPS-11, OPS-14)* · S
- [x] **Observability.** Add error tracking, a `/health` endpoint, rotating logs and structured log context. *(OPS-09, BE-23)* · S
- [x] **Front-end test tooling.** Add Vitest + Testing Library for the web app, and replace the Flutter counter test with real bloc and widget tests. *(TEST-05, TEST-06, MOB-21)* · M
- [ ] **Mobile build setup.** Separate dev and prod flavors, and make Gradle work without `key.properties` for debug builds. *(MOB-17, MOB-22)* · M

### Phase 4 — Month 2: performance and scale

- [x] Add indexes on `work_orders(status, work_order_type, created_at, completed_at)` plus the composite list filters, `notifications(user_id, read_at)` and `assets(status)`. *(DB-03)* · S
- [x] Always paginate lists, with a default `per_page` and a hard cap (for example 100). *(PERF-01, BE-10, SEC-19)* · S
- [x] Remove N+1 queries. Eager-load in list endpoints, drop the full audit log from list rows, and enable `Model::preventLazyLoading()` outside production. *(PERF-02)* · M
- [x] Batch-load the PPM generator's checklists and category trees, and use a per-year counter instead of a full scan. *(PERF-03)* · M
- [x] Aggregate analytics with grouped queries, cap date ranges, and cache with short TTLs. *(PERF-06)* · M
- [x] Fix the hot queries: drop `OR is_global` (it's never set) and add a generated column or index for the JSON-path lookup. *(PERF-07)* · S
- [x] Remaining backend performance items: search, queued exports, push token caching, the dead `Redis::keys()` cache layer and repeated queries. *(PERF-08, PERF-09, BE-16, PERF-11, BE-12, PERF-13, PERF-14, BE-15)* · S–M each
- [x] Frontend: remove the catch-all `vendor-main` `manualChunks` rule, lazy-load the four statically imported pages, and fix the building/floor N+1 requests. *(PERF-FE-01, PERF-FE-02, PERF-FE-03, PERF-FE-05, PERF-FE-06)* · S–M
- [x] Mobile: resize photos before upload, fix list pagination, and stop fetching data in `build()`. *(MOB-20, MOB-14, MOB-13)* · S–M

### Phase 5 — Months 2–3: platform upgrade

Start this only after Phase 3, so the tests can catch regressions.

- [ ] **Laravel 10 → 11 → 12 and PHP 8.3+.** The server's PHP 8.2 reaches end of life on 2026-12-31. Upgrade Sanctum, Horizon and Reverb with it, and replace the `"*"` constraints with real ranges. *(DEP-01, DEP-05)* · L
- [ ] **Frontend dependency cleanup.** Use `react-router` only (drop `react-router-dom`), replace `moment` with `date-fns`/`dayjs`, and drop `@chakra-ui/icons` (Chakra v2) and `@tanstack/preact-devtools`. *(DEP-06, PERF-FE-04)* · S–M
- [ ] **Flutter dependency updates.** Replace unmaintained packages and keep debug tooling out of release builds. *(DEP-07, MOB-24, MOB-10)* · M
- [ ] Replace `simple-qrcode` (unmaintained). Retire the backend Vite 5 toolchain if it only serves the debug page. *(DEP-10, DEP-08)* · S

### Phase 6 — Ongoing: consistency, UX and maintainability

- [ ] **API contract.** Use one response envelope, one pagination shape, one translatable-field shape, and ISO-8601 timestamps with timezone. Generate enums and permission names for TypeScript and Dart from the backend. Write down a versioning and rollout rule for installed mobile apps. *(API-09 – API-19, BE-11, BE-18)* · M–L
- [ ] **Accessibility.** Make custom widgets keyboard-operable, add `aria-label`s to icon buttons, meet WCAG AA contrast, add landmarks and headings, switch `<html lang/dir>` for Arabic, and keep feedback on screen longer than a toast. *(A11Y-01 – A11Y-09)* · M
- [ ] **i18n.** Move hard-coded strings into translation files on all three clients, and finish RTL. *(BE-19, FE-12, MOB-29, A11Y-05)* · M
- [ ] **Backend structure.** Merge the duplicated work-order and KPI logic, and either use repositories or remove the empty ones. Split the 14 controllers over 400 lines. *(BE-08, BE-09, BE-24, BE-25, BE-26)* · L, incremental
- [ ] **Frontend structure.** Fix API types and reduce `any`/casts, fix the lint errors, set module boundaries, and remove the unused Redux store and dead code. *(FE-08, FE-10, FE-14, FE-15, FE-16, FE-17, FE-18)* · M–L
- [ ] **Mobile structure.** Split the "god" `AuthBloc`, hide or finish the mock admin screens and the empty Support tab, add error states with retry, add route guards, and tighten lints. *(MOB-12, MOB-15, MOB-16, MOB-18, MOB-23, MOB-25 – MOB-33)* · M–L
- [ ] **Schema cleanup.** Remove duplicate sources of truth and dead columns or tables. Make column types consistent (decimal for money, enums vs integers). *(DB-12, DB-13)* · M
- [ ] **Docs and hygiene.** Add a root README for the monorepo and replace the template READMEs. Remove committed artifacts (`bundle-analysis.html`) and stray scripts, fix `.gitignore` gaps, set the project licence, and prune dead endpoints and client code. *(HYG-01, HYG-03 – HYG-06, MOB-34, DEP-09, API-22, API-23, API-24)* · S–M

---

## 5. Confirm on production

> **Update 30 Nov 2026:** most of these checks have now been run. See [`docs/review/14-production-checks.md`](docs/review/14-production-checks.md) for the results and [`docs/review/15-production-findings.md`](docs/review/15-production-findings.md) for what they mean. Still open: Firebase restrictions, the frontend host, the MySQL test run, a fresh role query on live, and database backups.

The review had no access to servers, production `.env` files, the Firebase console or a MySQL database. These checks can change a finding's severity.

| Check | Why it matters | Findings |
|---|---|---|
| Does nginx execute PHP inside `public/storage`? | If yes, file upload becomes remote code execution (Critical) | SEC-04 |
| Were seed accounts created in production, and were their passwords changed? | If not rotated, this is a Critical account takeover | SEC-09, DB-02 |
| Contents of the server's untracked `HorizonServiceProvider` and its `viewHorizon` gate | `/horizon` exposes job payloads, which contain plaintext passwords and OTPs | BE-01, SEC-17 |
| `APP_ENV`, `APP_DEBUG`, `LOAD_TEST_IPS` | Debug pages leak internals; whitelisted IPs skip rate limits | SEC-18, OPS-11 |
| `CACHE_DRIVER`, `QUEUE_CONNECTION`, number of servers running `schedule:run` | These decide whether locks hold, listeners run inline, and PPM runs once or once per server | PERF-12, PERF-13, BE-13, OPS-10 |
| Does nginx set the real client IP (`real_ip` / `CF-Connecting-IP`)? | Otherwise per-IP throttling is effectively global | SEC-14 |
| Does nginx pass arbitrary `Host` headers? (`TrustHosts` is disabled) | Stored media URLs could point to an attacker's host | [Security → Needs confirmation](docs/review/01-security.md) |
| Where is the frontend built: Linux, Docker or a hosting platform? | On Linux, FE-02 is Critical because the build fails | FE-02 |
| Does `public/build` exist on the backend server? | `GET /` returns 500 without it | [Testing/CI → Needs confirmation](docs/review/07-testing-ci-deps-hygiene.md) |
| `APP_TIMEZONE` in production | Sets how far timestamps are off for users | API-16 |
| Firebase API key restrictions, security rules and App Check | These protect the project, not the hidden config file | SEC-20 |
| Is the real CI a separate backend-only Bitbucket repo? | Decides where the CI work in Phase 3 lives | OPS-13 |
| A full backend test run on MySQL 8 | 110 DB tests have never been run during this review | TEST-01 |

Each detail file ends with its own **Needs confirmation** section with more of these checks. **Step-by-step commands for all of them are in [`docs/review/14-production-checks.md`](docs/review/14-production-checks.md).**

---

## 6. Strengths to keep

- **Data access is safe from SQL injection.** All input goes through Eloquent bindings. `TranslatableSearch` whitelists identifiers and escapes LIKE wildcards.
- **Validation discipline is good.** 89 controller actions use typed FormRequests, there is no `$request->all()` anywhere in `app/`, and every model declares `$fillable`. Statuses use 39 enum classes instead of magic numbers.
- **The password-reset link flow is built well.** It uses a 32-byte random token stored hashed, a 15-minute expiry, single use, and a generic response.
- **Some async work is done carefully.** Jobs take IDs rather than models. Imports and exports have timeouts, retries and `failed()` handlers. System logs are written after commit, and `retry_after` is set above the longest job.
- **The PPM generator is idempotent** (unique cycle key plus a cache lock) and is the best-tested part of the backend.
- **Exports stream in constant memory** through `chunkById` and a streaming XLSX writer.
- **The web app** is code-split (about 50 lazy routes), uses `strict` TypeScript with zero `@ts-ignore`, keeps server state only in React Query, uses virtualized long lists, and has no XSS sinks.
- **The mobile app** has a clean core/domain/features layering, 357-key English/Arabic parity, and a well-designed offline mode (it needs the hardening in MOB-06).
- **The API** is documented with a generated OpenAPI spec (268 of 271 routes), and the purpose-built mobile endpoints match their Dart models field for field.
- **The repository is clean.** No secrets in git history, no large binaries, and all third-party licences are permissive (MIT, BSD, Apache, ISC).

---

## 7. Method and limitations

**How the review was done**

- Seven reviewers worked in parallel, each on one group of areas. The work was read-only.
- Every finding cites `file:line` and was checked by reading the code. Unconfirmed suspicions are kept apart under "Needs confirmation" in each detail file.
- During consolidation, **every Critical and a sample of High findings were re-checked by hand** against the source: SEC-01, SEC-02, SEC-04, SEC-05/MOB-05, SEC-06, MOB-01, MOB-02, MOB-03, MOB-04, API-01, BE-01, BE-06, FE-02, FE-05, PERF-01, PERF-04 and DEP-04. All held, with one correction to DEP-04: the upstream git tags were removed, but Packagist still lists the versions.

**Commands run**

- `composer audit --locked`, `npm audit --package-lock-only` (Frontend and Backend)
- `npm ci`, `eslint`, `tsc -b`, `vite build` (the build on a scratch copy with casing fixed, to measure bundle size)
- `composer install` and `phpunit` on a scratch copy (SQLite)
- `git` history and size checks

**What was not possible**

- No MySQL server, so the DB-backed tests never ran.
- No Flutter SDK, so the mobile review is static.
- No access to production servers, web-server config, the production `.env`, or the Firebase/GCP consoles.
- The GitHub zipball API was blocked in the sandbox, so dist installs of the locked `nette/*` commits couldn't be tested.

**Housekeeping:** dependency folders created during the review (`vendor/`, `node_modules/`) were deleted afterwards. No tracked file other than this report was changed.

---

## 8. Addendum: work-order type and department investigation, and a system-wide consistency sweep

The project owner asked for an investigation of the two values chosen when creating a work order, the **type** and the **department**, followed by a search of the whole system for similar problems. This adds **74 findings** (5 Critical, 18 High, 35 Medium, 16 Low) in four detail files.

| # | Detail file | Prefix | Critical | High | Medium | Low |
|---|---|---|---:|---:|---:|---:|
| 8 | [`docs/review/08-work-order-type-department.md`](docs/review/08-work-order-type-department.md) | `WO-*` | 1 | 5 | 3 | 1 |
| 9 | [`docs/review/09-sweep-backend-integrity.md`](docs/review/09-sweep-backend-integrity.md): optional, unscoped and stale fields | `INT-*` | 1 | 8 | 11 | 5 |
| 10 | [`docs/review/10-sweep-classifications.md`](docs/review/10-sweep-classifications.md): duplicated classifications, reference data, client enum copies | `CLS-*` | 1 | 1 | 7 | 4 |
| 11 | [`docs/review/11-sweep-forms-notifications.md`](docs/review/11-sweep-forms-notifications.md): form rules across clients, notifications vs visibility | `FRM-*` | 2 | 4 | 14 | 6 |

### Root cause in one sentence

"What kind of work is this" is stored twice, as a hard-coded **service type** (plus maintenance category) and as an admin-managed **department**, and the two are never linked. The service type decides the **SLA**; the department decides **who can see the request and who can be assigned**. The `work_order_type` field (PPM/Corrective) itself is handled correctly; the server sets it.

### The patterns the sweep found across the system

1. **Empty scope fails open or fails closed.** A NULL department hides a corrective from admins and supervisors (WO-02). A company admin with no site membership sees **every tenant's data** (INT-01). Incidents and checklists with no site disappear (INT-04, INT-15).
2. **Permissions are split between two families for one lifecycle.** Corrective actions use `corrective_requests.*` and PPM actions use `work_orders.*`. The seeded roles miss key PPM permissions, so technicians can't execute PPMs and supervisors can't assign them (CLS-01).
3. **Reference data that a role needs but can't load.** Client users can't load departments, so the mobile request form can't be submitted (WO-03).
4. **Clients and backend disagree on field names and rules.** Examples: `note` vs `notes` (FRM-03), `on_hold_comments` vs `remarks` (FRM-04), edit forms re-sending photos (FRM-05), CSV accepted by the web but rejected by every backend import (FRM-21), and different password rules (FRM-07).
5. **Foreign IDs are checked only for existence.** About 130 `exists:` rules ignore tenant, soft-delete and active state (INT-17). Plans, assignments and locations can point across sites or companies (INT-02, INT-06, INT-13, WO-09).
6. **Updates don't re-derive dependent data.** SLA targets, schedules, asset scope, assignees and denormalised copies go stale after edits (WO-04, INT-09, INT-11, INT-12, INT-19).
7. **Notifications don't follow visibility.** People are notified about records they can't open, while the people who can act get nothing (WO-08, FRM-15 to FRM-18).
8. **Global data is editable by tenants.** Departments, asset categories and other shared tables can be changed by one company for all companies (WO-06, INT-03, INT-20).

### Unique Critical issues

| ID | Issue | Production check |
|---|---|---|
| **INT-01** | A company admin with no site membership gets no site filter, so they see every company's data in 12 list endpoints. Sites created later are never added to the admin. | Check whether any admin has zero site memberships |
| **CLS-01** (= FRM-01) | Seeded roles: technicians lack `work_orders.edit`, so they can't tick PPM tasks or complete, hold or resume a PPM. Supervisors and site managers lack `work_orders.assign`, so they can't assign PPMs. | **Checked 2026-11-26: not a production problem.** Production grants these permissions, and the seed now matches. D6 is still needed so technicians act only on their own work. See [`13-roles-and-permissions.md`](docs/review/13-roles-and-permissions.md) |
| **WO-03** (= FRM-02) | Client users can't load `GET /departments`, so the mobile request form, which requires a department, can never be submitted. | **Confirmed in production 2026-11-26:** client_user has no department permission. Also new from the same screen, **R8**: client users have `work_orders.edit`, so they can complete PPMs at their site. Owner decision 2026-11-29: remove it (done in the seed; untick in production). See [`13-roles-and-permissions.md`](docs/review/13-roles-and-permissions.md) |

### Overlaps between files

These are counted once in the fix plan:

| Same issue | Reported as |
|---|---|
| Technicians and supervisors blocked on PPMs | CLS-01 = FRM-01 (and listed as unconfirmed in INT) |
| Client can't load departments | WO-03 = FRM-02 |
| PPM assignment accepts any user | INT-06 ≈ FRM-14 |
| Users without departments | INT-08 extends WO-02 |
| Missing SLA | INT-10 extends WO-05 |
| Department scope applied only in the corrective controller | CLS-04 extends WO-02 and WO-08 |
| CSV/Excel import mismatch | FRM-21 covers every import |

### Fix plan

The full fix plan for these 74 findings is in **[`docs/review/12-fix-plan-addendum.md`](docs/review/12-fix-plan-addendum.md)**. It has:

- decisions to make first (D1–D6)
- step-by-step workstreams 1.A–1.H and 2.A–2.D, with effort and "done when" criteria
- the **department for PPMs** feature design: schema, backfill, generator, visibility, assignment, notifications, web, mobile, tests and rollout order
- a checklist of all 74 findings

Estimates: Phase 1 addendum about 11–16 developer-weeks, Phase 2 addendum about 3–5 developer-weeks. Some of this overlaps with the Phase 1 security work above.

Owner decisions (see the decision log in the fix plan):

- **D1, routing (revised 2026-11-29): merge.** "Work Order Type" (service type) and department are one concept: a per-company, editable **Department** list with its own categories, which decides SLA, visibility, assignment, notifications and reports. Each site ticks which departments it offers. No staff-only (hidden) departments: clients see every department their site offers, for transparency. Built in Phase 1.
- **D2:** departments per company (moved into Phase 1).
- **D3:** a PPM's department lives on its plan.
- **D4:** company admins stay department-scoped.
- **D5:** all existing data belongs to the Maintenance department.
- **D6, execution:** option 2. One `work_orders.execute` permission for both types; technicians act only on their assigned work; supervisors, site managers and admins act on behalf with a recorded reason; clients close or reopen only their own requests.
- **Owner request:** align the seeded roles with production, in both the code (`PermissionEnum`, non-destructive `RolePermissionSeeder`, migration) and the report (fix plan 1.A step 0). This is waiting for the production role screenshots.
- **Owner answers 2026-11-26:** the Vitality pilot waits until Phases 1 and 2 are done; acting on behalf requires a reason; clients close or reopen only their own requests. Final report: HTML in the industrial document's style in `docs/` plus a private shareable link, with a current-state summary that links to the detail files. Pilot decisions are deferred, and the implementation start is to be asked once the plan is final.
- **Team (2026-11-29):** two full-stack developers. Estimates stay in developer-weeks.
- **Owner answers 2026-11-30:** the plan is for **V2**. V1 stays live with the vendor until V2 is released, and live findings are reported to the vendor and built into V2 (1.I). The super-admin password has been changed, and client users' Work Orders → Edit is unticked. Debug mode stays on while testing, and the off-switch steps are in the V2 release checklist. **Machine scan:** a per-site setting "Require machine scan" (scan only, no picking) for Hard-service departments; staff can pick from the list when a sticker is damaged.
- **Industrial document review (owner, 2026-11-30):** corrections C1, C3, C4 and C5 approved; **C2 withdrawn**, because site-level location for assets is intentional. **C4: imports and exports are Excel only.** Gaps G1–G8 and G10–G13 approved; G9 (AI rule drafting) deferred; G11 (machine on corrective requests) uses **option (c)**: the requester may pick or scan the machine, and staff can correct it (Phase 2, 2.C step 2).
- **Owner answers 2026-11-29:** the three-phase split is agreed; production role settings R1–R7, R9 and R10 are intended; R8 is changed so client users can't complete PPMs; the merged field (if D1 becomes "merge") is called **Department** on screen.

Summary by phase:

| Phase | Addendum findings |
|---|---|
| **Phase 1: fix, enhance and stabilize** | **New feature: department for PPMs** (1.D, with one visibility, assignment and notification rule for both work-order types) and the **merge of service type into Department** (1.C step 9). Plus all Critical and High bugs, contract mismatches and integrity fixes: WO-01…10, INT-01…19, INT-21…25, CLS-01…04, CLS-08 (site-level location kept, generated PPMs stop guessing a building and floor), CLS-11, CLS-13, FRM-01…26 (workstreams 1.A–1.H) |
| **Phase 2: prepare for the new modules** | Data-model consolidation the industrial and warehouse modules depend on: **CLS-05/07** (incident and permit vocabularies), **CLS-06** (one frequency/scope source), **CLS-09** (asset status derived from work orders, needed for downtime), **CLS-10** (one spare-parts model, needed for the warehouse), **CLS-12** (remaining enums from the API), **INT-20** (ownership of global tables) |
| **Phase 3: new modules** | Built on the Phase 2 consolidation above |

---

## Appendix — Index of all findings

Severity and effort are as rated in each detail file. Open the linked file for location, evidence and fix.

### Security — [`docs/review/01-security.md`](docs/review/01-security.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| SEC-01 | Company admin can make themselves super admin or take over any account (no role hierarchy or tenant check in user management) | Critical | M |
| SEC-02 | Cross-tenant IDOR: object endpoints load records by ID with no site or company scoping | Critical | L |
| SEC-03 | Controllers with no function-level (permission) checks; global reference data writable by any user | High | M |
| SEC-04 | Arbitrary file upload is published into the web root under its original name and extension, at predictable public URLs | High ¹ | M |
| SEC-05 | Two-factor authentication is not enforced server-side, and the OTP has no attempt limit | High | M |
| SEC-06 | Self-registration lets the registrant choose any role, including `admin` or `super_admin`, at any tenant's site | High | S |
| SEC-07 | Tokens never expire and are not revoked on suspension, deactivation, password change or reset; client-side storage is weak | High | M |
| SEC-08 | Cross-tenant writes through user-supplied `site_id`/`company_id` on import, create and update | High | M |
| SEC-09 | Default super-admin credentials: fixed email and trivial password, used by the production bootstrap command | High | S |
| SEC-10 | Known-vulnerable dependencies (PhpSpreadsheet XXE/DoS reachable from user imports; Laravel 10 is past end of life) | High | M |
| SEC-11 | Deploy pipeline: host-key checking disabled, root-equivalent sudo rules, key lines printed to CI logs | Medium | S |
| SEC-12 | Company admins can raise their own licence quotas; licence middleware is a no-op | Medium | S |
| SEC-13 | Spreadsheet formula (CSV/Excel) injection in data exports | Medium | S |
| SEC-14 | Weak brute-force and abuse protection on authentication endpoints | Medium | S |
| SEC-15 | Unauthenticated tenant enumeration and user enumeration | Medium | S |
| SEC-16 | Unauthenticated test endpoints left in production routes | Medium | S |
| SEC-17 | Plaintext passwords and OTPs in email and queue payloads; passwords printed in mobile logs | Low | S |
| SEC-18 | Internal error details returned to clients | Low | S |
| SEC-19 | Permissive CORS and websocket origins, public API docs, unbounded page size | Low | S |
| SEC-20 | Firebase client configuration committed to git (semi-public by design) | Low | S |

### Backend code — [`docs/review/02-backend-code.md`](docs/review/02-backend-code.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| BE-01 | `config/app.php` registers a gitignored `HorizonServiceProvider`, so a fresh checkout cannot boot | High ¹ | S |
| BE-02 | Unauthenticated debug routes in the production API | High | S |
| BE-03 | Work-order workflow has no state machine, no transactions and no locking | High | M |
| BE-04 | Multi-step writes without transactions leave partial records | High | M |
| BE-05 | PPM generator can silently lose work orders and bypasses the service layer | High | M |
| BE-06 | Arabic validation messages are raw keys; locale negotiation is fragile | High | S |
| BE-07 | Security issues found in passing (hand-off to the security/authz reviewer) | High | S–M |
| BE-08 | Duplicated domain logic across parallel implementations | Medium | M |
| BE-09 | Layering is inconsistent: empty repositories, fat controllers, controller-to-controller calls | Medium | L |
| BE-10 | `BaseQueryBuilder` and `BaseRepository`: unbounded lists, request coupling, broken dead cache code | Medium | S–M |
| BE-11 | Error handling: 200-on-failure, swallowed exceptions, raw messages sent to clients | Medium | M |
| BE-12 | Push notifications: no token caching, no timeouts, valid tokens deleted, duplicate service | Medium | S |
| BE-13 | Jobs and scheduler: non-idempotent retries, no single-server guard, workers not restarted on deploy | Medium | S–M |
| BE-14 | Import pipeline: non-idempotent chunk retries, hidden partial imports, per-chunk full re-parse, wrong row numbers | Medium | M |
| BE-15 | Synchronous broadcasting makes Reverb a hard dependency for imports | Medium | S |
| BE-16 | Long-running exports run inside HTTP requests | Medium | M |
| BE-17 | `env()` called outside `config/` — ignored under `config:cache` | Medium | S |
| BE-18 | API response contract is inconsistent | Medium | S |
| BE-19 | User-facing text is hard-coded in English despite en/ar support; summary emails lose formatting | Medium | M |
| BE-20 | Soft-delete cascades are ad hoc | Medium | M |
| BE-21 | Filesystem side effects inside DB transactions (photo moves) | Medium | S |
| BE-22 | Dev/demo tooling without environment guards | Medium | S |
| BE-23 | Logging quality | Low | S |
| BE-24 | Dead and misleading code | Low | S |
| BE-25 | Hand-rolled streaming XLSX/ZIP writer | Low | M |
| BE-26 | Smaller Laravel best-practice gaps | Low | S–M |

### Database & backend performance — [`docs/review/03-database-performance.md`](docs/review/03-database-performance.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| DB-01 | Hard-delete cascades would erase work-order history (latent) | High | M |
| DB-02 | Seed accounts with hard-coded, publicly known passwords and no environment guard | High | S |
| DB-03 | Missing indexes on the hot filter and sort columns | High | S |
| DB-04 | Soft-deleting a site does not propagate; PPM keeps generating work orders for deleted sites | Medium | M |
| DB-05 | Business-key uniqueness and soft deletes are handled inconsistently | Medium | M |
| DB-06 | Multi-step writes without transactions | Medium | M |
| DB-07 | Executed work orders reference mutable checklist templates | Medium | M |
| DB-08 | PPM `next_due` drifts for month-end anchors | Medium | S |
| DB-09 | Relation sync silently ignores empty arrays | Medium | S |
| DB-10 ✓ | Re-running the role seeder overwrites customised role permissions (closed in P1-03) | Medium | S |
| DB-11 | Migration history is not reproducible, and rollbacks are broken | Medium | M |
| DB-12 | Duplicate sources of truth and dead schema | Low | M |
| DB-13 | Column type and enum consistency | Low | M |
| DB-14 | Factory coverage | Low | M |
| PERF-01 | List endpoints return the whole table unless `?page` is sent, and `per_page` is uncapped | High | S |
| PERF-02 | N+1 queries and oversized payloads in API resources | High | M |
| PERF-03 | Nightly PPM generation makes O(assets × checklists × category depth) queries and an O(year) scan per insert | High | M |
| PERF-04 | Sequence numbers come from MAX()+1 without locking; the PPM generator silently loses work orders on collision | High | M |
| PERF-05 | Imports re-parse the whole workbook for every chunk, and retries are not idempotent | High | M |
| PERF-06 | Analytics and dashboards issue dozens of sequential COUNTs, loop over user-controlled ranges and hydrate whole result sets | High | M |
| PERF-07 | Hot-path queries that can't use an index | High | S |
| PERF-08 | Search relies on non-sargable LIKE and correlated EXISTS subqueries | Medium | M |
| PERF-09 | Synchronous, in-memory exports for assets, incidents, sites and companies | Medium | M |
| PERF-10 | Status transitions use check-then-act and reload the model repeatedly | Medium | M |
| PERF-11 | Push notifications fetch a new OAuth token per device and have no HTTP timeout | Medium | S |
| PERF-12 | Queue topology and operations | Medium | S |
| PERF-13 | The repository cache layer is dead code but still runs Redis KEYS on every write | Medium ¹ | S |
| PERF-14 | Minor repeated queries | Low | S |

### Frontend, performance & accessibility — [`docs/review/04-frontend.md`](docs/review/04-frontend.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| FE-01 | 2FA is enforced only by SPA routing; the API accepts the pre-OTP token | Critical ¹ | M |
| FE-02 | Production build and type-check fail on Linux (import-path casing) and duplicate "(2)" files | High ¹ | S |
| FE-03 | Logout leaves the React Query cache populated, so the next user sees the previous user's data | High | S |
| FE-04 | Real-time (Echo/Reverb) is broken after login, opens duplicate sockets, and never leaves channels | High | M |
| FE-05 | Routes, menus and sections use permission names the backend does not have | High | S–M |
| FE-06 | No route error boundaries, and query errors are almost never rendered | High | M |
| FE-07 | Axios interceptor crashes on network errors, spams toasts, and lacks timeouts and cancellation | Medium | M |
| FE-08 | API layer types are wrong, and TypeScript escape hatches are widespread | Medium | L |
| FE-09 | Forms: Laravel 422 errors never reach fields, validation is inconsistent, and private RHF APIs are used | Medium | M |
| FE-10 | Lint fails (51 errors, 33 warnings), including real bugs | Medium | M |
| FE-11 | The optimistic "mark as read" for notifications is broken | Medium | S |
| FE-12 | i18n gaps: hardcoded strings, locale detection, date and number formatting | Medium | M |
| FE-13 | Bearer token is stored in localStorage and the query cache is exposed on `window` | Medium | M–L |
| FE-14 | Module boundaries, dead code and duplication | Medium | L |
| FE-15 | Routing and guard details | Low | S |
| FE-16 | The Redux store is vestigial | Low | S |
| FE-17 | Small logic bugs | Low | S |
| FE-18 | Tooling and config hygiene | Low | S |
| PERF-FE-01 | Every page loads about 490 KB gzip of JS because of the catch-all `vendor-main` chunk | Medium ¹ | S–M |
| PERF-FE-02 | Four static page imports pull about 226 KB of feature code into the entry chunk | Medium | S |
| PERF-FE-03 | N+1 requests in the site building/floor hierarchy | Medium | S |
| PERF-FE-04 | Unused and heavy dependencies; devtools packages in `dependencies` | Low | S |
| PERF-FE-05 | Oversized images | Low | S |
| PERF-FE-06 | Polling and refetch patterns | Low | S–M |
| A11Y-01 | Core custom widgets are mouse-only | High | M |
| A11Y-02 | Icon-only buttons have no accessible name, and links wrap buttons | High | S–M |
| A11Y-03 | Primary button and accent text colours fail WCAG AA contrast | Medium | S |
| A11Y-04 | Mobile navigation and the language dropdown are not accessible | Medium | S–M |
| A11Y-05 | Arabic/RTL support is incomplete | Medium | M |
| A11Y-06 | Missing landmarks and headings | Medium | S |
| A11Y-07 | Feedback relies on transient toasts; one destructive action has no confirmation | Medium | M |
| A11Y-08 | Form labelling gaps | Low | S |
| A11Y-09 | Focus-style, responsive and motion details | Low | S |

### Mobile app — [`docs/review/05-mobile.md`](docs/review/05-mobile.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| MOB-01 | TLS certificate validation is disabled globally in all builds | Critical | S |
| MOB-02 | Non-expiring bearer token and user profile stored in plaintext SharedPreferences, included in Android backups | High | S–M |
| MOB-03 | HTTP 422 validation errors are treated as "unauthorized" and kick the user to the login screen; server error messages are discarded | High | S–M |
| MOB-04 | In-app account deletion is broken (HTTP method mismatch) | High | S |
| MOB-05 | The mobile login skips the 2FA step that the web app enforces | High | M |
| MOB-06 | Queued offline technician work can be silently lost | High | M |
| MOB-07 | Logout is incomplete: it needs the network, keeps user state and keeps the device subscribed to pushes | Medium | S |
| MOB-08 | The FCM token is registered only as a login header, with no refresh handling | Medium | S |
| MOB-09 | Push notification display bugs: empty titles, duplicates, and taps that do nothing | Medium | M |
| MOB-10 | Response bodies, including the login token, and FCM payloads are printed in release builds | Medium | S |
| MOB-11 | The language choice is never saved and Accept-Language always uses the device locale | Medium | S |
| MOB-12 | One shared "god" AuthBloc for auth, profile, notifications and security causes cross-talk between tabs | Medium | M |
| MOB-13 | Data is fetched inside build(), and controllers are leaked | Medium | S |
| MOB-14 | Pagination is broken or missing on list screens | Medium | S–M |
| MOB-15 | Placeholder and mock screens ship to real users | Medium | M |
| MOB-16 | Error states leave blank screens with no retry and no pull-to-refresh | Medium | M |
| MOB-17 | No environment separation: production URL and Firebase project are hard-coded | Medium | M |
| MOB-18 | Offline QR scans are replayed using the GPS position at sync time | Medium | S |
| MOB-19 | Login outcomes do not match the backend responses (inactive account, site not set) | Medium | S |
| MOB-20 | Photos are uploaded at full resolution and read entirely into memory | Medium | S |
| MOB-21 | The only test is the default counter template, and it fails | Medium | M |
| MOB-22 | Android Gradle configuration fails for every build variant without `key.properties` | Medium | S |
| MOB-23 | Dead token-refresh code with latent bugs | Low | S |
| MOB-24 | Unused, unmaintained and outdated dependencies; debug tooling in release | Low | S–M |
| MOB-25 | Android hardening: no code shrinking, unused permissions | Low | S |
| MOB-26 | iOS configuration gaps | Low | S |
| MOB-27 | Architecture: layering leaks, naming errors and duplication | Low | M |
| MOB-28 | Loose lint configuration and analyzer-level issues | Low | S–M |
| MOB-29 | Localization, RTL and accessibility gaps | Low | M |
| MOB-30 | Permission prompts at launch, before any context | Low | S |
| MOB-31 | Data-at-rest and configuration hygiene | Low | S |
| MOB-32 | Miscellaneous correctness issues | Low | S |
| MOB-33 | No route guards | Low | S |
| MOB-34 | The README is the Flutter template | Low | S |

### API contract — [`docs/review/06-api-contract.md`](docs/review/06-api-contract.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| API-01 | Mobile supervisors assign corrective work orders through a PPM-only endpoint | Critical | S |
| API-02 | Mobile treats every 422 as "Unauthorized" and sends the user to the login screen | High | S |
| API-03 | Mobile delete-account uses POST; backend only accepts DELETE | High | S |
| API-04 | Mobile incident type sends a classification id, which the backend stores as free-text title and type | High | S |
| API-05 | Inactive and no-site logins return message-only errors, but mobile expects a 200 with `user.status` | High | S |
| API-06 | The 2FA flag is advisory only: mobile ignores it and the server never enforces it | High | M |
| API-07 | Arabic validation messages come back as raw keys; locale negotiation is fragile | High | S |
| API-08 | The web Echo client captures the token at page load, so realtime breaks after an in-app login | High | S |
| API-09 | No single response envelope; responses come in several shapes | Medium | M |
| API-10 | Five pagination shapes, and pagination switches on only when `?page` is sent | Medium | M |
| API-11 | The mobile request list reads `maintenance_category`, which the list resource never returns | Medium | S |
| API-12 | Web error interceptor: crashes without a response, shows blank toasts for blob errors, never uses `errors` | Medium | S |
| API-13 | Enum values are duplicated by hand in each client and have drifted | Medium | M |
| API-14 | Translatable fields come in three shapes | Medium | M |
| API-15 | Realtime and push payloads differ from REST, and the clients read keys that are never sent | Medium | S |
| API-16 | Timestamps have no timezone, and formats are mixed | Medium | M |
| API-17 | No mobile-safe versioning or rollout path | Medium | M |
| API-18 | Device-token lifecycle: endpoints unused and tokens not cleaned up | Medium | S |
| API-19 | Mixed snake_case and camelCase keys in work-order payloads | Medium | S |
| API-20 | Public registration accepts any role, including `super_admin` | Medium | S |
| API-21 | Public, unauthenticated debug routes in the production API | Medium | S |
| API-22 | Dead client code targeting missing or mismatched endpoints | Low | S |
| API-23 | Backend endpoints not used by either client (75 of 252 handlers) | Low | M |
| API-24 | Docs drift, and a GET endpoint with side effects | Low | S |

### Testing, CI/CD, dependencies & hygiene — [`docs/review/07-testing-ci-deps-hygiene.md`](docs/review/07-testing-ci-deps-hygiene.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| TEST-01 | Backend test suite cannot run from a clean checkout and is never run in CI | High | S |
| TEST-02 | Authentication and account-security flows have no tests | High | M |
| TEST-03 | Authorization and tenant isolation are mostly untested | High | L |
| TEST-04 | Core workflows untested: corrective WO lifecycle and SLA, incidents, work permits, PPM plans, exports, media, notifications | Medium | M |
| TEST-05 | Frontend has no test tooling at all | Medium | M |
| TEST-06 | The only mobile test is the default counter template and cannot pass | Medium | M |
| TEST-07 | Test infrastructure debt: missing factories, template tests, a skipped test | Low | M |
| OPS-01 | No quality gates: every push to `main` deploys straight to production | High | M |
| OPS-02 | Migrations run against live production with no backup, maintenance mode or rollback; in-place `git reset --hard` | High | M |
| OPS-03 | `HorizonServiceProvider` is registered but gitignored, so any fresh checkout or new server fails to boot | High | S |
| OPS-04 | Unauthenticated test/debug endpoints are deployed to production | High | S |
| OPS-05 | Queue workers, Horizon and Reverb are not restarted on deploy; Horizon config is unversioned | Medium | S |
| OPS-06 | Deploy SSH and sudo hardening gaps | Medium | S |
| OPS-07 | Non-atomic, in-place deploy locks the web server out of `storage/` mid-deploy | Medium | M |
| OPS-08 | `env()` used outside `config/` is ignored after `config:cache` | Medium | S |
| OPS-09 | Observability: no error tracking, unrotated debug log, no health check, no structured logs | Medium | S |
| OPS-10 | Scheduler not documented or guarded, though PPM generation depends on it | Medium | S |
| OPS-11 | `.env.example` is incomplete and has unsafe or stale defaults | Medium | S |
| OPS-12 | No frontend or mobile pipeline; frontend runtime config is hard-coded | Medium | M |
| OPS-13 | Pipeline file location doesn't fit the monorepo | Medium | S |
| OPS-14 | Minor config and deploy cleanup | Low | S |
| DEP-01 | Laravel 10 is out of security support; the PHP 8.2 runtime reaches EOL in about 5 weeks; PHP constraints are inconsistent | High | L |
| DEP-02 | `composer audit`: 71 advisories in 15 packages (2 critical, 24 high), several on input-parsing paths | High | S |
| DEP-03 | Frontend `npm audit`: 31 vulnerabilities (2 critical, 19 high), including runtime packages | High | S |
| DEP-04 | `composer.lock` pins `nette/*` releases that were withdrawn upstream | Medium | S |
| DEP-05 | Unbounded `"*"` constraints and skeleton package identity | Medium | S |
| DEP-06 | Frontend dependency hygiene: unused devtools in `dependencies`, the wrong Chakra icon package, duplicate routers, legacy `moment` | Medium | S–M |
| DEP-07 | Flutter dependencies: unmaintained packages, several 2+ majors behind, debug tooling in release builds | Medium | M |
| DEP-08 | Backend npm toolchain (Vite 5) is vulnerable and only serves a debug page | Medium | S |
| DEP-09 | Licensing: the product declares itself MIT; no LICENSE file | Low | S |
| DEP-10 | `simplesoftwareio/simple-qrcode` is effectively unmaintained | Low | S |
| HYG-01 | READMEs are framework templates; no root README; docs are stale or inaccurate | Medium | M |
| HYG-02 | Formatting and lint configs exist but nothing enforces them | Medium | S–M |
| HYG-03 | Committed generated artifacts | Low | S |
| HYG-04 | `.gitignore` gaps and oddities | Low | S |
| HYG-05 | Stray scripts and docs at app roots | Low | S |
| HYG-06 | Directory names with spaces and mixed case | Low | S |

¹ The detail file qualifies this severity, for example "High (Critical if …)". See the finding for the condition.


### Addendum findings (section 8)


#### Work-order type & department — [`docs/review/08-work-order-type-department.md`](docs/review/08-work-order-type-department.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| WO-01 | Service type and department are two unlinked classifications of the same thing | High | M |
| WO-02 | `department_id` is optional, but a NULL department hides the request from admins and supervisors | High | S |
| WO-03 | Client users can't load departments, so the mobile request form can never be submitted | Critical ¹ | S |
| WO-04 | Editing type, priority or department doesn't recompute the SLA or recheck the assignee; conditional rule differs between create and update | Medium | M |
| WO-05 | Missing SLA rows are silent | Medium | S |
| WO-06 | Departments are global, editable by any company admin, and their state isn't checked | High | M |
| WO-07 | `assignDepartments` has no permission check, so anyone can widen their own visibility | High ¹ | S |
| WO-08 | The creation notification ignores department scope | Medium | S |
| WO-09 | Location and asset aren't checked against the request's site for non-admin creators | High ¹ | S |
| WO-10 | Leftovers that show the confusion | Low | S |

#### Sweep: backend data integrity — [`docs/review/09-sweep-backend-integrity.md`](docs/review/09-sweep-backend-integrity.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| INT-01 | Company admin with no site membership gets unscoped, all-tenant lists; admins never gain new sites | Critical | S |
| INT-02 | PPM plans accept assets and checklists from any site or company; the scheduler then creates work orders in the asset's site | High | S |
| INT-03 | Asset-category tree: a parent cycle crashes the nightly PPM run for all tenants; deletes have no usage check | High | S |
| INT-04 | Incidents with no site are invisible to everyone but super admins, and nobody is notified | High | S |
| INT-05 | An Active PPM plan with no `next_due` is never scheduled and never shows as overdue | High | S |
| INT-06 | Open PPM assignment accepts any user ID (any role, status, site or company); corrective assignment doesn't check site membership | High | S |
| INT-07 | Site deactivation (`INACTIVE`) is stored but nothing enforces it | High | M |
| INT-08 | Users can be created with no department, leaving admins and supervisors blind and technicians unassignable; clearing departments doesn't clear them | High | S |
| INT-09 | User lifecycle changes don't revalidate dependent state; removing a site can lock a multi-site user out | High | M |
| INT-10 | A missing SLA counts as "on time" in every report; `require_sla_configuration` is never enforced; a deleted SLA can't be recreated | Medium ¹ | S |
| INT-11 | Updating a PPM plan doesn't re-derive its schedule or asset scope | Medium ¹ | M |
| INT-12 | Moving an asset or changing its category doesn't propagate; editing a work permit wipes manually attached assets | Medium | M |
| INT-13 | Location hierarchy isn't kept consistent: zones and units can point across sites, and a building move leaves stale copies | Medium ¹ | S |
| INT-14 | Work-order task endpoints attach any maintenance task and edit closed work orders | Medium | S |
| INT-15 | Checklist scope fields go stale on update, and checklists with no site are invisible | Medium | S |
| INT-16 | PPM work orders for uncategorised assets have zero tasks and can be closed with one photo; derived location is arbitrary | Medium ¹ | S |
| INT-17 | About 130 `exists:` rules accept soft-deleted rows and ignore `active`/`status` | Medium | M |
| INT-18 | Site notifications go to suspended and inactive users | Medium ¹ | S |
| INT-19 | Changing a site's `company_id` doesn't re-derive quotas, memberships or notification settings | Medium | S |
| INT-20 | Inventory of global (cross-tenant) tables: no ownership, and imports create shared rows | Medium | M |
| INT-21 | The work-permit update request reads the wrong route parameter, so its unique-ignore and task-ownership checks never run | Low | S |
| INT-22 | Deleting a PPM plan leaves its open PPM work orders actionable | Low | S |
| INT-23 | Spare-part `asset_id` is a snapshot that goes stale when the work order's asset changes | Low | S |
| INT-24 | Self-registration without a role creates a role-less account, and site leaders aren't told about it | Low | S |
| INT-25 | Asset and checklist category inputs aren't checked for hierarchy or level | Low | S |

#### Sweep: classifications & reference data — [`docs/review/10-sweep-classifications.md`](docs/review/10-sweep-classifications.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| CLS-01 | One work-order lifecycle, two permission families: technicians can't execute PPMs; supervisors and site managers can't assign them | Critical ¹ | M |
| CLS-02 | PPM work orders carry made-up classifications; the plan's own classification is linked to none of them | High | M |
| CLS-03 | Soft/Hard service class is stored on both plan and asset, is optional, and isn't derived from service type | Medium | S |
| CLS-04 | Department scope is enforced only in `CorrectiveWorkOrderController`; dashboards, analytics, supervisor mobile and open PPMs ignore it | Medium | M |
| CLS-05 | Incident "type" and "classification" are two unlinked vocabularies; each client interprets them differently | Medium | M |
| CLS-06 | PPM plan and checklist each carry their own frequency and asset scope; the checklist's values are silently ignored or mismatched | Medium | M |
| CLS-07 | Work permits: three classification axes, and asset links that are both derived from the category and edited by hand | Medium | M |
| CLS-08 | Location is modelled three ways; PPM work orders get a made-up building and floor | Medium | M |
| CLS-09 | Asset status and maintenance dates are manual copies of work-order state | Medium | S–M |
| CLS-10 | Spare parts are split into "requested" (correctives) and "used" (PPMs) tables that never meet | Low | M |
| CLS-11 | Hand-copied labels: raw i18n keys, English text in the Arabic UI, and labels generated from code | Low | S |
| CLS-12 | Reference-data endpoints exist but both clients hard-code; unknown ids break the UI | Low ¹ | M |
| CLS-13 | Dead and conflicting duplicates | Low | S |

#### Sweep: forms & notifications — [`docs/review/11-sweep-forms-notifications.md`](docs/review/11-sweep-forms-notifications.md)

| ID | Finding | Severity | Effort |
|---|---|---|---|
| FRM-01 | Technicians cannot complete, hold, resume or tick tasks on Open PPMs from mobile (missing `work_orders.edit`) | Critical | S |
| FRM-02 | Client users cannot create corrective requests on mobile: the required department list is forbidden to them | Critical | S |
| FRM-03 | Web "Complete order" sends `note`; backend reads `notes`, so the mandatory completion note is silently discarded | High | S |
| FRM-04 | Mobile "Put PPM on hold" sends `on_hold_comments`; backend requires `remarks` | High | S |
| FRM-05 | Incident and asset edit forms re-send existing photos; each save duplicates every photo and removed photos are never deleted | High | M |
| FRM-06 | The "Site manager" chosen on a site is not a member of that site, so they cannot open it and receive none of its notifications | High | S |
| FRM-07 | Password rules differ: mobile 6, backend 8, web change-password adds complexity | Medium | S |
| FRM-08 | Asset "Notes" field is collected on register and edit but never stored | Medium | S |
| FRM-09 | Site Settings lets users edit "Zones" and "Buildings" counts that the backend drops | Medium | S |
| FRM-10 | The site shown on screen is ignored on create for non-admins and honoured inconsistently on update | Medium | M |
| FRM-11 | User edit allows blanking email, first and last name | Medium | S |
| FRM-12 | Saving a work permit recreates all its tasks and wipes their work types | Medium | S |
| FRM-13 | Ticking a PPM task on mobile erases the task's notes | Medium | S |
| FRM-14 | PPM assignment accepts any user id, and corrective assignment doesn't check the site; the assignee is notified about a work order they can't open | Medium | S |
| FRM-15 | Company admins receive daily and weekly KPI summaries for sibling sites they can't access | Medium | S |
| FRM-16 | New Open PPMs notify nobody; the `WorkOrderCreated` listener is dead and would target the wrong people if wired | Medium | M |
| FRM-17 | No notifications for any work-order step after assignment; requesters are never notified | Medium | M |
| FRM-18 | "New technician pending approval" goes to roles that can't activate users and misses the people who can | Medium | S |
| FRM-19 | "SLA breach alerts" setting is offered but nothing sends SLA breach notifications | Medium | M |
| FRM-20 | Activating users: bulk activation silently replaces the password the user chose; single activation keeps it | Medium | S |
| FRM-21 | Every web import accepts `.csv`; every backend import accepts only xlsx/xls | Low | S |
| FRM-22 | Incident notifications: imports send one push per row, and taps lead nowhere | Low | S |
| FRM-23 | Mobile notification taps route Open PPM notifications to the QR scanner and drop every other kind | Low | S |
| FRM-24 | Fields required on one client but not the other or the backend | Low | M |
| FRM-25 | Minor length and range mismatches | Low | S |
| FRM-26 | `corrective_requests.change_priority` is never enforced; client users can change priority via update | Low | S |
