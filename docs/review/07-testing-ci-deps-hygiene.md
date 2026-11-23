# Testing, CI/CD, Dependencies & Repo Hygiene

## Summary

The backend has 35 test files with 122 test cases. The tests are reasonably well written, but none of them can run from a clean checkout:

- `config/app.php` registers `App\Providers\HorizonServiceProvider`, and `.gitignore` excludes that file. Every DB test therefore fails during app boot.
- With that fixed, MySQL-only migrations still block the SQLite fallback.
- The pipeline never runs the tests.

There are no frontend tests at all. The only mobile test is Flutter's default counter template, and it cannot pass against this app.

The Bitbucket pipeline deploys every push to `main` straight to production. It runs no tests, lint or audit. It runs `migrate --force` against live data with no backup, maintenance mode or rollback, and does not restart queue/Horizon/Reverb workers. Unauthenticated test endpoints are live in the production route file.

Laravel 10 lost security support on 2025-02-04. The server's PHP 8.2 reaches end of life on 2026-12-31. `composer audit` reports 71 advisories, 2 of them critical. Frontend `npm audit` reports 31 (2 critical, 19 high), including runtime `axios` and `react-router`.

All third-party licences are permissive. The project itself declares "MIT", which was inherited from the Laravel skeleton. The READMEs are framework templates, there is no root README, and the formatting tools are configured but nothing enforces them.

**Health ratings:** Testing: **Poor** · CI/CD & Configuration: **Poor** · Dependencies & Licensing: **Needs work** · Repo Hygiene & Docs: **Fair**

## Strengths

- **The backend tests that exist check behaviour.** 31 of the 35 test files use `RefreshDatabase`. Assertions mostly check payloads and data, not just status codes: 87 `assertJsonPath`, 91 `assertSame`, 17 `assertDatabaseHas` and 15 time-freezing calls, against 92 `assertOk`. Role-scoped scenarios are written out in full: `Website/Backend/tests/Feature/Dashboard/UserListingTest.php` has 22 tests, and `HomeDashboardTest`/`ReportsAnalyticsTest` cover super-admin, company-admin and site-scoped users.
- **The PPM generator, the most important scheduled job, is the best-tested part.** `Website/Backend/tests/Feature/GeneratePpmWorkOrdersCommandTest.php` covers idempotency, backlog skipping, task back-fill and the assignment-expiry snapshot.
- **Some config is written with production in mind.** `Website/Backend/config/queue.php:84-85` sets `retry_after` above the longest export and explains why. `config/imports.php` documents the worker timeouts. `config/filesystems.php:23-28` says the import disk must be shared between web and worker servers.
- **Code conventions are written down.** There are `pint.json`, `.editorconfig`, `eslint.config.js`, `analysis_options.yaml` and `.cursor/rules.md`, plus `composer format` / `composer format:test` scripts (`Website/Backend/composer.json:57-62`).
- **The API is documented.** A script generates an OpenAPI spec with 268 operations (`composer docs:api`). `Website/Backend/docs/reverb.md` gives a useful Supervisor recipe.
- **The repository is small and its history is clean.** The pack is 3.59 MiB with no large binaries in history (largest blob 1.6 MB). No `.env`, keystores, logs, `node_modules`, `vendor` or build output are tracked.
- **All third-party licences are permissive.** Composer has 145 packages, all MIT, BSD, Apache or ISC; `nette/*` offers BSD-3 as one option. Both npm lockfiles contain only MIT, ISC, BSD, Apache and similar licences.

## Findings — Testing

### TEST-01 Backend test suite cannot run from a clean checkout and is never run in CI
- **Severity:** High
- **Location:** `Website/Backend/config/app.php:198`, `Website/Backend/.gitignore:23-24`, `Website/Backend/phpunit.xml:24-29`, `Website/Backend/database/migrations/2026_02_11_000000_drop_site_id_from_asset_categories_table.php:13`, `Website/Backend/database/migrations/2026_02_16_145120_make_building_id_nullable_in_work_orders_table.php:13-22`, `Website/Backend/bitbucket-pipelines.yml:16-28`
- **Problem:** There are four separate blockers:
  - `config/app.php` registers `App\Providers\HorizonServiceProvider`, but that file is gitignored and not in the repo. Every test that boots the app fails.
  - `phpunit.xml` hard-codes MySQL `root` with an empty password.
  - Migrations use `dropForeign` and raw `ALTER TABLE … MODIFY/AFTER` statements without a driver guard, so SQLite cannot be used as a fallback.
  - `tests/Feature/ExampleTest.php` needs a built Vite manifest.

  The pipeline's build step only runs `composer install` and never runs `phpunit`.
- **Evidence:**
  ```
  Clean checkout (sqlite env override): Tests: 122, Assertions: 1, Errors: 121
    Error: Class "App\Providers\HorizonServiceProvider" not found
  With a stub provider (scratch copy):  Tests: 122, Assertions: 14, Errors: 110, Failures: 1
    110 x BadMethodCallException: SQLite doesn't support dropping foreign keys
          (…/2026_02_11_000000_drop_site_id_from_asset_categories_table.php:13)
    1 x ExampleTest: 500 – "Vite manifest not found at: …/public/build/manifest.json"
  ```
- **Impact:** Nobody, including CI, can check that the 122 existing tests still pass. Regressions reach production unchecked, and the tests decay.
- **Fix:**
  - Commit `HorizonServiceProvider.php` and `config/horizon.php` (see OPS-03).
  - Add a CI job that runs `php artisan test` against a MySQL 8 service container, matching production.
  - Make `DB_*` overridable (it already is through env) and document the setup.
  - Add `$this->withoutVite()` to `TestCase::setUp`, or delete the template `ExampleTest`.
  - Optionally add `Schema::getConnection()->getDriverName()` guards so a fast SQLite lane is possible.
- **Effort:** S

### TEST-02 Authentication and account-security flows have no tests
- **Severity:** High
- **Location:** `Website/Backend/routes/api/v1/api.php:49-56` (login/register/forgot/verify-OTP/reset) and `:101-107` (logout, 2FA send/verify, change-password); `Website/Backend/app/Http/Middleware/ValidateLicenseKey.php`
- **Problem:** No test calls `auth/login`, `auth/register`, `forgot-password`, `verify-reset-otp`, `reset-password`, `2fa/*`, `logout` or `change-password`. No test checks the `X-License-Key` middleware.
- **Evidence:** A per-keyword `grep -rl` over `tests/` for `auth/login`, `auth/register`, `forgot-password`, `reset-password`, `verify-reset-otp`, `2fa`, `logout` and `license` returns no matches.
- **Impact:** These are the most security-sensitive paths: OTP expiry and reuse, account enumeration, the 2FA bypass, users "under review" logging in, and license enforcement. A regression in any of them would be silent.
- **Fix:** Write feature tests for each flow:
  - happy path
  - wrong password and inactive user
  - expired, reused or brute-forced OTP
  - 2FA required, then verified
  - token revoked on logout
  - missing or invalid license key, giving 401/403
  - throttling (429)

  Use `Notification::fake()` / `Mail::fake()` to capture OTPs.
- **Effort:** M

### TEST-03 Authorization and tenant isolation are mostly untested
- **Severity:** High
- **Location:** `Website/Backend/tests/` (the whole directory); `Website/Backend/routes/channels.php:17-37`
- **Problem:**
  - Tests exercise about 35 distinct endpoint/method pairs out of 268 OpenAPI operations.
  - No test checks that a user from site or company A gets 403/404 on show, update or delete of company B's work order, asset, PPM, incident or work permit. `assertNotFound` appears 0 times.
  - `assertForbidden` appears 7 times, across 6 files: dashboards, reports, user listing, import batch and system logs.
  - Broadcast channel authorization (`App.Models.User.{id}`, `import-batches.{userId}`) is untested.
  - Per-route `permission:` middleware is checked only for system logs.
- **Evidence:** Endpoints hit by tests, from grepping `getJson/postJson/...`: reports, users, corrective-work-orders index/store, open-ppms, assets stats/scan-qr, units, checklists, import-batches, system-logs. There are no update/delete IDOR checks on core resources.
- **Impact:** In a multi-tenant CAFM, a missed scope check leaks or lets someone modify another customer's data. Nothing would catch it.
- **Fix:** Build a reusable "two companies, two sites, one user per role" fixture. Write a data-provider test over every resource route that asserts:
  - deny for other-tenant IDs
  - deny for missing permissions
  - allow for the right role

  Add `Broadcast` channel tests through `$this->postJson('/broadcasting/auth', ...)`.
