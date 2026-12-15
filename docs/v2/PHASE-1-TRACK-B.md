# Phase 1, Track B: guidelines for the `phase1-moez` branch

Phase 1 (`docs/v2/PHASE-1.md`, P1-15 … P1-43) is split into two tracks that run in parallel and are merged **once, at the end**.

| Track | Who | Branch | Owns |
|---|---|---|---|
| **A** | Arafa (Ahmed Hossam), with Codex | `v2-phase1` | The Laravel backend (`Website/Backend`), database, stage gates |
| **B** | You | `phase1-moez` (this branch) | Web app, mobile app, dependencies, CI, deploy and server config, Arabic validation |

**The one big rule:** this branch **never pulls or merges `v2-phase1`**. When both tracks are done, Arafa merges `phase1-moez` into `v2-phase1` (see "End merge" below). So you never wait for Track A, and Track A never waits for you. To make that work, every file has **one owner**, and where your client code needs something Track A builds, you code against the **contract** in this file.

Everything in `AGENTS.md` still applies (read it first), except where this file says otherwise for Track B: no production access, no client data, no secrets, every fix gets a test, one task at a time, small commits `P1-xx: <what>`, don't break the API for the apps in the field, keep `v7-industrial` overlaps minimal.

**Start point:** this branch starts at `v2-phase1` commit `e41cab9` (P1-14, PR #18, merged). Everything up to P1-14 is in it.

---

## 1. Your tasks, in order

Effort letters are from `PHASE-1.md` (S < ½ day, M ½–2 days, L > 2 days). "Client half" means: you do the web and mobile part of that task, Track A does the backend part.

| # | Task | What you do | Effort | Files you touch |
|---|---|---|---|---|
| 1 | **P1-15** Patch dependencies | `composer update …` exactly as in the task, `npm audit fix` (runtime), move devtools out of `dependencies`, make `composer audit` a failing CI step | S | `Website/Backend/composer.lock` (and `composer.json` only if needed), `Website/Frontend/package*.json`, `.github/workflows/ci.yml` |
| 2 | **P1-38** Server config as code | `deploy/nginx/`, `deploy/firewall/`, `deploy/mysql/`, `deploy/README.md`, `TrustProxies` for Cloudflare | S–M | `deploy/**`, `app/Http/Middleware/TrustProxies.php` |
| 3 | **P1-37** Deploy pipeline and ops (Track B part) | Deploy workflow (a **new** file, e.g. `.github/workflows/deploy.yml`, run after CI), `deploy/backup/` scripts, Horizon `default` + `exports` supervisors, rotating logs, `/health` route, error-tracking package and its config. **Not yours:** scheduler `onOneServer()`/`withoutOverlapping()` (Kernel), moving long jobs `->onQueue('exports')`, the `env()` call in `RouteServiceProvider`, the error-tracking line in `Exceptions/Handler.php`: Track A does these | M | `.github/workflows/deploy.yml`, `deploy/backup/**`, `config/horizon.php`, `config/logging.php`, new config file for error tracking, `routes/web.php` (only the `/health` route) |
| 4 | **P1-24** Arabic validation and language | `lang/ar/validation.php`, `Accept-Language` parsing in `ApiLanguage`, `fallback_locale` (ask the owner if Arabic must stay the default) | S | `lang/**`, `app/Http/Middleware/ApiLanguage.php`, `config/app.php` (locale keys only) |
| 5 | **P1-22** Web app fixes | Logout clears the query cache and Echo; lazy Echo; **permission names generated from `PermissionEnum`** (write a small generator script and commit its output; it will be re-run at the end merge); error boundaries; axios interceptor | M | `Website/Frontend/src/**` |
| 6 | **P1-16** Mobile TLS and logs | Delete `MyHttpOverrides`; no bodies, tokens or FCM payloads in release logs | S | `Mobile App/lib/main.dart`, logging code |
| 7 | **P1-20** Mobile request and sign-in fixes | All of it, on the mobile side. For "backend and app agree on inactive and no-site login outcomes", make the app follow what the backend returns **today**. Don't ask for a backend change | M | `Mobile App/**` |
| 8 | **P1-21** Mobile offline queue, logout and push | All mobile parts. API-18: the app uses the device-token endpoints that already exist; the backend clean-up of stale tokens is Track A's | M | `Mobile App/**` |
| 9 | **P1-23** Fields agree (client half) | Web and mobile send `notes`, `remarks` and the other names from plan 1.B; photo sync on edit; import dialogs accept `.xlsx,.xls` only; one password policy on both clients | M | `Website/Frontend/**`, `Mobile App/**` |
| 10 | **P1-18** client half | Roles screen groups for the new permissions; a required **Reason** field when a supervisor acts on behalf of a technician (contract C1) | S | web roles screens, web + mobile work-order action screens |
| 11 | **P1-19** client half | Web and mobile request forms load departments from `GET /departments/options` (contract C2) | S | request forms on both apps |
| 12 | **P1-31** client half | Both apps drop the hard-coded type and category lists, use the options endpoint, labels become **Department** and **Category**; web department settings: code, Soft/Hard class, active flag, categories, and which sites offer each department; reports and analytics group and filter by department (contract C3) | M–L | both apps |
| 13 | **P1-32** client half | Plan 1.D/section 3 W1–W3 and M1: PPM plan form gets **Department** (required) and **Category**; open PPMs get a Department column and filter; assign page fixed to the work order's department; mobile PPM entities show department (contract C4) | M | `src/dashboard/ppms/**`, `public/locales/{en,ar}/ppms.json`, mobile PPM entities and supervisor screens |
| 14 | **P1-35** client half | Plan 1.G steps 6–7: incident routes on both clients; mobile notification taps open the right screen (open PPM → PPM detail, incidents, users) (contract C5) | S | both apps |
| 15 | **P1-40** Web and mobile performance | All of it | S–M | both apps, `vite.config.*` |
| 16 | **P1-41** Accessibility and PHP 8.3 | Web a11y items; add PHP 8.3 to the CI matrix. If 8.3 breaks backend code, **don't fix backend files**: list the failures in your log; Track A fixes them after the merge | M | `Website/Frontend/**`, `.github/workflows/ci.yml` |
| 17 | **P1-42** Clean-up (client half) | Enum labels translated by id (web), Dart labels into the ARB files, dead web maps (`usersDepartmentMap`, …), a technician's "specialty" shows all their departments on both apps; make `npm run lint` blocking in CI once clean. **Not yours:** `pint --test` blocking (it reformats backend files; Track A does it after the merge) | S–M | both apps, `ci.yml` |
| 18 | **P1-36** Tests (client half) | Vitest + Testing Library with a first test per fixed web bug; real bloc and widget tests replacing the mobile counter test; make the mobile CI job blocking | M | `Website/Frontend/**` tests and config, `Mobile App/test/**`, `ci.yml` |

**Not yours (Track A, on `v2-phase1`):** P1-17, P1-25 … P1-30, P1-33, P1-34, P1-39, P1-43, and the backend half of P1-18, P1-19, P1-21 (API-18 clean-up), P1-23, P1-31, P1-32, P1-35, P1-36, P1-37 (the parts listed in task 3), P1-42.

## 2. File ownership

### You own (Track A doesn't edit these)

- `Website/Frontend/**`
- `Mobile App/**`
- `deploy/**`, `.github/workflows/**`
- `Website/Backend/composer.json`, `composer.lock`, `Website/Frontend/package.json`, `package-lock.json`
- `Website/Backend/lang/**`, `app/Http/Middleware/ApiLanguage.php`, `app/Http/Middleware/TrustProxies.php`
- `Website/Backend/config/app.php` (locale keys), `config/horizon.php`, `config/logging.php`, any **new** config file you add
- `Website/Backend/routes/web.php` (only to add `/health`)
- `Website/Backend/.env.example`
- Your own docs: `docs/v2/PHASE-1-TRACK-B.md`, `docs/v2/PHASE-1-LOG-B.md`, `docs/v2/DEV-SERVER-TEST-B.md`

### Track A owns (you don't edit these)

- Everything else under `Website/Backend/`: `app/**` (controllers, services, models, policies, requests, resources, exports, jobs, listeners, console commands, `Exceptions/Handler.php`, providers), `routes/api/**`, `routes/channels.php`, `app/Enums/PermissionEnum.php`, `app/Providers/*`, `app/Console/Kernel.php`, `config/cors.php`, `config/broadcasting.php`, `database/**` (migrations, factories, seeders), `tests/**`
- `docs/v2/PHASE-1.md`, `docs/v2/PHASE-1-LOG.md`, `docs/v2/DEV-SERVER-TEST.md`, `docs/v2/test-baseline.md`, `docs/v2/DECISIONS.md`, `PROJECT_REVIEW.md`, `docs/review/**`

### Shared-file rules

| File | Rule |
|---|---|
| `routes/api/v1/api.php` | Track A only. You add no API routes. If you think you need one, write it in your log under "Asks for Track A" and build the client against the contract |
| `PermissionEnum.php` | Track A only. Your generator script reads it; the generated web file is re-generated at the end merge |
| Migrations | You add none (no Track B task needs one). If one becomes unavoidable, use a time of `23xxxx` in the file name (`YYYY_MM_DD_23xxxx_…`) so it sorts after Track A's migrations of the same day, and it must not depend on any Track A table or column |
| Backend tests | Your backend changes (P1-24, `/health`) get tests in **new** files under `tests/Feature/TrackB/` |
| Translations | Web `public/locales/**` and mobile ARB files: yours. Backend `lang/**`: yours |
| `PHASE-1-LOG.md` | Don't edit. Log in `docs/v2/PHASE-1-LOG-B.md` with the same fields as `AGENTS.md` asks for (date, task, what changed, files, tests, suite result, V7 overlap, what's left, closed finding IDs) |
| `PHASE-1.md` ticks, finding ticks | Don't edit. List closed task and finding IDs in your log; Arafa ticks them at the end merge |
| `DEV-SERVER-TEST.md` | Don't edit. Put your manual checks and deploy notes in `docs/v2/DEV-SERVER-TEST-B.md`, under the same stage headings |
| `test-baseline.md` | Don't edit. If your work fixes or changes a baseline failure (P1-24 will fix the English-text ones), write it in your log |
| V7 overlap files | `public/locales/{en,ar}/assets.json` and `src/dashboard/assets/**` are also changed on `v7-industrial`: keep edits minimal and add a "V7 overlap" note |

