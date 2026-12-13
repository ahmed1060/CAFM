# Phase 1: work log

Shared log for Phase 1 on branch `v2-phase1`. Arafa (Ahmed Hossam) works on it with Codex. **Read this file before starting anything**, so no task is done twice. The rules are in `AGENTS.md`.

## Rules

- **Before you start a task,** put your name and the date next to it in "Who is on what", and commit that change first (`P1-xx: start`).
- **When you finish a task:**
  - add a line to the log (newest at the top)
  - tick the task in `PHASE-1.md`
  - tick the closed finding IDs in `docs/review/12-fix-plan-addendum.md` section 6 or `PROJECT_REVIEW.md`
  - free the task in "Who is on what"
- Every log line says:
  - the date
  - who (Codex, or Arafa)
  - the task
  - what changed, and the files touched
  - the tests added
  - the backend suite result against `test-baseline.md`
  - a **V7 overlap** note if a file shared with `v7-industrial` was edited
  - what's left
- Commits made by Codex appear under the owner's git identity. Their subjects start with `P1-xx:`.
- Questions go in "Questions for the owner". The task stays claimed until the owner answers in `DECISIONS.md` or here.

## Who is on what

| Task | Who | Since |
|---|---|---|
| P1-09 | Codex | 2026-12-13 |

## Questions for the owner

| Date | Task | Question | Answer |
|---|---|---|---|
| 2026-12-10 | P1-07 | P1-07 calls for a cross-company department validation test, but `departments` currently has no company owner. P1-19 describes active departments as global for now, and P1-30 adds and backfills `departments.company_id`. May P1-07 validate department activity and soft deletion now and leave the company filter and its regression test to P1-30? | Owner approved on 2026-12-10. |
| 2026-12-10 | P1-05 | Mobile signup offered Technician and Client User. Should self-registration become client-only? | Owner confirmed client-only self-registration on 2026-12-10. Technicians are created through staff user management. |

## Log