- **Effort:** L

### TEST-04 Core workflows untested: corrective WO lifecycle and SLA, incidents, work permits, PPM plans, exports, media, notifications
- **Severity:** Medium
- **Location:** `Website/Backend/README.md:84-138` (documented SLA freeze rules); `Website/Backend/app/Console/Kernel.php:18-21`; `Website/Backend/app/Jobs/*`; `Website/Backend/app/Exports/*`
- **Problem:** The following have no tests:
  - **SLA logic:** no test references `ON_HOLD`, `sla_frozen_minutes` or `target_response_at`, although the README documents non-trivial SLA arithmetic.
  - **Incidents:** no API tests.
  - **Work permits:** only the upsert service is tested.
  - **PPM plan CRUD:** no tests.
  - **Exports:** only one open-PPM export test across 24 export classes.
  - **Media:** no tests for upload or chunking.
  - **Scheduled jobs:** no tests for `SendDailySummaryNotifications` / `SendWeeklyReportNotifications`.
  - **FCM push:** not covered. `Http::fake` is used 0 times.
- **Evidence:** `grep -rln "ON_HOLD|on_hold|sla_frozen|target_response_at" tests/` returns nothing. `Notification::fake` appears 0 times, `Mail::fake` 0 times, `Http::fake` 0 times.
- **Impact:** SLA figures drive customer-facing KPIs. A wrong calculation would go unnoticed.
- **Fix:** Add unit tests for SLA calculation with frozen time, a state-machine test for each status transition, and smoke tests for each export (row count and headers). Add job tests with `Bus::fake`/`Http::fake`.
- **Effort:** M

### TEST-05 Frontend has no test tooling at all
- **Severity:** Medium
- **Location:** `Website/Frontend/package.json:6-11` (scripts: dev, build, lint and preview only), `Website/Frontend/package.json:46-62`
- **Problem:** There is no Vitest, Jest, Testing Library, Playwright or Cypress. There is no `test` script and no test files among the 429 tracked `src/` files.
- **Evidence:** `git ls-files Website/Frontend | grep -iE "test|spec|vitest|jest|playwright|cypress"` returns only two false positives (`SiteStatus.tsx`, `SiteStructure.tsx`).
- **Impact:** Role-based UI gating, forms and the auth/token flow can regress silently. The lack of CI type-check or lint makes this worse (OPS-12).
- **Fix:** Add Vitest, `@testing-library/react` and MSW. Start with:
  - the auth context
  - axios interceptors (`src/core/api/API.ts`)
  - permission-gated routes
  - key forms (zod schemas)

  Add Playwright for 3–5 critical journeys (login, create corrective WO, assign PPM).
- **Effort:** M