## 3. Contracts with Track A

Your client code for tasks 10–14 talks to backend changes Track A builds on `v2-phase1`. Build against these shapes. Track A follows them; if Track A has to change one, it writes the change in `PHASE-1-LOG.md` under "Contract changes for Track B" and fixes the client side itself after the merge.

- **C1 (P1-18).** New permissions `work_orders.execute` and `work_orders.act_on_behalf` (plus the existing `work_orders.assign`). Work-order actions (start, hold, resume, complete, …) on a work order assigned to someone else take a `reason` string; without it the API answers 422 with `errors.reason`. A technician acting on someone else's work order gets 403.
- **C2 (P1-19).** `GET /api/v1/departments/options` (same auth as other dashboard routes, allowed for every role that can create a request) returns `{ data: [ { id, name, categories: [ { id, name } ] } ] }`: active departments of the user's company offered at the user's current site. A request sent with no department lands in Maintenance.
- **C3 (P1-31).** Each option also has `code` and `class` (`soft` or `hard`). Requests send `department_id` (required) and `department_category_id` (optional); `service_type` and `maintenance_category` are no longer sent by the new apps (the backend still accepts `service_type` from old app versions). Work-order resources return `department: { id, name, code, class }` and `department_category: { id, name } | null`. Department management uses the existing `departments` resource routes plus `code`, `class`, `is_active`, `categories[]`, `site_ids[]` fields.
- **C4 (P1-32).** PPM plan create/update take `department_id` (required) and `department_category_id` (optional). Plan and open-PPM resources return `department_id` and `department: { id, name }`. The PPM technician picker endpoint filters by the work order's department on the server.
- **C5 (P1-35).** Notification payloads keep today's `reference_kind`/reference fields; incidents and users get their own kinds so taps can route to them.
- **C6 (P1-39).** Every list endpoint is paginated with today's paginator format; `per_page` is capped at 100. Web tables and mobile lists must page instead of assuming one full page.