| Date | Who | Task | What | Files | Tests | Suite vs baseline | V7 overlap | Left |
|---|---|---|---|---|---|---|---|---|
| 2026-12-13 | Codex | P1-08 | Closed INT-01. Empty site scopes return no records. PPM plan totals use the list's site scope. Admin onboarding keeps the selected company, and site creation enrolls its admins. Existing admins with site records in one company are enrolled using that affiliation. | `HandlesSiteScoping.php`, `PpmPlanController.php`, `PpmPlanService.php`, `SiteService.php`, `UserService.php`, `User.php`, the `users.company_id` migration, review tracking and the Stage 1 checklist. | Four cases in `SiteScopingTest.php` cover the 12 lists, PPM totals, first and later site enrollment, and reassignment to a company with no sites. | PHP 8.2.36 and MySQL 8.0.46. 160 tests and 661 assertions. All 23 non-passing results match the baseline. Migration rollback and reapply passed. Pint reports 57 existing style issues. Composer audit reports 119 advisories in 17 packages with the same lockfile. | — | An existing admin with no recorded site affiliation needs their company confirmed and saved. Stage 1 continues with P1-09. |
| 2026-12-10 | Codex | P1-07 | Added `ActiveExists` rules and applied them to signup, site managers, user writes, corrective work orders and single and bulk PPM assignment. References must be active and undeleted, with site or company scope where ownership exists. Bulk PPM reports ineligible technicians per order. | `ActiveExists.php`, the signup, site, user and work-order FormRequests, `WorkOrderService.php`, review tracking and the Stage 1 checklist. | Nine regression cases in `ActiveReferenceValidationTest.php` and `OpenPpmBulkActionTest.php` cover invalid references, valid references, site membership and mixed-site bulk results. | PHP 8.2.36 and MySQL 8.0.46, 156 tests and 614 assertions. All 23 non-passing results match the baseline. Pint reports the existing 57 style issues. Composer audit reports 98 advisories in 16 unchanged packages. | — | The owner approved leaving department company validation and its tenant regression test to P1-30. The remaining reference checks follow in P1-10 and P1-33. P1-08 is next. |
| 2026-12-10 | Codex | P1-06 | Blocked development commands and demo/debug seeders in production, including direct seeder runs with `--force`. Development super admins use a supplied email and receive a generated temporary password once. Demo account seeders and the user factory generate passwords. | `SeedSuperAdmin.php`, `SeedSampleCorrectiveWorkOrders.php`, `database/seeders/`, `UserFactory.php`, the Stage 1 checklist and review tracking. | `DevSeedingTest.php` covers production refusal, distinct generated passwords, hashed storage and repeat runs. All 12 cases failed before the fix and passed after. | PHP 8.2.36 and MySQL 8.0.46. 147 tests, 554 assertions. All 23 non-passing results match the baseline. Full Pint reports the same 57 style issues. Composer audit reports 98 advisories in 16 unchanged packages. | — | The Stage 1 checklist records how to change the temporary password via Settings on first sign-in. V2 production account provisioning remains a release step. P1-07 is next. |
| 2026-12-10 | Codex | P1-05 | Public registration always creates an inactive `client_user`. The mobile signup form no longer offers a role choice. The API ignores role fields sent by older builds. Pending registrations notify active super admins and site members with `users.activate`. | `RegisterRequest.php`, `AuthService.php`, mobile signup screens, DTO and role picker, API docs, Stage 1 checklist, task list, log and review tracking. | `SelfRegistrationTest.php` covers omitted roles, legacy technician and privileged role fields, and approver eligibility. `client_signup_test.dart` verifies submission with a selected site and no role. All five regression cases failed before the fix and passed after. | PHP 8.2.36 and MySQL 8.0.46, 135 tests, 518 assertions. All 23 non-passing results match the baseline. The three changed backend application and test files pass Pint. Full Pint reports 57 existing style issues and Composer audit reports 98 advisories in 16 unchanged packages. Flutter 3.35.7 reports 13 passing tests and the same two existing failures in `request_list_refresh_test.dart` and `widget_test.dart`. Flutter analyzer reports 503 existing issues, down from 510. | — | Stage 1 dev-server checks are recorded. P1-06 is next. |
| 2026-12-10 | Codex | P1-04 | Removed the two unauthenticated API debug routes (BE-02, SEC-16, OPS-04, API-21) and their published API entries. | `routes/api/v1/api.php`, `RemovedDebugRoutesTest.php`, API docs and generator, Reverb guide, Stage 1 checklist, task list, log and review tracking. | Both regression cases failed on route registration before the fix and returned HTTP 404 after it. | PHP 8.2.36 and MySQL 8.0.46, 131 tests, 499 assertions. All 23 non-passing results match the baseline. The new test passes Pint. Full Pint still reports 57 style issues and Composer audit reports 98 advisories in 16 unchanged packages. | `routes/api/v1/api.php` | The separate Reverb web test page cited by SEC-16 and OPS-04 is outside P1-04's API scope. Stage 0 manual checks are deferred by the owner. P1-05 is next. |
| 2026-12-10 | Codex | P1-03 | Closed DB-10. Reseeding adds missing default grants and preserves custom grants. Added `seed:roles --reset` for an explicit reset and `RolePermissions::grant/revoke` for targeted migrations. Prepared the Stage 0 deploy, rollback and smoke-test instructions. | `RolePermissionSeeder.php`, `SeedRoles.php`, `RolePermissions.php`, `RolePermissionSeederTest.php`, Stage 0 checklist, task list, log and review tracking. | Four cases cover repeated additive seeding, the fresh role matrix, explicit reset and idempotent web-guard grant/revoke. The custom grant was lost before the fix. | PHP 8.2.36 and MySQL 8.0.46, 129 tests, 495 assertions, 15 failures, 7 errors and 1 skipped. All 23 non-passing results match the baseline. All changed PHP files pass Pint. Full Pint reports 57 existing style issues. Composer audit reports 98 advisories in 16 unchanged packages. | — | Stage 0 ready for the dev-server test. The owner records the sign-off before Stage 1. P1-18 will ship the first migration using the helper. |
| 2026-12-10 | Codex | P1-02 | Added GitHub Actions for backend, frontend and mobile pull-request checks. Backend CI uploads JUnit and rejects new results outside the baseline. Fixed four case-sensitive web imports and removed six identical copies. | `.github/workflows/ci.yml`, `scripts/ci/compare-baseline.php`, frontend theme and sidebar imports and duplicates, Stage 0 checks, task list, log and review checklist. | Linux type-check reproduced five missing-module errors before the fix. Node 22 clean install, type-check and build passed after it. The baseline script accepted the full known report and rejected a temporary failing PHPUnit test and a missing report. Workflow passed actionlint. Flutter has no local SDK in this Cloud environment. | PHP 8.2.36 and MySQL 8.0.46, 125 tests, 477 assertions, 15 F / 7 E / 1 S. All 23 non-passing results match the baseline. Pint reports 57 existing style issues, Composer audit reports 98 advisories in 16 packages, and ESLint reports 51 errors and 33 warnings. | — | Stage 0 continues with P1-03. V2 deployment CI is P1-37. |
| 2026-12-10 | Codex | P1-01 | Added Horizon's default configuration and a provider that requires a super-admin web session in every environment. Updated `nette/schema` to 1.4.0 and `nette/utils` to 4.1.6 and removed the setup workarounds. A fresh clone with the task changes passed `composer install`, `php artisan about` and Composer platform checks. | Backend `.gitignore`, `composer.lock`, `app/Providers/HorizonServiceProvider.php`, `config/horizon.php` and the two feature tests. Updated the setup guide, Stage 0 checks, baseline, task list, log and review checklist. | `ExampleTest` now passes without a Vite manifest. `HorizonAuthorizationTest` checks the dashboard as a guest, company admin and super admin in the local environment. Both tests failed before their fixes and passed after. | MySQL 8.0.46, 125 tests, 477 assertions, 15 F / 7 E / 1 S. Removed `Feature\ExampleTest` from the baseline. The remaining non-passing cases match exactly. Changed PHP files pass Pint. Full Pint reports 57 existing style issues, and Composer audit reports 98 advisories in 16 unchanged dependencies. | — | The CI portion of TEST-01 remains for P1-02. |
| 2026-12-10 | Codex | P1-00 | Confirmed the Cloud runtime (PHP 8.2.36, imagick 3.7.0, MySQL 8.0.46, Composer 2.11.3, Node 24.22.3, npm 11.19.1). Composer platform requirements passed with installed lockfile dependencies (`nette/utils` 4.1.2, `nette/schema` 1.3.4) and local Horizon stubs. Added a pre-migration guard for `_test` databases and created the stage check template. | `tests/TestCase.php`, `tests/Unit/TestDatabaseGuardTest.php`, `tests/Fixtures/RefreshDatabaseProbeTest.php` under `Website/Backend`, `docs/v2/DEV-SERVER-TEST.md`, `docs/v2/test-baseline.md`, `docs/v2/PHASE-1.md`, this log and `PROJECT_REVIEW.md` | Two guard cases cover `DB_DATABASE=tameer` and a connection URL that selects `tameer`. Both failed before the fix and passed after. Skipped web/mobile manual checks because only the test bootstrap changed. | 124 tests, 474 assertions, 16 F / 7 E / 1 S. The non-passing tests match the baseline exactly. Changed PHP files pass Pint. Full Pint reports 57 existing style issues. The Composer audit request to Packagist received a proxy 403. | — | TEST-01's fresh-checkout and CI work remains for P1-01 and P1-02. |
| 2026-12-10 | Claude (review) | Setup | Rehearsed the Codex cloud setup on a fresh checkout of `v2-phase1` (PHP 8.2.36, MySQL 8.0.46). Fixed the setup script: switch `php` to 8.2, install Composer packages without scripts, fall back for the withdrawn `nette` releases without changing `composer.lock` (DEP-04), copy Horizon's stubs (BE-01). Baseline confirmed: 122 tests, 16 failures, 7 errors, 1 skipped, same list as expected. `CODEX-SETUP.md` now has step-by-step Codex instructions and one-task-per-Codex-task prompts. | docs only | — | 16 F / 7 E / 1 S (= baseline) | — | Codex: P1-00 |
| 2026-12-10 | Claude (review) | Setup | Owner decision: a dev-server test at the **end of each stage**. Added a gate after Stages 0–6 in `PHASE-1.md` (agent prepares the stage's deploy notes and checks, then stops; owner deploys, tests and signs off); P1-43 is now Stage 7's gate plus a full regression and a full upgrade rehearsal; "Stage sign-off" table added here; `AGENTS.md`, `DECISIONS.md` (P7), `CODEX-SETUP.md` and `BRANCHING.md` updated. | docs only | — | — | — | Codex: P1-00 |
| 2026-12-10 | Claude (review) | Setup | Owner changed P7: Phase 1 is developed and tested in **Codex cloud**, not local Docker; the owner tests on the development server only when Phase 1 is finished. P1-00 back to a cloud environment check, plus a `_test` database guard and a `DEV-SERVER-TEST.md` that every task adds checks to; new P1-43 (dev-server deploy steps, test and fixes); exit gate, `AGENTS.md` and `CODEX-SETUP.md` updated. | docs only | — | — | — | Codex: P1-00 in Codex cloud |
| 2026-12-10 | Claude (review) | Setup | Owner decision P7: Phase 1 is developed and tested locally in Docker on the owner's laptop; the development server isn't updated until Phase 1 is finished. P1-00 rewritten to build the Docker setup (`docker-compose.yml`, `docker/`, `.env.docker.example`, `LOCAL-DOCKER.md`) with a test-database guard; `AGENTS.md` and `CODEX-SETUP.md` updated. | docs only | — | — | — | Codex: P1-00 in the Codex CLI on the owner's laptop |
| 2026-12-10 | Claude (review) | Setup | Branch model recorded (owner): Phase 1 on `v2-phase1` merges into `main` first; Phase 2 (Moez, `v7-industrial`) merges after. Added `docs/v2/BRANCHING.md` and updated `AGENTS.md`, `DECISIONS.md` (P6), `PHASE-1.md` (exit gate) and `CODEX-SETUP.md`. | docs only | — | — | — | Owner: merge the review branch into `main`; create `v2-phase1`; Moez merges `main` into `v7-industrial` |
| 2026-12-10 | Claude (review) | Setup | Created `AGENTS.md`, `docs/v2/DECISIONS.md`, `PHASE-1.md`, this log, `test-baseline.md` (expected list) and `CODEX-SETUP.md` on `claude/serene-clarke-kgbolo`. Seeded roles already mirror production (26 Nov, R8 applied), and two tests were adjusted to match. | docs only | — | not run here (no MySQL) | — | Owner: branch setup (`CODEX-SETUP.md` step 1); then P1-00 |

## Stage sign-off

Filled in by the owner after each stage's dev-server test (decision P7). Codex starts the next stage only after "passed".

On 2026-12-10, the owner deferred the Stage 0 development-server checks to a later batch and allowed Stage 1 work to proceed. Stage 0 remains pending until the owner runs the checks and records the result.

| Stage | Ready for test (agent) | Deployed to dev server (owner) | Result (owner) |
|---|---|---|---|
| 0 Foundations | Stage 0 ready for the dev-server test (2026-12-10) | — | — |
| 1 Security | — | — | — |
| 2 Broken features and contracts | — | — | — |
| 3 Data integrity | — | — | — |
| 4 Departments | — | — | — |
| 5 Integrity sweep and notifications | — | — | — |
| 6 Safety net and V2 operations | — | — | — |
| 7 Enhancements and clean-up (P1-43) | — | — | — |

## Dev-server test results

Filled in by the owner during each stage gate and P1-43.

| Date | Stage | Check | Role and app | What happened | Screenshot | Fixed in |
|---|---|---|---|---|---|---|
| — | — | — | — | — | — | — |