### TEST-06 The only mobile test is the default counter template and cannot pass
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/test/widget_test.dart:14-28`; `Mobile App/tameer_client/lib/main.dart:80-83`
- **Problem:** The test pumps `MyApp()`, expects the text `0`/`1`, and taps `Icons.add`. The real `MyApp` resolves `getIt<AppRouter>()` at construction and needs Firebase, Hive and DI initialised in `main()`. The test would throw before reaching any assertion. Flutter SDK is not installed here, so this was judged statically.
- **Evidence:**
  ```dart
  testWidgets('Counter increments smoke test', ...
    await tester.pumpWidget(MyApp());
    expect(find.text('0'), findsOneWidget);
  ```
  ```dart
  class MyApp extends StatelessWidget {
    final _appRouter = getIt<AppRouter>();
  ```
- **Impact:** `flutter test` is red by default. The offline-sync coordinator, auth BLoC and repositories have no tests.
- **Fix:** Delete the template. Add `bloc_test` + `mocktail` unit tests for `AuthBloc`, the offline sync coordinator and the Dio interceptors (token refresh). Add one golden or widget test per main screen, with DI overridden.
- **Effort:** M

### TEST-07 Test infrastructure debt: missing factories, template tests, a skipped test
- **Severity:** Low
- **Location:** `Website/Backend/database/factories/UserFactory.php` (the only factory); `Website/Backend/tests/Unit/ExampleTest.php:12-15`; `Website/Backend/tests/Feature/GeneratePpmWorkOrdersCommandTest.php:47`; `Website/Backend/tests/Unit/MediaServiceEnsureTmpTest.php:12-14`; `Website/Backend/tests/Feature/Dashboard/CorrectiveWorkOrderDepartmentScopeTest.php:32-55`
- **Problem:**
  - 30 of 33 models use `HasFactory`, but only `UserFactory` exists. Every test builds Company, Site and WorkOrder rows by hand with `::create([...])`, duplicated across files.
  - `ExampleTest` asserts `true`.
  - One test is permanently `markTestSkipped`.
  - `MediaServiceEnsureTmpTest` writes to the real `storage/app/tmp`.
  - There is no coverage reporting.
- **Evidence:** `ls database/factories` → `UserFactory.php`; `grep -l HasFactory app/Models/*.php | wc -l` → 30.
- **Impact:** Writing tests costs more, so fewer get written. Fixtures drift from the real schema.
- **Fix:** Add factories with states for Company, Site, Building, Floor, Unit, Asset, WorkOrder, PpmPlan and Department. Delete the template tests. Use `Storage::fake()`. Add `--coverage-clover` with pcov in CI.
- **Effort:** M

**Module inventory (backend):**

| Module | Tested? |
|---|---|
| Auth, login, password reset, 2FA, license | **None** |
| Permissions and roles | Partial (system logs 403, dashboard and report role scoping) |
| Tenancy scoping | Partial (home dashboard, reports, user listing, import batch owner, asset stats) – no IDOR tests |
| Corrective work orders | Index filters, department scope, store (dept) – no lifecycle or SLA |
| PPM | Generator command (good), open-PPM bulk, assign-due, filters, detail – no plan CRUD |
| Assets | Stats, QR proximity, serial generation, category hierarchy |
| Requests, incidents, work permits | Work-permit upsert only; incidents none |
| Imports and exports | 3 import files; 1 export test |
| Notifications | Event → DB row, settings gating (2 tests); no push or mail delivery |
| WebSocket channels | **None** (only the ImportBatch event payload shape) |

**Prioritised testing plan:**

1. Make the suite runnable (TEST-01). Add a MySQL 8 service in CI and make tests a required gate before deploy (OPS-01).
2. Add auth and license tests (TEST-02) with PHPUnit feature tests, `Mail::fake` and `Notification::fake`.
3. Add a tenant-isolation and permission matrix across all resource routes (TEST-03), using factories and data providers.
4. Add unit tests for the SLA, work-order state machine and PPM scheduling maths (TEST-04).
5. Add import and export smoke tests on real sample files, plus job tests with `Bus::fake`/`Http::fake`.
6. Frontend: add Vitest, RTL and MSW unit tests, then a Playwright smoke suite run against a seeded backend.
7. Mobile: replace the template test, add `bloc_test` and `mocktail` for BLoCs and the offline sync, and run `flutter analyze` + `flutter test` in CI.

## Findings — CI/CD & Configuration

### OPS-01 No quality gates: every push to `main` deploys straight to production
- **Severity:** High
- **Location:** `Website/Backend/bitbucket-pipelines.yml:16-28`, `:29-31`, `:96-100`
- **Problem:**
  - The only pipeline is `branches: main` → build → deploy with `deployment: production`.
  - The build step runs only `composer install`, with dev dependencies, and discards the result: the server re-installs anyway.
  - There are no tests, no `pint --test`, no static analysis, no `composer audit`, no manual approval step, no staging environment and no PR pipeline.
- **Evidence:**
  ```yaml
  pipelines:
    branches:
      main:
        - step: *build-step      # composer install only
        - step: *deploy-step     # deployment: production
  ```
- **Impact:** Any merge, including a broken migration or a fatal error, goes live immediately for all tenants.
- **Fix:**
  - Add a `pull-requests:` pipeline with lint, tests (MySQL service) and `composer audit`.
  - On `main`, deploy to staging automatically and gate production behind `trigger: manual`.
  - Deploy from a tag or a built artifact, not by re-resolving on the server.
- **Effort:** M

### OPS-02 Migrations run against live production with no backup, maintenance mode or rollback; in-place `git reset --hard`
- **Severity:** High
- **Location:** `Website/Backend/bitbucket-pipelines.yml:69-74`
- **Problem:** The script runs `git fetch && git reset --hard origin/main`, then `composer install`, then `php artisan migrate --force`, all on the live directory. There is no DB dump, no `php artisan down`, no release directory or symlink, and no way to roll back to the previous release. Some migrations are destructive, for example dropping columns in `2026_02_17_090401_simplify_work_order_media_table_remove_unnecessary_fields.php:13-15`.
- **Evidence:**
  ```bash
  git fetch origin
  git reset --hard origin/main
  composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev
  php artisan migrate --force
  ```
- **Impact:** A bad migration can lose data with no restore point. A half-applied migration leaves production broken with no fast rollback. `reset --hard` also silently discards any hot-fix made on the server.
- **Fix:**
  - Take an automated `mysqldump` or managed snapshot before `migrate` and keep N copies.
  - Use atomic releases: Deployer/Envoyer-style `releases/<sha>` plus a `current` symlink, with shared `storage` and `.env`. Then `migrate --force --isolated`, swap the symlink, and reload.
  - Keep the previous release for instant rollback.
  - Use `php artisan down --render=…` only for migrations that are not backward-compatible.
- **Effort:** M

### OPS-03 `HorizonServiceProvider` is registered but gitignored, so any fresh checkout or new server fails to boot
- **Severity:** High
- **Location:** `Website/Backend/config/app.php:198`; `Website/Backend/.gitignore:22-24`
- **Problem:** `.gitignore` excludes `/config/horizon.php` and `/app/Providers/HorizonServiceProvider.php`, with the comment "ignore local-only installs on Windows". Yet `config/app.php` registers `App\Providers\HorizonServiceProvider::class`. The current server probably works only because an untracked copy survives `git reset --hard`. The Horizon dashboard gate and the supervisor/queue layout are therefore not versioned.
- **Evidence:** `composer install` → `php artisan package:discover` fails: `In ProviderRepository.php line 206: Class "App\Providers\HorizonServiceProvider" not found`, and 121 of 122 tests error with the same message.
- **Impact:**
  - A new server, disaster recovery, CI or a new developer gets a fatal error on every request and every artisan command.
  - `composer install` exits with an error.
  - Horizon access control (`viewHorizon` gate) and worker configuration are invisible to review.
- **Fix:** Remove both lines from `.gitignore` and commit the real `HorizonServiceProvider.php` (with a restrictive `viewHorizon` gate) and `config/horizon.php`. If Horizon is not used, remove the provider registration.
- **Effort:** S

### OPS-04 Unauthenticated test/debug endpoints are deployed to production
- **Severity:** High
- **Location:** `Website/Backend/routes/api/v1/api.php:59-81`, `:84-89`; `Website/Backend/routes/web.php:22-24`
- **Problem:**
  - `GET /api/v1/test-notification-mail` sits outside any auth middleware and sends a notification email (with `sendEmail: true`) to `User::first()`.
  - `GET /api/v1/test-reverb` sits outside any auth middleware and broadcasts an event for the first user.
  - `GET /reverb-test` serves a debug page. Only `/reverb-test/dispatch` is guarded with `app()->environment('local')`.
  - `docs/reverb.md:12` documents the test route as a feature.
- **Evidence:**
  ```php
  Route::get('/test-notification-mail', function () {
      $user = User::first();
      ...
          sendEmail: true
  ```
- **Impact:** Anyone on the internet can make the server email the first user, probably the seeded super-admin, up to 60 times per minute per IP. That means spam, mail-quota and reputation damage, and log noise. It also confirms the user base exists.
- **Fix:** Delete these routes, or wrap them in `if (app()->environment('local'))` at route-registration time. Add a test asserting they 404 outside local.
- **Effort:** S

### OPS-05 Queue workers, Horizon and Reverb are not restarted on deploy; Horizon config is unversioned
- **Severity:** Medium
- **Location:** `Website/Backend/bitbucket-pipelines.yml:76-88`; `Website/Backend/docs/reverb.md:85`, `:116`
- **Problem:** The deploy script reloads only `php8.2-fpm` and `nginx`. It does not run `php artisan horizon:terminate`, `queue:restart` or `reverb:restart`. Long-lived workers keep running the old code, possibly against a newly migrated schema, until they happen to restart. The docs claim "Both auto‑restart on crash or deploy", which is wrong for deploys: Supervisor only restarts on exit. The docs also recommend plain `queue:work redis` while the app registers Horizon (inconsistent).
- **Evidence:** `grep -n "horizon:terminate\|queue:restart\|reverb:restart" bitbucket-pipelines.yml` returns nothing.
- **Impact:** Jobs fail or misbehave after deploys: imports, the 3600 s exports, notifications and system-log jobs. Reverb keeps running the previous package and config code.
- **Fix:** After the cache steps, add `php artisan horizon:terminate` (or `queue:restart`) and `php artisan reverb:restart`. Commit the Supervisor/systemd unit files under `deploy/` and fix the docs.
- **Effort:** S

### OPS-06 Deploy SSH and sudo hardening gaps
- **Severity:** Medium
- **Location:** `Website/Backend/bitbucket-pipelines.yml:4-9`, `:49`, `:51-53`, `:57`, `:94`
- **Problem:**
  - Host-key verification is disabled with `StrictHostKeyChecking=no`, and `ssh-keyscan … || true` re-trusts whatever answers on every run.
  - The first and last lines of the private key are printed to CI logs. If the key variable is ever stored as a single line, which is the exact case this "debug" targets, `head -1` prints the whole private key. Bitbucket's masking would not catch the base64-decoded form.
  - The recommended sudoers lines grant `NOPASSWD` on `/usr/bin/chown` and `/bin/chmod` with arbitrary arguments. That makes the deploy user root-equivalent: it can `chown` or `chmod` `/etc/sudoers` or any file.
- **Evidence:**
  ```yaml
  - ssh-keyscan -H "$SSH_HOST" >> ~/.ssh/known_hosts || true
  - head -1 ~/.ssh/deploy_key
  - tail -1 ~/.ssh/deploy_key
  - ssh -i ~/.ssh/deploy_key -o StrictHostKeyChecking=no ...
  ```
- **Impact:** A man-in-the-middle on the deploy path can capture deploy traffic or impersonate the server. Anyone holding the deploy key gets root on the server. The key could leak into logs.
- **Fix:**
  - Pin the server's host key in a Bitbucket variable or known_hosts, and remove `StrictHostKeyChecking=no`.
  - Delete the `head`/`tail`/`wc` debug lines, keeping only the fingerprint.
  - Restrict sudoers to exact commands with fixed paths, for example `chown -R www-data:www-data /var/www/app/storage`, or avoid sudo entirely by putting the deploy user in the `www-data` group with setgid directories.
- **Effort:** S

### OPS-07 Non-atomic, in-place deploy locks the web server out of `storage/` mid-deploy
- **Severity:** Medium
- **Location:** `Website/Backend/bitbucket-pipelines.yml:67`, `:72`, `:84-88`
- **Problem:**
  - `sudo chown -R $SSH_USER:$SSH_USER .` runs first and re-owns `storage/` and `bootstrap/cache` to the deploy user. Ownership is handed back to `www-data` only at the end.
  - In between, `composer install` rewrites `vendor/` in place under live traffic, and migrations run.
  - There is no zero-downtime mechanism.
- **Evidence:** Line 67 `sudo -n chown -R "$SSH_USER:$SSH_USER" .`, then line 84 `sudo -n chown -R www-data:www-data storage bootstrap/cache`.
- **Impact:** During every deploy, requests can 500: logs, sessions, cache and compiled views cannot be written, and `vendor/` is half-updated. Deploys take longer than they need to.
- **Fix:** Use atomic releases (see OPS-02) with shared `storage/`. Never re-own `storage/` away from the PHP-FPM user.
- **Effort:** M

### OPS-08 `env()` used outside `config/` is ignored after `config:cache`
- **Severity:** Medium
- **Location:** `Website/Backend/app/Providers/RouteServiceProvider.php:32`, `:41`, `:47`; `Website/Backend/bitbucket-pipelines.yml:77`
- **Problem:** The rate limiter reads `env('LOAD_TEST_IPS')`, `env('API_RATE_LIMIT_PER_MINUTE')` and `env('API_RATE_LIMIT_GUEST_PER_MINUTE')` at runtime. The deploy runs `config:cache`, after which Laravel no longer loads `.env`, so these calls return `null` and the hard-coded defaults (1000 and 60) always apply.
- **Evidence:** `grep -rn "env(" app routes database resources` finds only these 3 lines, all in `RouteServiceProvider`.
- **Impact:** Operators believe they have tuned rate limits or whitelisted load-test IPs, but production ignores the settings.
- **Fix:** Move these values to `config/app.php` (or a new `config/api.php`), read them with `config('api.rate_limit_per_minute')`, and document them in `.env.example`.
- **Effort:** S

### OPS-09 Observability: no error tracking, unrotated debug log, no health check, no structured logs
- **Severity:** Medium
- **Location:** `Website/Backend/config/logging.php:55-66`; `Website/Backend/.env.example:17-19`; `Website/Backend/app/Exceptions/Handler.php` (`register()` is empty); `Website/Backend/routes/web.php`, `routes/api.php` (no health route)
- **Problem:**
  - `stack` → `single` writes one ever-growing `storage/logs/laravel.log`. The `daily` channel exists but is unused.
  - `.env.example` sets `LOG_LEVEL=debug`.
  - There is no Sentry, Flare, Bugsnag or similar in `composer.json`. `spatie/laravel-ignition` is dev-only.
  - There is no `/up` or `/health` endpoint (Laravel 10 does not add one by default).
  - Logs are not JSON.
  - Nothing alerts on failed jobs or a stalled scheduler.
- **Evidence:** `config/logging.php:55-58`:
  ```php
  'stack' => ['driver' => 'stack', 'channels' => ['single'], ...]
  ```
  `grep -rn "health\|'/up'" routes/` returns nothing.
- **Impact:** Production errors are found only by users. The disk can fill up. Load balancers and uptime monitors have nothing meaningful to probe.
- **Fix:**
  - Use `LOG_CHANNEL=daily` (or `stderr` with `LOG_STDERR_FORMATTER=Monolog\Formatter\JsonFormatter`) and `LOG_LEVEL=warning` in production.
  - Add `sentry/sentry-laravel` (or Flare in production).
  - Add a `/health` route that checks the DB, Redis and queue heartbeat.
  - Alert on `failed_jobs` and on the Horizon long-wait metrics.
- **Effort:** S

### OPS-10 Scheduler not documented or guarded, though PPM generation depends on it
- **Severity:** Medium
- **Location:** `Website/Backend/app/Console/Kernel.php:18-21`
- **Problem:** `ppm:generate-work-orders` (daily 01:00), the daily summary (08:00) and the weekly report are scheduled. Nothing in the repo documents the required `* * * * * php artisan schedule:run` cron entry. The tasks have no `->withoutOverlapping()` or `->onOneServer()`.
- **Evidence:** `grep -rn "schedule:run\|schedule:work" --include=*.md --include=*.yml .` returns nothing. `grep -rn "withoutOverlapping\|onOneServer" app` returns nothing.
- **Impact:**
  - A new server without the cron entry silently stops generating preventive maintenance work orders.
  - With two app servers, PPMs and notification emails would be generated twice. The unique constraint only covers part of this.
- **Fix:** Document the cron entry or a systemd timer in the deploy docs and commit the unit file. Add `->withoutOverlapping()->onOneServer()` (which needs a shared cache: Redis). Add a heartbeat or alert when the job does not run.
- **Effort:** S

### OPS-11 `.env.example` is incomplete and has unsafe or stale defaults
- **Severity:** Medium
- **Location:** `Website/Backend/.env.example:1-4`, `:17-19`, `:44-48`, `:65-84`; `Website/Backend/config/services.php:35-45`
- **Problem:**
  - Defaults are `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `QUEUE_CONNECTION=sync` (which conflicts with the "always queues (202)" export design) and `APP_NAME=Laravel` (the config default is "Hemaiah").
  - Production keys are missing:
    - `FIREBASE_PROJECT_ID`, `FIREBASE_PRIVATE_KEY_ID`, `FIREBASE_PRIVATE_KEY`, `FIREBASE_CLIENT_EMAIL`, `FIREBASE_CLIENT_ID`, `FIREBASE_FCM_URL` (push notifications)
    - `SESSION_SECURE_COOKIE`, `APP_TIMEZONE`, `SYSTEM_LOG_SYNC`, `IMPORT_*` (12 keys), `IMPORT_QUEUE_SYNC`, `API_RATE_LIMIT_*`
    - `REVERB_SERVER_HOST`/`PORT`, `REDIS_QUEUE`
  - Unused Pusher, AWS and `VITE_PUSHER_*` blocks remain.
- **Evidence:** Diffing the `env('…')` keys in `config/` and `app/` against `.env.example` shows 80+ used keys missing, including the 6 `FIREBASE_*` keys.
- **Impact:** New environments ship without push notifications or with debug enabled. Setup is tribal knowledge.
- **Fix:** Add a `.env.production.example` (or a documented section) with production-safe values. List every app-specific key with a comment. Remove the Pusher and AWS leftovers.
- **Effort:** S

### OPS-12 No frontend or mobile pipeline; frontend runtime config is hard-coded
- **Severity:** Medium
- **Location:** `Website/Backend/bitbucket-pipelines.yml` (the only CI file in the repo); `Website/Frontend/src/core/websocket/echoClient.ts:10-12`; `Website/Frontend/src/core/api/API.ts:6`
- **Problem:**
  - Nothing runs `tsc -b`, `eslint`, `vite build` or `npm audit` for the frontend, or `flutter analyze`/`test`/`build` for mobile.
  - How the frontend is deployed is undocumented.
  - The frontend hard-codes the production Reverb host and app key in source, and needs `VITE_BASE_URL`/`VITE_LICENSE_KEY` without providing a `.env.example`.
- **Evidence:** `echoClient.ts`: `wsHost: "<production host>", wsPort: 443, forceTLS: true` (literal values). `git ls-files Website/Frontend | grep env` returns nothing.
- **Impact:** Type and lint errors reach production. Staging or local setups cannot point WebSockets elsewhere. Mobile releases are manual and unreproducible.
- **Fix:**
  - Add frontend CI steps: `npm ci && npm run lint && npm run build && npm audit --omit=dev --audit-level=high`.
  - Add mobile CI: `flutter analyze && flutter test`, plus build artifacts.
  - Move the Reverb host, port and key to `VITE_REVERB_*` env variables and add `Website/Frontend/.env.example`.
- **Effort:** M

### OPS-13 Pipeline file location doesn't fit the monorepo
- **Severity:** Medium
- **Location:** `Website/Backend/bitbucket-pipelines.yml`
- **Problem:**
  - Bitbucket Pipelines reads `bitbucket-pipelines.yml` only from the repository root.
  - In this monorepo the file sits in `Website/Backend/`, so pushing this repo to Bitbucket would run no pipeline at all.
  - The deploy script also assumes the server checkout is backend-only: it runs `composer install` and `artisan` directly in `$DEPLOY_PATH`.
- **Evidence:** `git ls-files | grep pipelines` → `Website/Backend/bitbucket-pipelines.yml` only.
- **Impact:** If this monorepo becomes the source of truth, CI/CD silently stops, or the deploy breaks on the new layout.
- **Fix:** Move the file to the repo root. Use `condition: changesets: includePaths: ["Website/Backend/**"]` per step, and `cd Website/Backend` in the scripts. Update the server-side path.
- **Effort:** S

### OPS-14 Minor config and deploy cleanup
- **Severity:** Low
- **Location:** `Website/Backend/bitbucket-pipelines.yml:76-82`; `Website/Backend/config/filesystems.php:59-65`; `Website/Backend/config/cors.php:18-26` + `Website/Backend/app/Http/Middleware/Cors.php`; `Website/Backend/public/api-docs/index.html:7,33`; `Website/Backend/config/session.php:171`
- **Problem:**
  - `config:clear` + `config:cache` + `route:clear` + `route:cache` + `view:clear` + `view:cache` is followed by `optimize`, which in Laravel 10 re-runs `config:cache` and `route:cache`. This is redundant.
  - `storage:link` is never run or documented.
  - The `tmp` disk is `visibility: public` with `url` → `/storage`, but its root is `storage/app/tmp`. Generated URLs would 404.
  - CORS `*` is configured twice: `HandleCors` with `config/cors.php`, and a custom `Cors` middleware.
  - Swagger UI and the full OpenAPI spec are public in production and load JS from unpkg without SRI.
  - `SESSION_SECURE_COOKIE` is unset.
- **Evidence:** See the locations above.
- **Impact:** Confusion and small attack-surface and robustness issues.
- **Fix:**
  - Keep `php artisan optimize` only, or the three explicit caches.
  - Add `storage:link` to the provisioning docs.
  - Make the `tmp` disk private with no URL.
  - Keep one CORS mechanism, with explicit origins if cookies are ever used.
  - Gate `/api-docs` behind auth or exclude it in production, and add SRI.
  - Set `SESSION_SECURE_COOKIE=true`.
- **Effort:** S

## Findings — Dependencies & Licensing

### DEP-01 Laravel 10 is out of security support; the PHP 8.2 runtime reaches EOL in about 5 weeks; PHP constraints are inconsistent
- **Severity:** High
- **Location:** `Website/Backend/composer.json:8`, `:11`, `:14`; `Website/Backend/bitbucket-pipelines.yml:8`, `:18`, `:87`
- **Problem:**
  - `laravel/framework` is locked at v10.50.0. Laravel 10 bug-fix support ended 2024-08-06 and security support ended **2025-02-04**, more than 21 months ago.
  - CI and the server run PHP 8.2 (`php:8.2-cli`, `php8.2-fpm`), which is EOL on **2026-12-31**.
  - `composer.json` allows `php ^8.1`, but 8.1 has been EOL since 2025-12-31, and the lockfile already needs ≥ 8.2: `laravel/reverb` and `nette/utils` require it, and so do `symfony/string`, `css-selector` and `event-dispatcher` (>=8.2).
  - `laravel/sanctum ^3.3` only supports `illuminate ^9.21|^10.0` and blocks any upgrade.
- **Evidence:**
  - endoflife.date: Laravel 10 eol 2025-02-04; Laravel 11 eol 2026-03-12 (also out of security support now); Laravel 12 security until 2027-02-24; Laravel 13 (released 2026-03-17, PHP 8.3–8.5) until 2028-03-17.
  - PHP: 8.2 eol 2026-12-31, 8.3 eol 2027-12-31, 8.4 eol 2028-12-31.
  - `composer outdated --direct`: `laravel/framework 10.50.0 ~ 13.43.0`, `laravel/sanctum 3.3.3 ~ 4.5.0`.
- **Impact:** Some framework fixes are no longer backported to 10.x. For example, the "CRLF injection in default email rule" advisory is fixed only in 12.60.0 or later. The OS PHP runtime loses security patches at year end.
- **Fix:** Upgrade path:
  1. **Now:** `composer update laravel/framework` → 10.50.4 (fixes the critical TokenGuard CVE), and update the vulnerable transitive packages (DEP-02).
  2. Move the server and CI to PHP 8.3 or 8.4, and set `"php": "^8.3"` plus `config.platform.php` in `composer.json`.
  3. Upgrade Laravel 10 → 11:
     - sanctum ^4, collision ^8, phpunit ^11, horizon/reverb with pinned constraints.
     - Keep the L10 app structure (optional slim skeleton).
     - Re-check migrations that use `->change()`, because L11 requires every column modifier to be restated.
  4. Upgrade 11 → 12, which is mostly dependency bumps.
  5. Plan the move to 13 (PHP ≥ 8.3) in 2027.

  Laravel Shift or Rector can automate much of this. Do it only after TEST-01/02/03 give a safety net.
- **Effort:** L

### DEP-02 `composer audit`: 71 advisories in 15 packages (2 critical, 24 high), several on input-parsing paths
- **Severity:** High
- **Location:** `Website/Backend/composer.lock`; user-upload parsing in `Website/Backend/app/Imports/*.php` (e.g. `AssetTemplateImport.php:50` `IOFactory::load`), `Website/Backend/app/Imports/Concerns/ReadsImportSpreadsheet.php:17`
- **Problem:** Notable advisories:
  - **`laravel/framework` 10.50.0:** critical CVE-2026-114509, a TokenGuard auth bypass, fixed in 10.50.4. The app authenticates with Sanctum and session guards, so the TokenGuard path is probably not used; it is still a one-line patch. There is also a high "CRLF injection in default email rule", which has no 10.x fix.
  - **`phpoffice/phpspreadsheet` 5.4.0:** 1 critical (CVE-2026-34084: SSRF/RCE when the filename is user-controlled) and 8 high. Among the highs are XmlScanner bypasses that allow XXE (CVE-2026-108358/108357) and several memory or CPU DoS issues. This package parses user-uploaded spreadsheets in every import. `composer outdated` shows 5.12.0 is available inside the current `^5.4` constraint.
  - **`league/commonmark` 2.8.0:** 9 high (DoS, an XSS filter bypass).
  - **`symfony/mime` 6.4.32:** high, CRLF/SMTP header injection.
  - **`symfony/http-foundation` 6.4.33:** high, ReDoS via `Cache-Control`.
  - **`phpseclib` 3.0.49:** 2 high.
  - **`guzzlehttp/guzzle` 7.10.0:** 1 high and 8 medium.
  - **`symfony/yaml`:** dev-only.
- **Evidence:** `composer audit --locked` returns `TOTAL {'critical': 2, 'high': 24, 'medium': 28, 'low': 8, unrated: 9}` across 15 packages. No abandoned packages.
- **Impact:** Authenticated users with import rights can upload crafted XLSX/ODS files and trigger DoS, possibly XXE. Email header injection is also possible.
- **Fix:** Run `composer update phpoffice/phpspreadsheet laravel/framework league/commonmark symfony/* phpseclib/phpseclib guzzlehttp/* --with-all-dependencies` within the current constraints, rerun the audit, and add `composer audit --locked` as a failing CI step. Have security review the XXE exposure in imports.
- **Effort:** S

### DEP-03 Frontend `npm audit`: 31 vulnerabilities (2 critical, 19 high), including runtime packages
- **Severity:** High
- **Location:** `Website/Frontend/package-lock.json`; `Website/Frontend/package.json:26`, `:41-44`
- **Problem:**
  - **Runtime packages shipped to browsers:**
    - `axios` 1.13.5: many high, including prototype-pollution header injection and credential leaks; the affected range is 1.0.0–1.19.0 and the latest is 1.21.1.
    - `react-router`/`react-router-dom` 7.13.0: high open-redirect, DoS and XSS advisories, some RSC/SSR-only.
    - `zod` 4.3.6: high memory exhaustion, fixed in ≥ 4.6.6.
    - `i18next-http-backend` 3.0.2: moderate path traversal.
    - `moment` 2.30.1: moderate.
  - **The 2 criticals** come from unused devtools packages listed under `dependencies`: `seroval` via `solid-js` ← `@tanstack/devtools` ← `@tanstack/{react,preact}-devtools`, and `shell-quote` via `launch-editor` ← `@tanstack/devtools-vite`.
  - **Build tooling:** `vite` 7.3.1 (7 dev-server advisories), `rollup`, `postcss`, `picomatch`, `minimatch`, `brace-expansion`.
- **Evidence:** `npm audit --package-lock-only` → `31 vulnerabilities (2 low, 8 moderate, 19 high, 2 critical)`, with "fix available via `npm audit fix`" for all.
- **Impact:** Known-vulnerable code is served to every dashboard user, and developers' machines are exposed through the dev server.
- **Fix:** Remove the unused devtools packages (DEP-06), run `npm audit fix` (all fixes are in range), and add `npm audit --omit=dev --audit-level=high` to CI. Coordinate with the frontend reviewer, who is installing dependencies.
- **Effort:** S

### DEP-04 `composer.lock` pins `nette/*` releases that were withdrawn upstream
- **Severity:** Medium
- **Location:** `Website/Backend/composer.lock` (`nette/utils` v4.1.2, ref `f76b5dc…`; `nette/schema` v1.3.4, ref `086497a…`)
- **Problem:** Both tags have been removed from the upstream git repositories:
  - `nette/utils` jumps v4.1.1 → v4.1.3.
  - `nette/schema` jumps v1.3.3 → v1.3.5.

  Packagist metadata still lists both versions (verified with `composer show --all` during consolidation). The locked commits no longer exist in the git repositories, so a source install fails. A dist install works only while GitHub still serves the orphaned commit zipballs. These are transitive dependencies: `nette/schema` ← `league/config` ← `league/commonmark` ← `laravel/framework`.
- **Evidence:**
  ```
  Failed to execute git checkout f76b5dc3d6c6d3043c8d937df2698515b99cbaf5 ...
  fatal: reference is not a tree: f76b5dc3d6c6d3043c8d937df2698515b99cbaf5
  It looks like the commit hash is not available in the repository, maybe the tag was recreated?
  ```
  The same happened for `nette/schema` 086497a…. `git ls-remote` upstream → v4.1.0, v4.1.1, v4.1.3–v4.1.6 for utils and v1.3.0, v1.3.2, v1.3.3, v1.3.5+ for schema. Packagist still lists both locked versions. The dist zipball download could not be tested from the review sandbox.
- **Impact:** Installs are not reproducible. CI or server builds can break whenever they fall back to a source install, or if GitHub stops serving the orphaned zipballs, with no code change.
- **Fix:** Run `composer update nette/utils nette/schema` (verified in a scratch copy: it resolves to v4.1.6 and v1.4.0 cleanly), commit the new lock, and add `composer validate --strict` plus a CI install from a clean cache.
- **Effort:** S

### DEP-05 Unbounded `"*"` constraints and skeleton package identity
- **Severity:** Medium
- **Location:** `Website/Backend/composer.json:2-6`, `:12-13`
- **Problem:**
  - `laravel/horizon: "*"` and `laravel/reverb: "*"` let any future `composer update` jump major versions without review. They are currently locked at 5.45.5 and 1.8.0; the latest are 5.52.0 and 1.14.0.
  - The package is still `"name": "laravel/laravel"`, `"description": "The skeleton application for the Laravel framework."`, `"license": "MIT"` (see DEP-09).
  - `allow-plugins` lists `pestphp/pest-plugin`, but Pest is not installed.
- **Evidence:**
  ```json
  "laravel/horizon": "*",
  "laravel/reverb": "*",
  ```
- **Impact:** An unplanned breaking upgrade, for example Reverb 2.x, could arrive during a routine update. Tooling and SBOMs misidentify the product.
- **Fix:** Pin them to `^5.45` and `^1.8`. Rename the package to something like `tameer/backend`, set `"license": "proprietary"`, and remove the stale `allow-plugins` entry.
- **Effort:** S

### DEP-06 Frontend dependency hygiene: unused devtools in `dependencies`, the wrong Chakra icon package, duplicate routers, legacy `moment`
- **Severity:** Medium
- **Location:** `Website/Frontend/package.json:14`, `:20-22`, `:32`, `:41-42`
- **Problem:**
  - `@tanstack/devtools-vite`, `@tanstack/preact-devtools` and `@tanstack/react-devtools` have 0 references in `src/` or `vite.config.ts`. They pull in the 2 critical advisories (DEP-03) and `preact`.
  - `@chakra-ui/icons` 2.2.4 is the Chakra **v2** icon package (peer `@chakra-ui/react >=2`) and has 0 references. The app uses Chakra v3 with `react-icons`.
  - Both `react-router` (98 files) and `react-router-dom` (25 files) are imported. In v7 the latter is only a re-export shim. npm shows `react-router` latest is 8.5.2 while `react-router-dom` stops at 7.18.6.
  - `moment` (14 files) is in maintenance mode, is large, and has an open moderate advisory.
  - `@tanstack/react-query-devtools` is correctly tree-shaken in production builds.
  - `rollup-plugin-visualizer` is installed but not wired into `vite.config.ts` (see HYG-03).
- **Evidence:** `grep -rln "preact-devtools|@tanstack/react-devtools|devtools-vite" src vite.config.ts` → 0. `grep -rln "@chakra-ui/icons" src` → 0. `npm view react-router-dom version` → 7.18.6. `npm view react-router version` → 8.5.2.
- **Impact:** Bigger installs and audit noise. Upgrading to React Router 8 gets harder. Bundle weight increases (moment).
- **Fix:** Remove the three devtools packages and `@chakra-ui/icons`. Codemod `react-router-dom` → `react-router` imports and drop the former. Replace `moment` with `date-fns` or `dayjs`, or `Intl`. Move build-only packages to `devDependencies`.
- **Effort:** S–M

### DEP-07 Flutter dependencies: unmaintained packages, several 2+ majors behind, debug tooling in release builds
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/pubspec.yaml:20-79`; `Mobile App/tameer_client/lib/core/di/injection_container.dart:45-47`; `Mobile App/tameer_client/lib/main.dart:71-76`
- **Problem:** This was judged from `pubspec.lock` and the pub.dev API; `flutter pub outdated` could not run because the SDK is absent.
  - **Unmaintained:** `hive` 2.2.3 (last published 2022-06-30), `hive_flutter` 1.1.0 (2021-06-20) and `dartz` 0.10.1 (2021-12-03). The offline technician queue uses Hive.
  - **Two or more majors behind:**
    - `connectivity_plus` 5.0.2 → 7.3.2
    - `permission_handler` 11.4.0 → 13.0.2
    - `get_it` 7.7.0 → 9.3.0
    - `flutter_secure_storage` 9.2.4 → 11.2.0
    - `flutter_local_notifications` 20.1.0 → 23.0.4
    - `package_info_plus` 8.3.1 → 10.2.2
    - `flutter_lints` 3.0.2 → 6.0.0
  - **One major behind:** `flutter_bloc` 8 → 9, `firebase_core` 4 → 5, `firebase_messaging` 16 → 17, `injectable` 2 → 3.
  - **Debug tooling in release:** `chucker_flutter` (an HTTP inspector) is a runtime dependency, configured unconditionally. `LogInterceptor(requestBody: true, responseBody: true)` is added unconditionally, so request and response bodies, including login credentials and tokens, are printed in release builds.
- **Evidence:** pub.dev `latest` vs `pubspec.lock` direct versions, listed above. `injection_container.dart:46-47`: `ChuckerDioInterceptor(), LogInterceptor(requestBody: true, responseBody: true)`.
- **Impact:** Store-policy and platform-API breakage risk (Android/iOS SDK bumps). No upstream fixes for the storage layer. Sensitive data ends up in device logs.
- **Fix:**
  - Migrate `hive` → `hive_ce` (a drop-in fork) and drop `dartz` (use sealed classes or `fpdart`).
  - Bump the plugins in one planned sprint with `flutter pub upgrade --major-versions`.
  - Gate Chucker and `LogInterceptor` behind `kDebugMode`.
  - Add `flutter analyze` and `flutter pub outdated` to CI.
- **Effort:** M

### DEP-08 Backend npm toolchain (Vite 5) is vulnerable and only serves a debug page
- **Severity:** Medium
- **Location:** `Website/Backend/package.json:7-15`; `Website/Backend/package-lock.json`
- **Problem:** `npm audit --package-lock-only` reports 12 vulnerabilities (9 high, 3 moderate). These include `vite` 5.4.21 (the fix needs a major bump, to 8.x), `axios` 1.13.6, `ws`, `socket.io-parser`, `postcss` and `nanoid`. The bundle is used only by `resources/js` for the welcome and `/reverb-test` pages, and the deploy never builds it. As a result `/` returns 500 when `public/build/manifest.json` is missing; this was reproduced in the test run.
- **Evidence:** `{'moderate': 3, 'high': 9, 'critical': 0, 'total': 12}`. `vite <=6.4.3 … fix: vite@8.3.8 (major)`.
- **Impact:** Mostly developer-machine exposure. It is also a second, divergent JS toolchain to maintain.
- **Fix:** If the Blade debug pages are dropped (OPS-04), remove `package.json`, `vite.config.js` and `resources/js` from the backend entirely. Otherwise bump Vite and `laravel-vite-plugin` and build in CI.
- **Effort:** S

### DEP-09 Licensing: the product declares itself MIT; no LICENSE file
- **Severity:** Low
- **Location:** `Website/Backend/composer.json:6`; repository root (no LICENSE file)
- **Problem:**
  - The backend `composer.json` says `"license": "MIT"`, inherited from the Laravel skeleton. That is almost certainly wrong for a commercial CAFM product.
  - No LICENSE or NOTICE file exists anywhere. `Website/Frontend/package.json` and `pubspec.yaml` correctly mark the packages private (`"private": true`, `publish_to: 'none'`).
  - Third-party licences are fine. Composer, including dev, has 145 packages: MIT 104, BSD-3 32, Apache-2.0 4, BSD-2 2, ISC 1.
  - `nette/utils` and `nette/schema` are tri-licensed `BSD-3-Clause OR GPL-2.0-only OR GPL-3.0-only`. Choose BSD-3; no copyleft obligation follows.
  - In npm, the only unusual licences are `CC-BY-4.0` (caniuse-lite data), `Python-2.0` (argparse) and `Unlicense`, all permissive. `xmlhttprequest-ssl` has no lockfile licence field, but the registry shows MIT in the legacy `licenses` field.
  - No GPL or AGPL-only packages.
- **Evidence:** `composer licenses` → root `laravel/laravel ['MIT']`. Lockfile scans list counts per licence as above.
- **Impact:** Legal ambiguity if code or packages are shared with customers or published. It also weakens IP claims.
- **Fix:** Set `"license": "proprietary"` and add a root `LICENSE` or copyright notice. Generate a third-party notices file (`composer licenses`, `npx license-checker`, `flutter pub deps` / `dart pub` licence tools) for distribution, especially for the mobile app's About screen.
- **Effort:** S

### DEP-10 `simplesoftwareio/simple-qrcode` is effectively unmaintained
- **Severity:** Low
- **Location:** `Website/Backend/composer.json:17`
- **Problem:** v4.2.0 is the latest and only release since 2021-02-08. It pins `bacon/bacon-qr-code ^2.0` (locked 2.0.8, from 2022). The README also says the server needs `php8.2-imagick`, but that is not declared as `ext-imagick` and the CI image does not install it (`Website/Backend/README.md:79-82`).
- **Evidence:** Packagist: `simple-qrcode latest 4.2.0 2021-02-08`.
- **Impact:** Future PHP and Laravel upgrades may break QR generation with no upstream fix.
- **Fix:** Use `bacon/bacon-qr-code` v3 directly (or `endroid/qr-code`). Declare `ext-imagick` (or `ext-gd`) in `require`.
- **Effort:** S

## Findings — Repo Hygiene & Docs

### HYG-01 READMEs are framework templates; no root README; docs are stale or inaccurate
- **Severity:** Medium
- **Location:** repository root (no README); `Website/Frontend/README.md:1-75`; `Mobile App/tameer_client/README.md:1-16`; `Website/Backend/README.md:1-8`, `:20-76`, `:10`, `:79-82`; `Website/Backend/docs/reverb.md:12`, `:116`, `:156`
- **Problem:**
  - The Frontend README is the unmodified "React + TypeScript + Vite" template.
  - The mobile README is "A new Flutter project."
  - The Backend README is mostly the Laravel marketing text (sponsors, Taylor Otwell's security email) and calls the product "Hemaiah".
  - Nothing explains the monorepo layout, local setup across the three apps, required services (MySQL, Redis, Reverb, Horizon, cron, Firebase), environments, or deploy and release procedure.
  - `docs/reverb.md` says the React SPA is a "separate repository", promotes the unauthenticated `GET /api/v1/test-reverb`, and claims workers "auto‑restart on crash or deploy".
- **Evidence:** `Website/Frontend/README.md:1` `# React + TypeScript + Vite`. `Mobile App/tameer_client/README.md:3` `A new Flutter project.`
- **Impact:** Onboarding depends on tribal knowledge. The inaccurate docs encourage unsafe operations.
- **Fix:**
  - Write a root `README.md` covering the architecture, folder map, prerequisites, quick-start per app, environments, CI/CD and where the docs live.
  - Replace each template README with real setup, run, test and release steps.
  - Add `docs/operations.md` covering Supervisor/Horizon, Reverb, cron, backups and rollback.
  - Settle on one product name.
- **Effort:** M

### HYG-02 Formatting and lint configs exist but nothing enforces them
- **Severity:** Medium
- **Location:** `Website/Backend/pint.json`; `Website/Backend/composer.json:60-62`; `Website/Frontend/eslint.config.js:22-25`; `Mobile App/tameer_client/analysis_options.yaml`; `Website/Backend/bitbucket-pipelines.yml`
- **Problem:**
  - `vendor/bin/pint --test` fails on **57 of ~634 PHP files**: 16 migrations, 8 imports, 8 HTTP, 6 enums and others. The main fixers are `not_operator_with_successor_space`, `unary_operator_spaces`, `single_blank_line_at_eof` and `ordered_imports`.
  - ESLint disables `no-explicit-any` and `no-unused-vars` and is never run in CI.
  - `analysis_options.yaml` only includes `flutter_lints` 3 with no custom rules.
  - There is no pre-commit hook (husky/lefthook/CaptainHook), no PHPStan/Larastan, and no `.editorconfig` outside Backend.
- **Evidence:** `pint --test --format=json` → `files needing fixes: 57`.
- **Impact:** Style drift and noisy diffs. Real defects (unused vars, `any`, type errors) go uncaught.
- **Fix:**
  - Run `composer format` once and commit.
  - Add CI steps: `pint --test`, Larastan level 5+, `npm run lint && tsc -b`, `flutter analyze`.
  - Re-enable the two ESLint rules as warnings and then errors.
  - Add lefthook for local pre-commit.
- **Effort:** S–M

### HYG-03 Committed generated artifacts
- **Severity:** Low
- **Location:** `Website/Frontend/bundle-analysis.html`; `Website/Backend/docs/api/openapi.json` + `Website/Backend/public/api-docs/openapi.json`
- **Problem:**
  - `bundle-analysis.html` is a 1.6 MB "Rollup Visualizer" output and the largest blob in history. Its generator is not wired into `vite.config.ts`, so it is stale.
  - The OpenAPI spec is committed twice as identical 1.2 MB files, both written by `scripts/generate-api-docs.php:29-30`.
- **Evidence:** `git rev-list --objects --all | … | tail` → `1618183 Website/Frontend/bundle-analysis.html`, `1235336 Website/Backend/docs/api/openapi.json`. `cmp` says they are identical.
- **Impact:** Repo bloat, stale or misleading data, and noisy diffs on every docs regeneration.
- **Fix:**
  - Delete `bundle-analysis.html` and add it (or `stats.html`) to the Frontend `.gitignore`. Generate it on demand with an `analyze` script.
  - Keep one spec (`docs/api/openapi.json`) and copy it to `public/` at build or deploy time, or serve it through a route.
  - History is small (3.59 MiB pack), so no rewrite is needed.
- **Effort:** S

### HYG-04 `.gitignore` gaps and oddities
- **Severity:** Low
- **Location:** `.gitignore:1-22`; `Website/Frontend/.gitignore:28`; `Website/Backend/.gitignore:5-9`, `:22-24`
- **Problem:**
  - The root `.gitignore` has no `*.log`, `.idea/`, `.vscode/`, `coverage/` or `.phpunit.cache/`.
  - Its `build/` and `dist/` patterns apply at any depth, which can hide legitimate source folders.
  - The Frontend `.gitignore` contains a personal entry (`server_upload.hazem`) and no `coverage/`.
  - The Backend `.gitignore` ignores entire `/storage/app`, `/storage/framework` and `/storage/logs` while tracking the nested `.gitignore` files. `git ls-files -i -c --exclude-standard` lists 9 tracked-but-ignored files. It works, but it is non-standard.
  - The Horizon lines are the serious case; see OPS-03.
- **Evidence:** `git ls-files -i -c --exclude-standard` → 9 `storage/**/.gitignore` files.
- **Impact:** Editor files, logs and coverage output can be committed. Future mistakes like OPS-03 are easy to make.
- **Fix:** Add the common patterns at the root. Anchor `build/` and `dist/` per app. Drop personal entries. Restore Laravel's default storage ignore pattern. Remove the Horizon lines.
- **Effort:** S

### HYG-05 Stray scripts and docs at app roots
- **Severity:** Low
- **Location:** `Website/Backend/scripts/test_streaming_xlsx.php:1-43`; `Website/Backend/PPM_WORK_ORDER_ASSIGNMENT_API_EXAMPLES.md`; `Website/Backend/.cursor/rules.md`; `Website/Backend/postman/*.json`
- **Problem:**
  - `test_streaming_xlsx.php` is a manual smoke test. It defines its own `storage_path()` shim and writes to `storage/app/temp`. It should be a PHPUnit test.
  - A 415-line API example markdown file sits at the backend root instead of `docs/`.
  - The editor-specific AI rules live inside the backend app.
- **Evidence:** `scripts/test_streaming_xlsx.php:5-9` redefines `storage_path`.
- **Impact:** Clutter, and a test that never runs.
- **Fix:** Convert the script to `tests/Unit/MultiSheetStreamingXlsxWriterTest.php`. Move the examples to `docs/api/`. Move the Postman collections to `docs/postman/`. Decide whether `.cursor/` belongs at the repo root.
- **Effort:** S

### HYG-06 Directory names with spaces and mixed case
- **Severity:** Low
- **Location:** `Mobile App/`, `Website/Backend`, `Website/Frontend`
- **Problem:** `Mobile App` contains a space, and top-level folders use mixed case. Every CI script, Bitbucket `changesets` glob and shell loop has to quote these paths, and unquoted `xargs` or `for f in $(…)` patterns break on them.
- **Evidence:** `git ls-files | head` → `Mobile App/tameer_client/...`.
- **Impact:** CI and scripting friction and subtle path bugs.
- **Fix:** Rename to `apps/backend`, `apps/web` and `apps/mobile` (or `backend/`, `web/`, `mobile/`) with `git mv` before CI is built around the current names.
- **Effort:** S

## Test run results

- **Environment:** PHP 8.3.6 CLI, Composer 2.8.12. No MySQL or MariaDB server was available; installing MariaDB was not permitted in this session. Redis binaries are present, but no server is running.
- **Install:**
  - `composer install --no-interaction` in `Website/Backend` **failed** at `nette/utils`: "reference is not a tree" (DEP-04). Dist downloads via the GitHub API were refused in this sandbox, so Composer fell back to git sources.
  - The run left a partial, gitignored `Website/Backend/vendor/` with no autoloader. It was deleted after the review.
  - To get further without touching tracked files, the tracked backend files were copied to a scratch directory. There, `composer update nette/utils nette/schema` was run, giving v4.1.6 and v1.4.0. All tests below ran in that copy.
- **Run 1 (as committed; SQLite override `DB_CONNECTION=sqlite DB_DATABASE=:memory:` plus `APP_KEY` from env, no `.env`):**
  - `Tests: 122, Assertions: 1, Errors: 121`.
  - All 121 errors: `Class "App\Providers\HorizonServiceProvider" not found`.
  - Only `Tests\Unit\ExampleTest` passed.
- **Run 2 (scratch copy plus a stub `HorizonServiceProvider` equivalent to the `horizon:install` stub; same env):**
  - `Tests: 122, Assertions: 14, Errors: 110, Failures: 1`, so **11 passed**.
  - Passed: all non-DB unit tests, namely `Unit\ExampleTest`, `Unit\MediaServiceEnsureTmpTest`, `Unit\Services\PpmPlanNextDueFromStartDateTest` (8 cases, including data sets) and `Unit\WorkOrderPhotoAttachmentServiceTest`.
  - 110 errors: every `RefreshDatabase` test fails during migration with `BadMethodCallException: SQLite doesn't support dropping foreign keys` at `database/migrations/2026_02_11_000000_drop_site_id_from_asset_categories_table.php:13`. Later migrations also use MySQL-only raw SQL.
  - 1 failure: `Feature\ExampleTest` gets a 500 because of "Vite manifest not found at …/public/build/manifest.json".
  - The `markTestSkipped` in `GeneratePpmWorkOrdersCommandTest` was never reached.
- **Conclusion:** The 110 DB-backed tests' real pass/fail state is **unknown** and needs a MySQL 8 run. The suite cannot run green on a clean checkout under any configuration available today.
- **Frontend:** No test runner or tests exist; nothing to run.
- **Mobile:** The Flutter SDK is not installed. Static review shows `test/widget_test.dart` is the counter template and would fail (TEST-06).

## Needs confirmation

- **Production queue driver and worker setup.** `.env.example` uses `QUEUE_CONNECTION=sync`, but Horizon is registered and the docs recommend Redis workers. Whether production runs Horizon, `queue:work` or `sync` changes how severe OPS-05 is, and whether 3600 s exports run inside HTTP requests.
- **Production's `HorizonServiceProvider` copy and its `viewHorizon` gate.** It is untracked, so its contents could not be reviewed. If the gate is permissive, `/horizon` exposes job payloads.
- **Whether `public/build` exists on the production server.** The deploy never runs `npm run build` for the backend. If it is absent, `GET /` and `/reverb-test` return 500 in production, as reproduced in tests.
- **Whether the authoritative CI is a separate backend-only Bitbucket repo.** If so, OPS-13 does not currently bite, but it will on any move to this monorepo.
- **Whether a GitHub zipball dist install of the withdrawn `nette/*` commits still succeeds in a normal environment** (DEP-04). It could not be tested here because the GitHub API was refused.
- **Exploitability of the PhpSpreadsheet XXE bypasses (CVE-2026-108357/108358) through the import endpoints**, given PHP 8's libxml defaults. Hand to the security reviewer.
- **Whether `chucker_flutter` records traffic in release builds**, which depends on its `showOnRelease` default. `LogInterceptor` body logging is unconditional (verified).
- **Out of my scope but observed, for the security reviewer:** `Mobile App/tameer_client/lib/main.dart:40-46` and `:62` install a global `HttpOverrides` with `badCertificateCallback = (...) => true`. That disables TLS certificate validation for all app traffic, including in release builds.

## Commands run

| Command | Result |
|---|---|
| `git status`; `git log --oneline` | Clean tree, 3 commits |
| `git ls-files` (with filters for counts, hygiene, ignored files) | 1529 tracked files; no logs, IDE, `.env` or build dirs tracked; 9 tracked-but-ignored `storage/**/.gitignore` |
| `git ls-files -i -c --exclude-standard`; `git check-ignore -v` on the Horizon files | Horizon provider and config are ignored by `Website/Backend/.gitignore:23-24` |
| `git count-objects -vH` | size-pack 3.59 MiB |
| `git rev-list --objects --all \| git cat-file --batch-check … \| sort -k3 -n \| tail -20` | Largest blob is `bundle-analysis.html` at 1.6 MB, then `openapi.json` at 1.2 MB |
| `COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction` (in `Website/Backend`) | Failed: `nette/utils` locked commit not in upstream repo; partial `vendor/` left (gitignored) |
| Copy of tracked backend files to scratch → `composer update nette/utils`, then `composer update 'nette/*'` | Install completed; `artisan package:discover` failed: HorizonServiceProvider not found |
| `vendor/bin/phpunit` (scratch copy, env `DB_CONNECTION=sqlite DB_DATABASE=:memory: APP_KEY=…`) | 122 tests, 121 errors (Horizon class missing) |
| Same, with a stub provider in the scratch copy | 122 tests: 11 pass, 110 errors (SQLite migration), 1 failure (Vite manifest) |
| `vendor/bin/phpunit --testdox` (scratch copy) | Confirmed the 11 passing tests |
| `composer audit --locked --format=json` (in `Website/Backend`, reads the lock only) | 71 advisories across 15 packages: 2 critical, 24 high |
| `composer outdated --direct` (scratch copy) | Framework 10.50.0 vs 13.43.0; sanctum 3→4; phpspreadsheet 5.4→5.12; others listed in DEP-01 and DEP-02 |
| `composer licenses --format=json` (with and without `--no-dev`) | 145 packages, all permissive; `nette/*` tri-licensed with a BSD option |
| `vendor/bin/pint --test --format=json` (scratch copy) | 57 files need fixes |
| `npm audit --package-lock-only` (`Website/Frontend`) | 31 vulnerabilities: 2 critical, 19 high, 8 moderate, 2 low |
| `npm audit --package-lock-only` (`Website/Backend`) | 12 vulnerabilities: 9 high, 3 moderate |
| `npm view <pkg> version` for each frontend direct dependency | Latest versions recorded (e.g. react-router 8.5.2 vs react-router-dom 7.18.6) |
| Python scan of both `package-lock.json` licence fields | All permissive; `xmlhttprequest-ssl` licence via the legacy field (MIT, confirmed with `npm view`) |
| `curl https://pub.dev/api/packages/<pkg>` for 28 Flutter packages | Latest versions and publish dates (hive 2022, dartz 2021, …) |
| `curl https://endoflife.date/api/{laravel,php}.json` | Laravel 10 EOL 2025-02-04; PHP 8.2 EOL 2026-12-31 |
| `curl https://repo.packagist.org/p2/<pkg>.json` (nette/utils, nette/schema, simple-qrcode, framework, sanctum, horizon, reverb) | Withdrawn nette tags confirmed; latest versions recorded |
| grep/rg over `tests/`, `app/`, `routes/`, `config/`, `database/migrations`, Frontend `src/`, mobile `lib/` | Evidence cited in the findings |
| `apt-get install mariadb-server` | Not permitted in this session (denied); not retried |
| Final `git status` | Clean: no tracked changes; no `.env` was created |