## 4. Things that can't be split cleanly

- **Contract drift.** Tasks 10–14 are coded against section 3 and can only be tested end to end after the end merge. Keep them behind the contract, and expect small fixes at the merge.
- **Permission names (P1-22).** Your generated list won't include the permissions Track A adds. Re-run the generator at the end merge.
- **Lock files (P1-15).** Track A runs its tests on the old `composer.lock`. After the merge, the full suite runs on your updated lock; a framework patch update can surface new failures.
- **PHP 8.3 (P1-41) and `pint --test` (P1-42).** Their backend fixes are Track A's, after the merge.
- **Stage gates (decision P7).** The plan has the owner test `v2-phase1` on the development server after each stage. Your work isn't on `v2-phase1` until the merge, so its dev-server checks (`DEV-SERVER-TEST-B.md`) run at the gate after the merge, unless Arafa chooses to merge `phase1-moez` into `v2-phase1` before an earlier gate (that merge only goes one way: you still never pull).

## 5. Working loop

1. Take the next task from section 1 (in order, unless Arafa says otherwise). Write "started" with the date in your log and commit it: `P1-xx: start`.
2. Read the task in `PHASE-1.md` and its findings in `docs/review/`. Confirm the problem still exists at the cited `file:line`.
3. Write the failing test, then the smallest fix. Stay inside the files you own.
4. Run the checks for what you touched (commands in `AGENTS.md`): `npm run lint`, `npx tsc -b`, `npm run build` for web; `flutter analyze`, `flutter test` for mobile; the backend suite on MySQL 8 when you touched backend files or lock files. Add no new lint or test failure.
5. Log it in `PHASE-1-LOG-B.md`, and add the manual checks and deploy notes to `DEV-SERVER-TEST-B.md`.
6. Commit `P1-xx: <what changed>` with the closed finding IDs in the body. Push to `phase1-moez`. Pull requests, if you use them, go **into `phase1-moez`**, never into `v2-phase1` or `main`.

