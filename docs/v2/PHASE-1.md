# Phase 1: Fix, Enhance and Stabilise (task list)

**Goal:** make the current system safe, correct and testable, and prepare V2's own environment, so Phase 2 and 3 can build on it.
**Effort:** about 16–22 developer-weeks, plus the owner's dev-server testing at the eight stage gates (about half a day to a day each, more for Stage 4) and the fixes it turns up.
**Branch:** `v2`.
**Rules:** `AGENTS.md`. **Decisions:** `DECISIONS.md` (don't re-decide).

**How to use this list.** Work top to bottom; a stage's tasks can run in any order once their dependencies are done. **Owner decision 15 Dec 2026: one dev-server test after all of Phase 1; the stage gates below no longer stop the work, and their checks run together after P1-43 (see `DECISIONS.md` P7).** Originally, **each stage ended with a gate:** the owner deploys `v2` to the development server and tests it, and the next stage starts only after Arafa or Moez signs the stage off (decisions P7 and P10). Each task lists:

| Field | Meaning |
|---|---|
| **Closes** | The findings it closes. Their full write-ups are in `docs/review/`: `SEC` 01, `BE` 02, `DB`/`PERF` 03, `FE`/`PERF-FE`/`A11Y` 04, `MOB` 05, `API` 06, `TEST`/`OPS`/`DEP`/`HYG` 07, `WO` 08, `INT` 09, `CLS` 10, `FRM` 11, `PROD` 15 |
| **Do** | The steps. Detailed designs are in `docs/review/12-fix-plan-addendum.md`, cited as "plan 1.x" |
| **Test** | The tests to add first |
| **Done when** | The acceptance check |
| **Effort** | S = under half a day · M = half a day to 2 days · L = more than 2 days |

Tick a task here when it's done, and log it in `PHASE-1-LOG.md`.

Tasks marked **[Owner]** need something only the owner can do (an account, a server, a file from production). Do the code part and leave the owner part in the log.

**Not in Phase 1** (don't do them here): the Laravel 12 upgrade, API standards (one envelope, ISO timestamps, shared enums, versioning), the import pipeline rework, mobile dev/prod build flavors and the `AuthBloc` split, plan 2.A–2.D, anything on the V7 track (asset domain, production lines, running-hours PPM, spare parts, warehouse). Those are Phase 2–3 or `v7-industrial`. Switching debug mode off (PROD-04) and creating V2's first accounts belong to the **release checklist** (`docs/review/12-fix-plan-addendum.md` section 7).

---

## Stage 0: Foundations (do first)

### [x] P1-00 Cloud environment, test guard and real test baseline
- **Closes:** part of TEST-01. Phase 1 is developed and tested in **Codex cloud**. The owner updates the development server at each stage gate (decision P7).
- **Do:**
  - Check the environment from `docs/v2/CODEX-SETUP.md`: PHP 8.2 with `imagick`, MySQL 8.0 running, Composer and Node installed, `composer install` done. Record the versions in the log.
  - If the Horizon files are missing, use Horizon's own stubs **locally only** (P1-01 commits the real ones).
  - **Test-database guard:** in `tests/TestCase.php`, abort the run unless the connected database name ends with `_test`. The tests wipe their database (`RefreshDatabase`), so this stops a wrong `DB_DATABASE` from ever emptying a real database.
  - Create `docs/v2/DEV-SERVER-TEST.md` with an "Every deploy" section (filled in at the Stage 0 gate) and one section per stage, "Stage 0" to "Stage 7", each with "Deploy notes" and "Checks". From now on, every task adds the manual checks for what it changed to its stage's section (see `AGENTS.md`, working loop step 6).
  - Run the full backend suite on MySQL.
- **Test:** a run with `DB_DATABASE=tameer` stops with the guard's message before any migration runs.
- **Done when:** the "Status" section of `docs/v2/test-baseline.md` holds the real result (date, PHP and MySQL versions, counts, list), the guard is committed, `DEV-SERVER-TEST.md` exists, and the log has an entry.
- **Effort:** S.

### [x] P1-01 A fresh checkout boots and tests
- **Closes:** BE-01, OPS-03, DEP-04, TEST-01 (the `ExampleTest` part).
- **Do:**
  - Commit `app/Providers/HorizonServiceProvider.php` and `config/horizon.php`, and remove both from `Website/Backend/.gitignore`. **[Owner]** may provide the copies taken from the live server on 29 Nov (hashes in `docs/review/14-production-checks.md`, B4). Otherwise publish Horizon's stubs.
  - Either way, the `viewHorizon` gate allows **only super admins** (`$user->isSuperAdmin()`).
  - Run `composer update nette/utils nette/schema`; the locked tags were removed upstream.
  - Make `Feature\ExampleTest` independent of a built Vite manifest (`$this->withoutVite()`).
- **Test:** a fresh clone, `composer install`, then `php artisan about` boots; `ExampleTest` passes.
- **Done when:** the steps in `CODEX-SETUP.md` work on a clean machine without copying files by hand.
- **Effort:** S.

### [x] P1-02 CI on every pull request, and a frontend that builds on Linux
- **Closes:** OPS-01, OPS-12, OPS-13, FE-02, part of HYG-02.
- **Do:**
  - Add `.github/workflows/ci.yml`. It runs on pull requests to `v2` and `main`.
  - **Backend job:** PHP 8.2 with the same extensions as the Codex cloud setup script (`docs/v2/CODEX-SETUP.md`), including `imagick`, and a MySQL 8.0 service; `composer validate`; `composer install`; `phpunit` with a JUnit report; a small script (`scripts/ci/compare-baseline.php` or shell) that **fails only on tests not in `docs/v2/test-baseline.md`**; `composer audit --locked` and `pint --test` report only, until P1-15 and P1-42.
  - **Frontend job:** Node 22: `npm ci`, `npx tsc -b`, `npm run build` (both must pass), `npm run lint` report only.
  - **Mobile job:** `flutter analyze` and `flutter test`, report only until P1-36.
  - **FE-02:** fix the import-path casing (`@/core/theme` → `@/core/Theme`, `layout/sidebar` → the real folder) and delete the six `* (2).ts(x)` duplicate files, so `tsc -b` and `build` pass on Linux.
  - **Leave `Website/Backend/bitbucket-pipelines.yml` untouched.** It belongs to the vendor's V1 deploy. V2's deploy pipeline is P1-37.
- **Done when:** a pull request shows the three jobs. A deliberately added failing test turns the backend job red, and a baseline failure doesn't.
- **Effort:** M.

### [x] P1-03 Roles: a non-destructive seeder and permission migrations
- **Closes:** DB-10; plan 1.A step 0 (c), (d), (e).
- **Do:**
  - Change `RolePermissionSeeder`: on an existing database it only **adds** missing permissions to each role (`givePermissionTo` of the difference). A full `syncPermissions` happens only on an empty database or with an explicit `--reset` option.
  - Add a small helper for migrations, e.g. `App\Support\RolePermissions::grant($role, [...])` / `revoke(...)`, that is idempotent and touches only the named permissions. Every later permission change uses it in a migration.
  - Keep the role lists in `PermissionEnum::for*Role()` as they are: they mirror production (R0).
- **Test:**
  - Running the seeder twice on a database where a role was customised keeps the customisation.
  - A matrix test asserts the seeded role ↔ permission sets equal `PermissionEnum::for*Role()`.
- **Done when:** both tests pass and the helper is used by at least one migration (P1-18).
- **Stage 0 status:** the seeder and helper are covered on MySQL. The first migration that uses the helper remains part of P1-18.
- **Effort:** S–M.

### [x] Stage 0 gate: dev-server test
- **Agent, after the stage's last task:**
  - in `docs/v2/DEV-SERVER-TEST.md`, complete the "Stage 0" section: the **deploy notes** (what's new since the last deploy) and the **checks** the stage's tasks added
  - write "Stage 0 ready for the dev-server test" in `PHASE-1-LOG.md`, then **stop**; don't start Stage 1 until Arafa or Moez signs this stage off
- **Owner:** run "Every deploy" in `DEV-SERVER-TEST.md` (backup first), then the stage's deploy notes, the stage's checks and the smoke test. Record problems in `PHASE-1-LOG.md` under "Dev-server test results".
- **Fixes:** each problem gets a test and its own commit `Stage 0 fix: <what>`, and the owner re-checks it on the development server.
- **Passed when:** Arafa or Moez signs Stage 0 as "passed" under "Stage sign-off" in `PHASE-1-LOG.md` (decision P10).
- **This stage's focus:**
  - **This is the first V2 deploy on the development server.** Write the "Every deploy" section of `DEV-SERVER-TEST.md` here, so every later stage reuses it:
    - a backup of the development database and uploads, and how to restore it; **keep this first backup** for the final rehearsal in P1-43
    - the release order: code, `composer install --no-dev`, `php artisan migrate --force`, the cache commands, then restarting the workers and Reverb
    - the web build with `VITE_BASE_URL` set to the development API
    - the mobile internal build (debug, or `--dart-define=TAMEER_INTERNAL_ANDROID=true`), which already points to the development server
    - a rollback plan
    - a smoke test per role (super admin, admin, site manager, supervisor, technician, client user): log in, open the dashboard, create and finish a corrective, complete a PPM, receive the notification
  - The app boots with the committed Horizon files (P1-01).
  - The role migrations (P1-03) add permissions without undoing a role changed on the Roles screen: change one role on the dev server before the deploy and check it's unchanged after.

---

## Stage 1: Security

### [x] P1-04 Remove the unauthenticated debug routes
- **Closes:** BE-02, SEC-16, OPS-04, API-21.
- **Do:** delete the test routes (`test-notification-mail`, the broadcast test) from `routes/api/v1/api.php`, and any controller code used only by them.
- **Test:** both URLs return 404.
- **Effort:** S.

### [x] P1-05 Self-registration can't choose a role
- **Closes:** SEC-06, BE-07, API-20, INT-24.
- **Do:**
  - Remove `role` from `RegisterRequest`. The server assigns **client_user**. The owner confirmed that mobile signup should be client-only after the role picker was found to offer Technician as well.
  - Notify the users who can activate accounts for every pending registration.
- **Test:** a registration that sends `role=super_admin` creates a client_user. A role-less account can't be created.
- **Effort:** S.

### [x] P1-06 Guard dev-only commands and seeders
- **Closes:** SEC-09, DB-02, BE-22, and the V2 side of PROD-03 (V1's password was already changed by the owner).
- **Do:**
  - `seed:super-admin` and the demo/debug seeders refuse to run when `app()->isProduction()`.
  - The super-admin command generates a random password, prints it once, and forces a change at first login (or document how to change it).
  - No fixed passwords anywhere in `database/` or `app/Console`.
- **Test:** the command exits with an error in the production environment. The created password isn't a constant.
- **Effort:** S.

### [x] P1-07 One validation rule for "exists, active, and mine"
- **Closes:** INT-17 (the foundation for P1-10 and P1-33).
- **Do:** add a small rule factory (plan 1.E step 1), e.g. `ActiveExists::site()`, `::asset($siteId)`, `::technician($siteId)`, `::department($companyId)`. It applies `whereNull('deleted_at')`, the active/status column, and the tenant column. Use it on the write paths touched in Stage 1; the rest follow in P1-33.
- **Test:** a soft-deleted, inactive, or other-company id is rejected with 422 for each factory method.
- **Owner-approved staging:** departments are shared today. P1-07 checks department activity and soft deletion. P1-30 adds `departments.company_id`, company-scoped validation and its regression test.
- **Effort:** M.

### [x] P1-08 Site scoping fails closed
- **Closes:** INT-01.
- **Do:**
  - In `App\Traits\HandlesSiteScoping`, an empty allowed-site list and no current site return **nothing** (`whereRaw('0 = 1')`), never everything.
  - In `SiteService::create`, attach the company's admins to the new site so they keep access.
  - Scope `ppm-plans/stats` like the index.
- **Test:** an admin with no site membership gets empty lists on the 12 list endpoints named in INT-01. A new site is visible to its company's admins.
- **Effort:** S–M.

### [x] P1-09 User management respects roles and companies
- **Closes:** SEC-01, WO-07.
- **Do:**
  - Add a `UserPolicy` (or `authorize()` in the user FormRequests). An actor can only manage users of their own company and sites, and can't assign a role above their own. Only `super_admin` creates or edits `admin`/`super_admin` or changes another user's email or password.
  - `assignDepartments` gets permission middleware (`users.edit`) and the same policy, and accepts only departments of the target's company.
  - **Owner-approved staging (13 Dec 2026)** keeps active department validation now. P1-30 adds the target company filter and its regression test when departments gain company ownership.
  - Production roles give user permissions to the super admin only (R6). Keep the checks anyway: they protect any role that's given `users.*` later.
- **Test:**
  - An admin who has `users.edit` can't promote themselves to super admin or edit another company's user.
  - A supervisor can't call `assign-departments` on themselves.
- **Effort:** M.

### [x] P1-10 Tenant scoping on every object endpoint
- **Closes:** SEC-02, SEC-08, WO-09, part of TEST-03.
- **Depends on:** P1-07, P1-08.
- **Do:**
  - Apply `AuthorizesSiteAccess` / `HandlesSiteScoping` (already correct in about 13 controllers) to every controller SEC-02 lists: incidents, checklists, maintenance tasks, work-permit tasks, asset media, users, the companies export, and the rest of that list.
  - On create and import, derive `site_id`/`company_id` from the user, or authorize the requested site (`Gate::authorize('access-site', …)`). Resolve `site_id` **before** validation (`prepareForValidation`), so location and asset checks compare against the right site (WO-09).
  - The owner approved limiting existing checklists with no site and their maintenance tasks to super admins until P1-33 defines global checklist behavior.
- **Test:** for each listed controller, a user of company B gets 404 (or 403) on show, update and delete of a company A record, and can't create one in company A's site.
- **Effort:** L.

### [x] P1-11 Permission checks on unprotected controllers
- **Closes:** SEC-03.
- **Do:**
  - Add permission middleware to every controller SEC-03 lists (asset categories, checklists, task groups, maintenance tasks, the department assignment, and others).
  - **Before choosing a permission, list every screen and app flow that calls the endpoint, and the roles that use it in production** (`13-roles-and-permissions.md`). Pick a permission all of those roles already have, or add a narrow read-only "options" endpoint.
  - **Never block a flow production roles use today.** Check especially the mobile client request form (it loads buildings and floors, and client users have no `sites.*`) and the technician flows. Global reference data (asset categories) becomes writable by the super admin only.
- **Test:** for each endpoint, one allowed role succeeds and one disallowed role gets 403. The client's request-form calls still succeed for client_user.
- **Effort:** M.

### [x] P1-12 Two-factor authentication enforced by the server
- **Closes:** SEC-05, FE-01, MOB-05, API-06; the OTP part of SEC-14.
- **Do:**
  - At login, when 2FA is required, issue a token with only a `2fa:pending` ability. `/2fa/verify` swaps it for a full token. Middleware on the protected route group rejects pending tokens.
  - Throttle OTP attempts per user (for example 5 per 15 minutes) and expire codes.
  - The web and mobile apps handle `two_factor_required` (mobile: add the OTP step).
- **Test:**
  - The pending token gets 403 on a protected endpoint.
  - It works after verification.
  - The 6th wrong code is throttled.
- **Effort:** M.

### [x] P1-13 Uploads can't carry code
- **Closes:** SEC-04 (the V2 code side of PROD-02).
- **Do:**
  - **Must:** an allow-list of extensions and MIME types per upload kind (images: jpg, jpeg, png, webp, heic; documents: pdf; imports: xlsx, xls), checked by content, not by name. Store under a server-generated name with an extension chosen from the detected type. Set size limits per kind.
  - **Should:** new files go to a private disk, served through an authorized route or temporary signed URLs. Existing stored URLs keep working; moving old files happens at release (plan 7.4).
    - *Done 15 Dec 2026 (owner's go-ahead):* asset, incident and work-order attachments go to the `private` disk and are served only through signed links that expire after 30 minutes (`MEDIA_SIGNED_URL_MINUTES`). Links appear only in responses for records the user may already read. Files from before this change keep their public URL until `php artisan media:move-to-private` runs at release. Asset QR images stay public: they're server-made and hold only the asset id.
  - The nginx side is P1-38.
- **Test:**
  - Uploading `x.php`, or a PHP file renamed `x.jpg`, is refused (422).
  - An allowed image is stored with a generated name.
- **Effort:** M.

### [x] P1-14 Tokens expire and are revoked
- **Closes:** SEC-07, MOB-02, FE-13.
- **Do:**
  - Set `sanctum.expiration`. Revoke all of a user's tokens on suspend, deactivate, password change and password reset.
  - Owner's choice (2026-12-15): a sign-in lasts 7 days, or 30 days with "Remember me" on the web and mobile login.
  - Mobile: store the token in `flutter_secure_storage` and set `android:allowBackup="false"`.
  - Web: stop exposing the query cache on `window`.
- **Test:** after a password change, the old token gets 401. After suspension, every token gets 401.
- **Effort:** M.

### [x] P1-15 Patch vulnerable dependencies
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in the end merge (#65, Track B's P1-15); the blocking `composer audit` step passes. The one High npm advisory that came later, `es-toolkit` through `recharts` (GHSA-mc5p-3gj7-h877, fixed in 1.53.1), is fixed by a lockfile update to `es-toolkit` 1.54.0, inside `recharts`' own range (`^1.39.3`); no package.json change. `npm audit --omit=dev` now shows no High or Critical (left: `i18next` moderate and `i18next-http-backend` low, both need a major version).
- **Closes:** SEC-10, DEP-02, DEP-03 (the in-place patch half of G4).
- **Do:**
  - Run `composer update phpoffice/phpspreadsheet laravel/framework league/commonmark symfony/* phpseclib/phpseclib guzzlehttp/* --with-all-dependencies` within the current constraints.
  - Frontend: `npm audit fix` for the runtime packages; move or remove unused devtools packages from `dependencies`.
  - Make `composer audit` a failing CI step once it's clean of High and Critical.
- **Test:** the full suite shows no new failure. Audits show no Critical or High advisories, or each remaining one is listed with a reason.
- **Effort:** S.

### [x] P1-16 Mobile: TLS checking on, no secrets in logs
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in the end merge (#65, Track B's P1-16). No `HttpOverrides` left that turns off certificate checks; release builds log no bodies, tokens or payloads. [Owner] mobile release: internal app builds have shipped since (1.1.9 build 17).
- **Closes:** MOB-01, MOB-10.
- **Do:** delete `MyHttpOverrides` and `HttpOverrides.global` in `lib/main.dart`. Stop logging response bodies, tokens and FCM payloads in release builds.
- **Test:** the app connects to the API with a valid certificate. Release logs show no bodies.
- **[Owner]:** ship a mobile release.
- **Effort:** S.

### [x] P1-17 Remaining security items
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #19 and #20, the sign-up screens removed in #71. Every Do item is in the code with its tests (`AuthThrottlingTest`, `TwoFactorAuthenticationTest`, `CompanyQuotaProtectionTest`, `SpreadsheetFormulaInjectionTest`, `SecretEmailTest`, `PublicErrorMessageTest`, `AllowedOriginsTest`, `PageSizeCapTest`). Left by the owner's choice: the no-op licence middleware (SEC-12) until licensing is decided. [Owner] SEC-20 (Firebase console) is not recorded here.
- **Closes:** SEC-12, SEC-13, SEC-14, SEC-15, SEC-17, SEC-18, SEC-19 (SEC-11 is in P1-37).
- **Status (15 Dec 2026):** backend part done in the P1-17 PR. Follow-up PR (15 Dec 2026, owner decisions): self-registration and the public site list removed on the server (SEC-15), "email already taken" kept, API docs moved out of `public` and served only when `API_DOCS_ENABLED` is on (SEC-19). Still open: the no-op licence middleware (SEC-12, owner left it until licensing is decided), the Flutter password `print` (SEC-17, Track B). The mobile sign-up screens were removed on 17 Dec after the `phase1-moez` merge; the web had none (see the log).
- **Do:**
  - Per-account login and reset throttling.
  - **Owner decision (15 Dec 2026):** 2FA for company admins doesn't depend on a current site. Today `TwoFactorAuthentication::isRequiredFor` skips 2FA when `current_site_id` is null, so a company admin of a company that requires 2FA can sign in without a code. Decide the rule from the admin's company (or any of their sites' companies) and add a regression test.
  - No unauthenticated tenant or user enumeration.
  - Companies can't edit their own quota or licence.
  - Formula injection: prefix `= + - @` export cells with `'`.
  - No plaintext passwords or OTPs in emails or queue payloads.
  - No raw exception messages to clients.
  - CORS and websocket origins limited to V2's own origins.
  - A page-size cap (with P1-39).
- **[Owner]:** SEC-20, the Firebase console (key restrictions, App Check, rules).
- **Effort:** S each.

### [x] P1-18 Who executes work orders (D6)
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #22; the Roles screen groups in the end merge (#65); on-behalf for PPMs follows the department rule since P1-32 (#53). `WorkOrderExecutionTest`.
- **Status (15 Dec 2026):** backend half done in the P1-18 PR (permissions, policy, on-behalf logging, client close rule, migration). Owner decision 15 Dec 2026: acting on behalf needs no reason. Still open: the Roles screen groups (Track B) and PPM department scoping for on-behalf (P1-32).
- **Closes:** CLS-01, FRM-01; plan 1.A step 1.
- **Depends on:** P1-03.
- **Do:**
  - Add `work_orders.execute` and `work_orders.act_on_behalf`. Use them, with `work_orders.assign`, in **both** the corrective and PPM controllers (`CorrectiveWorkOrderController`, `OpenPpmController`, `WorkOrderController`), replacing `corrective_requests.change_status`/`set_on_progress` and `work_orders.edit` for these actions.
  - Add `WorkOrderPolicy::execute`: the assignee, or a user with `act_on_behalf` who can see the work order (site + department, D4).
  - Acting on behalf requires a `reason`, written to the status history and system log.
  - Clients close or reopen only requests they reported (D6c).
  - Ship it as a migration using the P1-03 helper:
    - `execute` → technician, supervisor, site manager, admin
    - `act_on_behalf` → supervisor, site manager, admin
    - `assign` → supervisor and site manager (they already have it in production)
  - Update the Roles screen groups and `PermissionEnum`.
- **Test:**
  - A technician completes their own PPM and corrective.
  - A technician gets 403 on someone else's.
  - A supervisor's on-behalf action without a reason gets 422; with a reason it succeeds and is logged.
  - A client can't close another person's request.
- **Effort:** M–L.

### [x] P1-19 Client users can submit requests on mobile
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #24; the web and mobile request forms load `GET /departments/options` and need a department for clients (#65, checked again in #82).
- **Status (15 Dec 2026):** backend half done in the P1-19 PR (`GET /departments/options`; owner decision 15 Dec: a client must choose a department, no Maintenance default). Still open: the web and mobile request forms (Track B, contract C2).
- **Closes:** WO-03, FRM-02; plan 1.A step 2.
- **Do:**
  - Add `GET /departments/options`: id, name and categories of active departments of the user's company, offered at the user's site (D1a, once P1-31/P1-32 exist; until then, all active departments). Allow it for every role that can create a request.
  - The web and mobile request forms use it.
  - Until P1-32 ships, the backend fills the company's Maintenance department (D5) when a client form sends none.
- **Test:** a client_user loads options and submits a request without a department; it lands in Maintenance.
- **Effort:** S.

### [x] Stage 1 gate: dev-server test
- **Agent, after the stage's last task:**
  - in `docs/v2/DEV-SERVER-TEST.md`, complete the "Stage 1" section: the **deploy notes** (what's new since the last deploy) and the **checks** the stage's tasks added
  - write "Stage 1 ready for the dev-server test" in `PHASE-1-LOG.md`, then **stop**; don't start Stage 2 until Arafa or Moez signs this stage off
- **Owner:** run "Every deploy" in `DEV-SERVER-TEST.md` (backup first), then the stage's deploy notes, the stage's checks and the smoke test. Record problems in `PHASE-1-LOG.md` under "Dev-server test results".
- **Fixes:** each problem gets a test and its own commit `Stage 1 fix: <what>`, and the owner re-checks it on the development server.
- **Passed when:** Arafa or Moez signs Stage 1 as "passed" under "Stage sign-off" in `PHASE-1-LOG.md` (decision P10).
- **This stage's focus:**
  - Each role sees only its own company's, site's and department's records. Try opening another company's record by changing the ID in the URL; it must fail.
  - Uploading a `.php` file (or one renamed to `.jpg`) is rejected.
  - Two-factor authentication can't be skipped, and tokens expire and are revoked on logout.
  - Technicians can act only on work assigned to them. A supervisor can act on their behalf without a reason, and the history shows "by X on behalf of Y" (D6, owner decision 15 Dec).
  - A client user can submit a request from the mobile app (P1-19).

---

## Stage 2: Broken features and client–server contracts

### [x] P1-20 Mobile request and sign-in fixes
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in the end merge (#65), and the last point, the incident type from the app (API-04), in PR #107 (`MobileIncidentClassificationTest`). Incidents saved before the fix keep their type.
- **Closes:** API-01, MOB-03, API-02, MOB-04, API-03, API-04, API-05, MOB-19, MOB-11.
- **Do:**
  - Corrective assignment uses the corrective endpoint.
  - A 422 shows the server's `errors`; only 401 logs out.
  - Delete-account sends DELETE.
  - The incident classification is sent as the backend expects.
  - The backend and app agree on inactive and no-site login outcomes.
  - The chosen language is saved and sent as `Accept-Language`.
- **Test:** one Flutter test per fix where the SDK is available, plus backend tests for any API change.
- **Effort:** S each.

### [x] P1-21 Mobile offline queue, logout and push
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** backend in #25; the offline queue, sign-out, device token and push work in the app in the end merge (#65). [Owner] mobile release: internal builds have shipped since.
- **Closes:** MOB-06, MOB-07, MOB-08, MOB-09, API-18.
- **Do:**
  - A 401 doesn't wipe the offline queue. Syncs merge instead of overwrite. Permanently failing items are shown to the user.
  - Logout works offline, clears state and unregisters the FCM token.
  - Token refresh is handled. Notifications have titles, no duplicates, and taps that open the right screen.
- **Effort:** M.
- **Status (15 Dec 2026):** backend half done in the P1-21 PR (API-18: logout removes this device's push token, revoked sessions remove push tokens, removed tokens can register again, `device-tokens:prune` daily). Still open: all mobile parts (Track B).

### [x] P1-22 Web app fixes
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in the end merge (#65); mark-as-read uses `PATCH /notifications/{id}/read` since #68.
- **Closes:** FE-03, FE-04, API-08, FE-05, FE-06, FE-07, FE-09, API-12, FE-11.
- **Do:**
  - Logout calls `queryClient.clear()` and disconnects Echo.
  - Echo is created lazily with the current token, reconnects on login, and leaves channels on logout.
  - Use the real permission names, generated from `PermissionEnum`.
  - Add route error boundaries and table error states.
  - The axios interceptor handles a missing `response`, sets timeouts, and maps 422 `errors` to form fields.
  - Fix the optimistic "mark as read".
- **Effort:** M.

### [x] P1-23 Web, mobile and backend agree on every field
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** backend in #26, web and mobile in the end merge (#65), checked field by field in #82.
- **Closes:** FRM-03, FRM-04, FRM-05, FRM-07, FRM-08, FRM-09, FRM-10, FRM-11, FRM-12, FRM-13, FRM-20, FRM-21, FRM-24, FRM-25 (plan 1.B).
- **Do:** follow plan 1.B steps 1–13. In particular:
  - `notes` (not `note`) on Complete; `remarks` (not `on_hold_comments`) on PPM hold.
  - Photo sync on edit (no duplicates).
  - One password policy.
  - **Excel only on imports (X1):** `BaseImportDialog` default and 6 forms → `".xlsx,.xls"`.
- **Test:** for each renamed field, a test asserts the value is **saved**, not only that the response is 200.
- **Effort:** M.
- **Status (15 Dec 2026):** backend half done in the P1-23 PR (FRM-05 photo sync with `removed_media_ids`, FRM-07 one password rule, FRM-08 asset notes, FRM-10 picked site on create, FRM-11, FRM-12, FRM-13; saved-value tests for FRM-03/04). FRM-20 and FRM-25 were already done. Still open: the web and mobile changes (Track B), including FRM-09, FRM-21 and FRM-24.

### [x] P1-24 Arabic validation messages and language choice
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in the end merge (#65): `lang/ar/validation.php`, `Accept-Language` read with the preferred-language helper, `fallback_locale` is `en`. The last baseline row it held is gone (`test-baseline.md` is empty).
- **Closes:** BE-06, API-07.
- **Do:**
  - Add `lang/ar/validation.php`.
  - Parse `Accept-Language` with `$request->getPreferredLanguage(['en', 'ar'])`.
  - Set `fallback_locale` to `en` (ask the owner if Arabic must stay the default).
- **Test:** an Arabic request gets Arabic messages, `en-US` gets English, and the English-text baseline failures pass.
- **Effort:** S.

### [x] Stage 2 gate: dev-server test
- **Agent, after the stage's last task:**
  - in `docs/v2/DEV-SERVER-TEST.md`, complete the "Stage 2" section: the **deploy notes** (what's new since the last deploy) and the **checks** the stage's tasks added
  - write "Stage 2 ready for the dev-server test" in `PHASE-1-LOG.md`, then **stop**; don't start Stage 3 until Arafa or Moez signs this stage off
- **Owner:** run "Every deploy" in `DEV-SERVER-TEST.md` (backup first), then the stage's deploy notes, the stage's checks and the smoke test. Record problems in `PHASE-1-LOG.md` under "Dev-server test results".
- **Fixes:** each problem gets a test and its own commit `Stage 2 fix: <what>`, and the owner re-checks it on the development server.
- **Passed when:** Arafa or Moez signs Stage 2 as "passed" under "Stage sign-off" in `PHASE-1-LOG.md` (decision P10).
- **This stage's focus:**
  - The mobile and web fixes from this stage, on both apps: sign-in, requests, the offline queue, logout, push notifications.
  - Validation errors appear in Arabic and English, and a validation error no longer logs the user out.
  - Saved values match what was entered: notes, dates and other fields round-trip between web, mobile and the server.

---

## Stage 3: Data integrity

### [x] P1-25 Work-order states and transactions
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #27 (`app/Support/WorkOrderTransitions.php`).
- **Closes:** BE-03, PERF-10, BE-04, DB-06, BE-21.
- **Do:**
  - Add an allowed-transitions table for work-order statuses. Every transition runs in `DB::transaction` with `lockForUpdate()`. Hold and resume are idempotent for the SLA timer.
  - Wrap multi-step writes (user create, register, asset + media + QR, company create, PPM task linking) in transactions. File moves happen after commit.
- **Test:** illegal transitions are refused. A double hold doesn't reset the SLA. A failure halfway leaves no partial rows.
- **Effort:** M.
- **Status (15 Dec 2026):** done in the P1-25 PR. One table of allowed status changes (`app/Support/WorkOrderTransitions.php`), every change on a locked row in one transaction, hold and resume safe to repeat, transactions around user create, asset + photos + QR, company create/update, PPM generator order + tasks and work-order create, photo uploads removed only after commit. Register no longer exists (removed in the P1-17 follow-up).

### [x] P1-26 Safe numbering, and a PPM generator that never loses work
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #28 (`app/Support/NumberSequence.php`).
- **Closes:** BE-05, PERF-04.
- **Do:**
  - Allocate numbers from a per-year counter row under `lockForUpdate()`, or retry on a unique violation.
  - In `GeneratePpmWorkOrders`: tell a real duplicate (same plan, asset and cycle) from a number collision; log every skip; never advance `next_due` when creation failed; create through the service layer (status history, system log, a real `created_by`).
- **Test:** a forced number collision still creates the work order. A failed creation leaves `next_due` unchanged.
- **Effort:** M.
- **Status (15 Dec 2026):** done in the P1-26 PR. Work order, incident, permit-checklist, PPM plan and asset numbers come from counter rows in `number_sequences` held under `lockForUpdate()` (`app/Support/NumberSequence.php`), starting from the highest number already used; after a clash the counter catches up and the save is retried. The generator skips only a real duplicate of the same plan, asset and cycle, logs every skip, keeps `next_due` when any order failed, and creates through `WorkOrderService::createPpm` (status history and system log). Generated orders are created by a hidden System account (decision L2). PPM plans now record `created_by` and `updated_by`.

### [x] P1-27 Deletes keep history
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #30; the super admin's archived sites page in the end merge (#65).
- **Closes:** DB-04, BE-20, DB-01.
- **Do:**
  - Soft-deleting a site stops PPM generation for it and propagates where the plan says.
  - History-bearing foreign keys change from `cascade` to `restrict` in new migrations.
- **Test:** a deleted site's plans generate nothing. A hard delete of a site with work orders is refused.
- **Effort:** M.
- **Status (15 Dec 2026):** done in the P1-27 PR, following the owner's decisions D1–D5 (DECISIONS, "Deleting sites and companies"). Deleting a site archives it (`archived_at`, hidden from everyone by the `HideArchivedSites` scope): active PPM plans pause, open work orders freeze with the SLA on hold, users whose current site it was move to another of their sites. Only the super admin sees the archive (`/sites/archived`), restores (plans and orders the archive stopped carry on, frozen time added to the SLA) or deletes it for good (assets, buildings, floors, zones, units, plans and memberships go; work orders, incidents and permits stay). The generator serves only sites that are Active or Under maintenance. Ten history foreign keys now `restrict` instead of `cascade`. A company with live sites can't be deleted. Category delete runs in one transaction.

### [x] P1-28 Remaining data-integrity items
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #34.
- **Closes:** DB-05, DB-07, DB-08, DB-09, DB-11.
- **Do:** each finding's fix. `DB-11`: `migrate:fresh` and rollbacks work from an empty database; add a schema dump if useful.
- **Effort:** S–M each.
- **Status (15 Dec 2026):** done in the P1-28 PR. **DB-05** (owner decision D6): a deleted user's email and employee ID and a deleted asset's serial number can be used again; live rows stay unique through unique indexes on generated columns that are empty once a row is deleted. Site codes and asset category codes get a real unique index and new codes skip deleted and archived rows. **DB-07:** a work order's task list is fixed when the order is made; the task's name, description, required flag, order and group are copied onto the order, so renaming or deleting checklist tasks or groups changes nothing on existing orders. **DB-08:** PPM dates are counted from the start date without month overflow (31 Jan, 28 Feb, 31 Mar); renew moves one period without overflow. **DB-09:** `checklist_ids: []` or `asset_ids: []` on a plan update really clears the list. **DB-11:** four broken `down()` methods fixed; a test runs every migration from empty, rolls all of them back and runs them again with the same schema. No schema dump: it would hide the migration path the test checks.

### [x] Stage 3 gate: dev-server test
- **Agent, after the stage's last task:**
  - in `docs/v2/DEV-SERVER-TEST.md`, complete the "Stage 3" section: the **deploy notes** (what's new since the last deploy) and the **checks** the stage's tasks added
  - write "Stage 3 ready for the dev-server test" in `PHASE-1-LOG.md`, then **stop**; don't start Stage 4 until Arafa or Moez signs this stage off
- **Owner:** run "Every deploy" in `DEV-SERVER-TEST.md` (backup first), then the stage's deploy notes, the stage's checks and the smoke test. Record problems in `PHASE-1-LOG.md` under "Dev-server test results".
- **Fixes:** each problem gets a test and its own commit `Stage 3 fix: <what>`, and the owner re-checks it on the development server.
- **Passed when:** Arafa or Moez signs Stage 3 as "passed" under "Stage sign-off" in `PHASE-1-LOG.md` (decision P10).
- **This stage's focus:**
  - Work orders move only through valid states (no completing a cancelled order, no double-completing).
  - Double-clicking or double-submitting doesn't create duplicates or skip numbers.
  - Running `php artisan ppm:generate-work-orders` twice in a row creates no duplicates and loses no PPM; plans with no due date are reported.
  - Deleting a record keeps its history (work orders, readings, movements).

---

## Stage 4: Departments (D1–D5)

### [x] P1-29 Corrective department integrity
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #50; the Default SLA card and "No SLA" on web and mobile in #72.
- **Closes:** WO-02, WO-04, FRM-26, WO-05, INT-10, INT-08 (plan 1.C steps 1–4 and 7).
- **Do:**
  - A corrective always has a department. Backfill NULL with Maintenance (D5).
  - On update:
    - recompute SLA targets when the department or priority changes
    - clear a category that doesn't belong to the new department
    - re-check the assignee when the department changes
    - accept only departments the actor belongs to and the site offers
  - `priority` gets `Rule::in` on create. Fix `===` vs `==` in `requiredIf`.
  - Only users with `corrective_requests.change_priority` may change priority.
  - A missing SLA falls back or is reported as "No SLA", never as "on time".
  - Admin, supervisor and technician users need at least one active department.
- **Effort:** M.
- **Status (15 Dec 2026):** done in the P1-29 PR. Requests with no department get Maintenance (new and old); the department can't be cleared and a department-scoped user moves a request only into their own department; a change of site, department or priority works the SLA out again from when the request was raised; a non-Maintenance request loses its category; priority is checked on create and needs `corrective_requests.change_priority` to change; owner decision D5a adds a company default SLA (`company_default_slas`, `GET/PUT /companies/{id}/default-slas`, starts empty); with no SLA a request has no targets and reports count it as `no_sla_count`; a deleted site SLA can be set again; admins, supervisors and technicians must keep at least one department (old ones without get Maintenance). Not done here: "only departments the site offers" waits for P1-31 (sites don't list departments yet); the assignee check is not needed because a request can only be edited before it is assigned. Track B: the default SLA screen and showing "No SLA". Web and mobile follow-up (17 Dec): the Default SLA settings card and "No SLA" in request details and reports.

### [x] P1-30 Departments belong to a company
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #51; the department form and company picker in #73.
- **Closes:** WO-06; decision D2 (plan 1.C step 8).
- **Depends on:** P1-29.
- **Do:**
  - Add `departments.company_id`. The migration copies today's rows to each company that uses them (in practice "Maintenance") and rewires `work_orders.department_id`, `users.department_id` and `department_user`.
  - Scope every department lookup by company. Only that company's admins and the super admin manage them. Show only active departments.
  - The migration must be idempotent and must also run on a **copy** of V1's database at release (plan 7.4).
- **Test:** company A can't see, use or edit company B's departments. After migration, every existing record keeps a department of its own company.
- **Effort:** M.
- **Status (17 Dec 2026):** done in the P1-30 PR. Owner chose that every company gets a copy of **all** of today's departments (a deleted department goes only to the companies that still use it). Migration `2026_12_17_100100_add_company_to_departments` adds `company_id`, makes the copies and moves work orders, `users.department_id` and `department_user` to the copy of their own company; it only touches departments with no company, so running it again changes nothing. Every department list, option list, check and report filter now keeps to the user's companies (super admin: all); another company's department is 404 or 422. Company admins can view, add, edit and delete their own departments (`2026_12_17_100000_grant_company_admin_department_permissions`). A new company gets its own Maintenance department, and a request with no department goes to its company's Maintenance. Track B (after the phase1-moez merge): the company picker on the web department form for the super admin.

### [x] P1-31 Merge "Work Order Type" into Department
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #52; the department form, site departments, site SLA per department and the department report in #73 and #74.
- **Closes:** WO-01, CLS-03, the departments and categories part of CLS-12 (decisions D1, D1a, D1b; plan 1.C step 9).
- **Depends on:** P1-30.
- **Do:**
  - Follow plan 1.C step 9 (a)–(h):
    - departments get a code, a Soft/Hard class and an active flag
    - add `department_categories`, which replaces `MaintenanceCategoryEnum`
    - add `department_site` availability (all offered by default)
    - work orders get a required `department_id` plus `department_category_id`; `service_type` and `maintenance_category` stay read-only for history
    - the SLA is keyed by site + department + priority. **Keep the P1-29 fallback (owner, 15 Dec):** when the site has no SLA for that department and priority, the company default SLA for the priority applies (`company_default_slas`, `App\Support\SlaLookup`); with neither, the request has no targets and shows "No SLA"
    - reports, analytics and exports group by department
    - both apps drop the hard-coded type and category lists and load from `GET /departments/options`; screen labels become **"Department"** and **"Category"**
    - data migration, plus a mismatch report of old type vs department
  - **API compatibility:** keep accepting `service_type` from mobile versions already installed, mapping it to the company's department of that name or Maintenance, until the new app version is out. Log it in the log entry.
- **Test:**
  - A request picks a department and category.
  - The SLA comes from the department.
  - A department with no SLA at the site falls back to the company default SLA, and with no default shows "No SLA".
  - A department not offered at the site is refused.
  - The old `service_type` payload still creates a request.
  - The migration produces the mismatch report.
- **Effort:** L.
- **Status (17 Dec 2026):** done in the P1-31 PR. Migration `2026_12_17_110000_add_department_categories_and_sites` adds `departments.code` (unique in the company) and `service_class` (Soft/Hard), the tables `department_categories`, `department_site` (which departments a site offers) and `work_order_department_mismatches`, `work_orders.department_category_id`, and `site_service_slas.department_id` (unique per site, department and priority); `service_type` becomes nullable on both. Migration `2026_12_17_110100_move_service_types_to_departments` gives each company a department for every service type it used, sets codes (MNT, CLN, PST, LND, SEC, TRN) and classes (Maintenance Hard, the other five Soft), gives every Maintenance department the 7 old categories and links old requests to them, has every site offer every department of its company (D1a), moves SLAs to the department, and lists corrective requests whose old service type differs from their department in the mismatch table (they are not changed; `php artisan work-orders:department-mismatches` writes a CSV). Requests take `department_id` and `department_category_id`, the department must be offered at the site, and a department with active categories needs one; new requests no longer write `service_type` or `maintenance_category`. The SLA is looked up by site + department + priority, then the company default (P1-29), else No SLA. Old app versions: a `service_type` (and `maintenance_category`) with no `department_id` is mapped to the company's department and category of the same name, else Maintenance, and Maintenance still needs its category as before; SLA create and edit map it the same way. New endpoints: `GET/PUT /sites/{id}/departments`, `GET/POST /departments/{id}/categories`, `PUT/DELETE /departments/{id}/categories/{categoryId}`; `/departments/options` lists only the site's departments with their active categories. Reports add `department_performance` (`service_type_performance` stays for old apps and counts only older requests); the full export adds the category, the department's code and class, and the SLA's department. PPM orders keep `service_type` until P1-32 gives them a department. Track B (after the phase1-moez merge): the web and mobile forms, SLA screen, site department ticks, department code/class fields and category screens.

### [x] P1-32 PPM departments and one visibility rule
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #53; the import help and no-access pages in #75.
- **Closes:** CLS-02, CLS-04, INT-06, FRM-14, WO-08, FRM-16 (decision D3; plan 1.D and section 3).
- **Depends on:** P1-07, P1-18, P1-30.
- **Do:**
  - Follow plan section 3 (B1–B9, W1–W3, M1) **in its rollout order**:
    1. add the column
    2. backfill with Maintenance
    3. make the generator copy department and category
    4. make the field required once nothing is missing
    5. switch on department visibility for PPMs
  - Use one `WorkOrderVisibility` service (site + department, D4) for every list, count, show and action of both work-order types.
  - Add one `AssignableTechnicianRule`: active, technician, site member, in the department.
  - Notifications follow the same rule.
- **Test:** the tests listed in plan section 3 ("Tests").
- **Effort:** L.
- **Status (17 Dec 2026):** done in the P1-32 PR. Migration `2026_12_17_120000_add_department_to_ppm_plans` adds `ppm_plans.department_id` and `department_category_id`, gives every plan with a site its company's Maintenance (D5) and copies the plan's department onto its open PPM work orders (closed ones only where empty). The department is then required on the plan form and the import (new column K, name or code); it must be an active department the plan's site offers, and a company admin or supervisor can only pick one of their own. The generator copies the plan's department and category onto every order it makes (`WorkOrder` and `PpmPlan` also fill them on create as a safety net). Moving a plan to another department moves its open orders and unassigns technicians who aren't in the new department. One rule, `App\Support\WorkOrderVisibility` (site, then department for company admins and supervisors, D4), now covers lists, counts, dashboards, analytics, exports, show and actions for both work-order types and PPM plans. `App\Rules\AssignableTechnicianRule` (active technician at the site, in the order's department) is used for single, bulk and corrective assignment. The generator sends one notice per site and department to the people who can assign there, in place of one notice per order; corrective notices go to the request's department. `php artisan ppm:departments` reports what is missing and `--fix` fills it. Screens are on the after-Moez list.

### [x] Stage 4 gate: dev-server test
- **Agent, after the stage's last task:**
  - in `docs/v2/DEV-SERVER-TEST.md`, complete the "Stage 4" section: the **deploy notes** (what's new since the last deploy) and the **checks** the stage's tasks added
  - write "Stage 4 ready for the dev-server test" in `PHASE-1-LOG.md`, then **stop**; don't start Stage 5 until Arafa or Moez signs this stage off
- **Owner:** run "Every deploy" in `DEV-SERVER-TEST.md` (backup first), then the stage's deploy notes, the stage's checks and the smoke test. Record problems in `PHASE-1-LOG.md` under "Dev-server test results".
- **Fixes:** each problem gets a test and its own commit `Stage 4 fix: <what>`, and the owner re-checks it on the development server.
- **Passed when:** Arafa or Moez signs Stage 4 as "passed" under "Stage sign-off" in `PHASE-1-LOG.md` (decision P10).
- **This stage's focus:**
  - **This stage changes existing data. Back up first.** The deploy notes include the one-time data steps with their commands: departments per company (P1-30), the type-to-department migration and its mismatch report (P1-31), and the PPM department backfill (P1-32).
  - After the data steps, every existing work order and PPM plan is in Maintenance, and the mismatch report has been read and handled.
  - The department list is per company and editable, each site ticks the departments it offers, and clients see every department their site offers.
  - Admins and supervisors see only their departments' work orders and PPMs, and notifications follow the same rule.
  - Changing a request's department recalculates the SLA, clears the assignee and notifies the new department.

---

## Stage 5: Integrity sweep and notifications

### [x] P1-33 Tenant and reference integrity (the rest)
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #54; the checklist sites on the web in #76.
- **Closes:** INT-02, INT-03, INT-25, INT-13, INT-14, INT-15, INT-21 (plan 1.E steps 2–7).
- **Do:**
  - PPM plan assets and checklists belong to the plan's site.
  - No category cycles; levels are checked.
  - Zones and units derive their site from the building.
  - Task endpoints touch only attached tasks and closed work orders can't be edited.
  - Checklist scope fields are consistent.
  - The work-permit update reads the right route parameter.
  - Replace the remaining bare `exists:` rules on write paths with P1-07's factory.
- **Effort:** M.
- **Status (17 Dec 2026):** done in the P1-33 PR. PPM plans take only assets at their site and checklists offered at their site (store, update, import; the generator leaves others out and logs them). Asset categories have no loops, the right level under their parent, one chain on assets and checklists, and can't be deleted while used. Zones and units take their site from their building and move with it. Task endpoints touch only the order's own tasks and are locked in Pending review and Closed. The work-permit update reads `work_permit`. Every bare `exists:` on write paths uses `ActiveExists::live()` (no deleted rows, no archived sites). **Owner decision (17 Dec):** a checklist is offered at one or more sites (`checklist_site`, migration `2026_12_17_130000_create_checklist_site_table`); see DECISIONS D7.

### [x] P1-34 Lifecycle consistency
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #55; the form changes in #77.
- **Closes:** INT-04, INT-05, INT-07, INT-09, INT-11, INT-12, INT-16, CLS-08, INT-18, INT-19, INT-22, INT-23 (plan 1.F).
- **Do:** follow plan 1.F steps 1–11. **L1:** generated PPM work orders leave building and floor empty, with the site as their location.
- **Effort:** M–L.
- **Status (17 Dec 2026):** done in the P1-34 PR. Incidents always have a site. An active PPM plan needs a start date, and a frequency or start-date change recomputes the next due date from the start date. An inactive site is read-only (D8), an asset never moves to another site (D9) and a site stays in its company (D12). Users who leave hand their open orders back to the queue, and a technician or client user has one site (D11). A permit edit keeps hand-picked assets. Every asset on a plan needs a checklist that covers it; the generator skips an uncovered asset and leaves building and floor empty (L1); a PPM order with no tasks can't be completed. Site notifications go to active users only. Deleting a plan removes its unstarted orders and is refused while any is started (D10). Spare parts follow their order's asset. New `php artisan health:lifecycle [--fix]` and migration `2026_12_17_140000_sync_spare_part_assets_with_work_orders`.

### [x] P1-35 Notifications follow who can act
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #56; notification taps in the end merge (#65); the site manager list in #78.
- **Closes:** FRM-06, FRM-15, FRM-17, FRM-18, FRM-19, FRM-22, FRM-23 (plan 1.G).
- **Do:** follow plan 1.G steps 1–7, reusing the P1-32 recipient rule. SLA-breach alerts run as a scheduled job; hide the setting until the job exists.
- **Effort:** M.
- **Status (17 Dec 2026):** done in the P1-35 PR (server side). A site's manager must be a site manager of its company and becomes a member of the site (store, update, assign-manager, import). Site notifications and the daily and weekly summaries go only to people with the site, and company admins and supervisors get their own departments' figures (D13). Work orders now notify on review, technician change, send-back, hold, close and spare-parts requests (procurement gets an email). SLA breach alerts run every 5 minutes (`sla:alert-breaches`) once per breach, so the setting stays. Incident imports send one summary per site, and incident notifications have the kind `incident`. FRM-18 needed nothing: sign-up and its pending-approval alerts were removed in P1-17. Steps 6 and 7 on web and mobile (incident, PPM and user taps) are on the after-Moez list. Migrations `2026_12_17_150000_add_sla_breach_notified_to_work_orders` and `2026_12_17_150100_mark_incident_notifications_kind`.

### [x] Stage 5 gate: dev-server test
- **Agent, after the stage's last task:**
  - in `docs/v2/DEV-SERVER-TEST.md`, complete the "Stage 5" section: the **deploy notes** (what's new since the last deploy) and the **checks** the stage's tasks added
  - write "Stage 5 ready for the dev-server test" in `PHASE-1-LOG.md`, then **stop**; don't start Stage 6 until Arafa or Moez signs this stage off
- **Owner:** run "Every deploy" in `DEV-SERVER-TEST.md` (backup first), then the stage's deploy notes, the stage's checks and the smoke test. Record problems in `PHASE-1-LOG.md` under "Dev-server test results".
- **Fixes:** each problem gets a test and its own commit `Stage 5 fix: <what>`, and the owner re-checks it on the development server.
- **Passed when:** Arafa or Moez signs Stage 5 as "passed" under "Stage sign-off" in `PHASE-1-LOG.md` (decision P10).
- **This stage's focus:**
  - References to another company's or site's records are rejected (buildings, assets, users, departments).
  - Editing a record updates what depends on it.
  - Notifications reach only the people who can open the record and act on it.

---

## Stage 6: Safety net and V2 operations

### [x] P1-36 Tests, factories and test tooling
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #57, the web and mobile tests and the blocking Mobile job in the end merge (#65), coverage in #81. `test-baseline.md` is empty.
- **Closes:** TEST-02, TEST-03, TEST-04, TEST-07, DB-14, TEST-05, TEST-06, MOB-21.
- **Do:**
  - Fill the gaps not already covered by earlier tasks' tests:
    - login, register, 2FA, reset, logout, token revocation
    - cross-tenant access per controller
    - channel authorization
    - corrective lifecycle and SLA, incidents, permits, exports, media
  - Add factories for the models these tests need.
  - Web: Vitest + Testing Library with a first test per fixed web bug.
  - Mobile: replace the counter test with real bloc and widget tests.
  - Make the mobile CI job blocking.
- **Done when:** the baseline file is empty, or each remaining row has a written reason.
- **Effort:** M–L.
- **Status (17 Dec 2026):** server side done in the P1-36 PR. The baseline is down to one row, with its reason: `UserShowRecentActivityTest` needs the language default from P1-24, which is on `phase1-moez`. Creates now answer 201, and paged card details keep their paging. New tests cover sign-in and password reset, other-company access on eight routes, the private channels and an incident's whole life. Twelve factories were added. Web Vitest tests, mobile bloc and widget tests and the blocking mobile CI job are on the after-Moez list.

### [x] P1-37 V2 deploy pipeline and runtime operations
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** Track A in #58, the rest in the end merge (#65); automatic deploys to the development server in #85 to #87 (they run on every merge into `v2`). [Owner] the production server's accounts and secrets are not set up yet.
- **Closes:** OPS-02, OPS-05, OPS-07, SEC-11, OPS-06, BE-13, OPS-10, PERF-12, BE-17, OPS-08, OPS-11, OPS-14, OPS-09, BE-23, PROD-07, PROD-08, PROD-09 (plan 1.I steps 1, 6 and 7).
- **Do:**
  - **Deploy pipeline** in GitHub Actions, after CI: release directories with an atomic symlink switch; a backup before migrations; `php artisan down` around non-trivial migrations; `horizon:terminate` and Reverb restart; a rollback command; pinned SSH host key; no key material in logs.
  - **Scheduler and queues:** `onOneServer()` + `withoutOverlapping()`; Horizon only, with `default` and `exports` supervisors (plan 1.I snippet E); long jobs `->onQueue('exports')`.
  - **Configuration:** move `env()` calls into `config/`; complete `.env.example`.
  - **Observability:** error tracking, `/health`, rotating logs.
  - **Backups:** `deploy/backup/` scripts (nightly encrypted `mysqldump` plus uploads, copied off-server, retention, failure alert, restore test).
- **[Owner]:** the V2 server, accounts and secrets (PROD-08); fill the pipeline's secrets.
- **Effort:** M–L.
- **Status (17 Dec 2026):** Track A part done in the P1-37 PR: Horizon's `default` and `exports` supervisors, long jobs on the `exports` queue with their own `retry_after`, scheduler guards and no repeated summaries, a failed-job alert and clean-up, `/health`, rate limits in `config/api.php`, the error-tracking hook, safer logs, one CORS layer. The deploy workflow, backups, log rotation and the Sentry package are Track B's (on `phase1-moez`); the `.env.example` and deploy items left are on the after-Moez list.

### [x] P1-38 V2 server configuration as code
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in the end merge (#65, Track B f2696bc) and #59: `deploy/nginx`, `deploy/firewall`, `deploy/mysql`, `deploy/README.md`. [Owner] applying it to the V2 production server and its checks are not recorded; the development server's checks are part of the full regression (P1-43).
- **Closes:** PROD-01, PROD-02, PROD-05, PROD-06 (plan 1.I steps 2–5).
- **Do:**
  - Add `deploy/nginx/` with:
    - the API server block, where PHP runs only through `index.php` (snippet A)
    - a default server returning 444
    - TLS with the Cloudflare origin certificate (snippet D)
    - the real-IP config with the full current Cloudflare list (snippet C)
  - Add `deploy/firewall/` (Cloudflare-only ports).
  - Add `deploy/mysql/` (`bind-address=127.0.0.1`, least-privilege app user, no phpMyAdmin).
  - Configure `TrustProxies` for Cloudflare.
  - Add `deploy/README.md` with every verification command from plan 1.I.
- **[Owner]:** apply to the V2 server and run the verifications.
- **Effort:** S–M.
- **Status (17 Dec 2026):** done in Track B on `phase1-moez` (f2696bc); it lands with that branch's merge. Track A has no part. The Stage 6 deploy notes and checks are in `DEV-SERVER-TEST.md`.

### [x] Stage 6 gate: dev-server test
- **Agent, after the stage's last task:**
  - in `docs/v2/DEV-SERVER-TEST.md`, complete the "Stage 6" section: the **deploy notes** (what's new since the last deploy) and the **checks** the stage's tasks added
  - write "Stage 6 ready for the dev-server test" in `PHASE-1-LOG.md`, then **stop**; don't start Stage 7 until Arafa or Moez signs this stage off
- **Owner:** run "Every deploy" in `DEV-SERVER-TEST.md` (backup first), then the stage's deploy notes, the stage's checks and the smoke test. Record problems in `PHASE-1-LOG.md` under "Dev-server test results".
- **Fixes:** each problem gets a test and its own commit `Stage 6 fix: <what>`, and the owner re-checks it on the development server.
- **Passed when:** Arafa or Moez signs Stage 6 as "passed" under "Stage sign-off" in `PHASE-1-LOG.md` (decision P10).
- **This stage's focus:**
  - The V2 deploy steps from P1-37 are used for this deploy for the first time; update "Every deploy" to match.
  - The V2 server configuration from P1-38 is applied to the development server (nginx runs only `index.php`, no phpMyAdmin on the public site, real client IPs, Horizon-only queues with the `exports` queue).
  - Re-run the server checks from `docs/review/14-production-checks.md` (A1, B1–B4, C2) on the development server.
  - A long export finishes without failing.

---

## Stage 7: Enhancements and clean-up

### [x] P1-39 Backend performance
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #60; background exports and pickers that read every page in #79 and #80.
- **Closes:** DB-03, PERF-01, BE-10, SEC-19 (page cap), PERF-02, PERF-03, PERF-06, PERF-07, PERF-08, PERF-09, BE-16, PERF-11, BE-12, PERF-13, PERF-14, BE-15.
- **Do:**
  - Indexes on hot filter columns.
  - Always paginate, with a default and a hard cap of 100.
  - Eager loading, and `Model::preventLazyLoading()` outside production.
  - Batch the PPM generator.
  - Aggregate and cache analytics.
  - Fix the hot queries and search.
  - Queue exports.
  - Push-token caching and timeouts.
  - Remove the dead `Redis::keys()` cache layer.
- **Effort:** M–L.
- **Status (17 Dec 2026):** server side done in the P1-39 PR. Seven indexes on the busy filter columns; every list is paged (100 rows when no page is asked for, `per_page` capped at 100); the dead `Redis::keys()` cache layer is gone; lazy loading throws in tests and logs a warning on the development server; the PPM generator reads each plan's existing orders in one query; analytics are grouped in SQL and cached for 5 minutes; notification, log and search queries use their indexes; the FCM token is cached and calls have time limits; import progress survives a broadcast failure; the five list exports stream to disk and take `?async=1` to run on the exports queue. The web and mobile parts are on the after-merge list in `PHASE-1-LOG.md`.

### [x] P1-40 Web and mobile performance
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in the end merge (#65, Track B #43) and #61.
- **Closes:** PERF-FE-01…06, MOB-20, MOB-14, MOB-13.
- **Do:**
  - Remove the catch-all `vendor-main` chunk; lazy-load the four static pages; fix the building/floor N+1.
  - Images and polling.
  - Mobile: resize photos before upload, fix list pagination, no fetching in `build()`.
- **Effort:** S–M.
- **Status (17 Dec 2026):** the web and mobile work is done on `phase1-moez` (2c07f81, Track B PR #43) and arrives with that merge. The P1-40 PR adds the server side it asked for: both floor lists (`GET /buildings/{id}/floors` and `GET /floors`) send `units_count`, so the site tree stops loading every floor's units (PERF-FE-03). The technician's task list (`GET /work-orders/my-assigned`) and the notification list already page with `?page` and `per_page` since P1-39 (MOB-14); new tests keep it that way. Pushing export progress and work-order status over Reverb (PERF-FE-06, optional) is not built: the web keeps polling, and stops while the tab is hidden.

### [x] P1-41 High accessibility items and PHP 8.3
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in the end merge (#65, Track B #44), #62 and #66 (PHP `^8.3`). [Owner] the dev server's `php -v` shows 8.3 is not recorded here.
- **Closes:** A11Y-01, A11Y-02, the PHP part of DEP-01.
- **Do:**
  - Custom widgets work from the keyboard. Icon buttons get `aria-label`s. No links wrapped around buttons.
  - Run CI on PHP 8.3 as well and fix what breaks. **[Owner]:** the V2 server runs PHP 8.3 (8.2 security support ends 31 Dec 2026).
- **Effort:** M.
- **Status (17 Dec 2026):** the keyboard, button-name and link fixes and the PHP 8.3 CI job are done on `phase1-moez` (b8c0ee9, Track B PR #44) and arrive with that merge. Track A's part was to fix any backend code that 8.3 breaks: nothing does. On PHP 8.3.6 the whole backend suite (499 tests) gives the same result as the baseline, every PHP file under `app`, `config`, `database` and `routes` compiles, and a run with deprecations logged (`LOG_DEPRECATIONS_CHANNEL=single LOG_DEPRECATIONS_WHILE_TESTING=true`) logged none. No code changed.
- **After the end merge (17 Dec 2026, owner):** `composer.json` requires PHP `^8.3` (with `config.platform.php` 8.3.0), CI and the deploy workflow run 8.3 only, and the separate 8.2 job is gone.

### [x] P1-42 Clean-up
- **Checked 24 Dec 2026 (code and tests on `v2` 396df9c):** done in #63 and the end merge (#65); `pint --test` and `npm run lint` block in CI.
- **Closes:** CLS-11, CLS-13, WO-10 (plan 1.H), and the rest of HYG-02.
- **Do:**
  - Enum labels translated by id.
  - Dead maps and enums removed.
  - A technician's "specialty" shows all their departments.
  - Make `pint --test` and `npm run lint` blocking in CI once clean.
- **Effort:** S–M.
- **Status (17 Dec 2026):** the client half is done on `phase1-moez` (5d22262, Track B PR #45): enum labels come by id, the dead web maps and mobile enums are gone, and `npm run lint` blocks in CI. Track A's half: **WO-10:** the supervisor screens (`task-details` available technicians, `members`, the `analytics` team and the dashboard's top performers) send `departments: [{id, name}]` with every department of the technician (the `department_user` rows, then the old `users.department_id` if it is not among them); `specialty` and `title` stay for older apps. The web technician lists already get `departments` from `UserResource`. **HYG-02:** the unused `OpenPpmStatusEnum`, `SiteSlaConfig` model and `SiteSlaConfigSeeder` are removed (the `site_sla_configs` table stays: dropping it is a separate, owner-approved step), and the backend passes `pint --test` (36 files reformatted, none of them Track B's or V7's). Making `pint --test` blocking is a CI change, so it waits for the phase1-moez merge (after-merge list in PHASE-1-LOG).

### [ ] P1-43 Stage 7 gate and final dev-server test of Phase 1
- **Closes:** decision P7. This is Stage 7's gate and the last test before merging into `main`.
- **Do (agent):**
  - Complete the "Stage 7" section of `docs/v2/DEV-SERVER-TEST.md` (performance: large lists load in pages, exports and dashboards stay fast).
  - Add a **"Full Phase 1 regression"** section: every check from Stages 0–7 grouped **by role** (super admin, admin, site manager, supervisor, technician, client user) and by app (web, mobile), plus the smoke test.
  - Add a **"Full upgrade rehearsal"** section: restore the backup taken before the Stage 0 deploy into a **separate** database on the development server, run all of Phase 1's migrations and data steps in one go, and compare record counts per table before and after. This is what V1's data will go through at the V2 release (`docs/review/12-fix-plan-addendum.md` section 7).
  - Never put real hostnames, IP addresses, passwords or keys in the file: use placeholders such as `<dev-api-host>`.
- **Do (owner):** deploy the final `v2`, run the full regression and the upgrade rehearsal, and record problems in `PHASE-1-LOG.md` under "Dev-server test results".
- **Then (agent):** fix each recorded problem as its own small commit `P1-43: <fix>` with a test, and the owner re-checks it.
- **Done when:** every check passes on the development server, or the owner has accepted it in writing in the log, and Arafa or Moez writes "Stage 7 passed" and "Phase 1 passed" under "Stage sign-off" (decision P10).
- **Effort:** S for the agent's documents; the owner's test time and the fixes depend on what's found.
- **Status (17 Dec 2026):** the agent's documents are done: `DEV-SERVER-TEST.md` has the Stage 7 performance checks, the **Full upgrade rehearsal** (restore the Stage 0 backup into `<rehearsal-db-name>`, a separate release copy with mail to the log and no workers, all migrations in one go, the data steps in order, a per-table row-count diff with what may and may not change, the P1-30/31/33 SQL checks, clean-up) and the **Full Phase 1 regression** by role and app. Placeholders only. Waiting on the owner's dev-server run after the `phase1-moez` merge.

---

## Phase 1 exit gate

- [x] All tasks ticked, or moved to a later phase with the owner's written agreement in the log. *(P1-43 is ticked by the signature itself. A client reporting an incident from the app moved to the V7 line, 28 Dec.)*
- [x] No open Critical or High security finding in the system (`01-security.md`, `09`, `11`, `15`). *(What is open in `15` is about the live server and is under "Before go-live" in the log: decision P14.)*
- [x] CI green on MySQL 8 on every pull request; `test-baseline.md` empty or every row justified.
- [x] **Every stage signed off** (Stages 0–7 "passed" in `PHASE-1-LOG.md`), and **P1-43 passed**: the full regression and the full upgrade rehearsal on the development server, including the server checks from `docs/review/14-production-checks.md` (A1, B1–B4, C2). **[Owner]**
- [x] `PROJECT_REVIEW.md` and `docs/review/12-fix-plan-addendum.md` section 6 show the closed findings ticked.
- **Merge ① into `main` is no longer part of this gate:** decision P11 replaced it with the five branches (`docs/v2/BRANCHING.md`).