## 6. End merge checklist (Arafa, when both tracks are done)

1. Both tracks: every task in section 1 and Track A's list is logged as done; CI green on both branches.
2. Merge `phase1-moez` into `v2-phase1` (a pull request `phase1-moez` → `v2-phase1`). Conflicts should be limited to section 4.
3. Re-run the permission-name generator from P1-22 and commit the result.
4. Check "Contract changes for Track B" in `PHASE-1-LOG.md` and fix the clients to match.
5. Do the Track A leftovers from section 4: PHP 8.3 fixes, `pint` reformat then make `pint --test` blocking, the error-tracking line in `Exceptions/Handler.php`, any env vars Track A listed for `.env.example`.
6. Copy `PHASE-1-LOG-B.md` entries into `PHASE-1-LOG.md`, `DEV-SERVER-TEST-B.md` into `DEV-SERVER-TEST.md`, apply baseline changes, tick tasks in `PHASE-1.md` and finding IDs in `docs/review/12-fix-plan-addendum.md` section 6 / `PROJECT_REVIEW.md`.
7. Full backend suite on MySQL 8, `flutter test`, web build and Vitest: green against the baseline.
8. Owner's dev-server test of everything Track B added (`DEV-SERVER-TEST-B.md` checks), then P1-43 as planned.
