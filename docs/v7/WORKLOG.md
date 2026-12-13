# V7 / CAFM Industrial: work log

Shared log for the V7 work on branch `v7-industrial`. Two people work on it: **Moez** (with Claude) and **Arafa** (Ahmed Hossam). Read this file before starting anything, so no step is done twice.

## Rules

- **Before you start a step,** put your name next to it in "Who is on what" and push that change first.
- **When you finish a step,** add a line to the log (newest at the top), tick the step in the plan, and free it in "Who is on what".
- Every log line says: date, who, what was done, the commit(s), and what is left.
- Commits made by Moez's side are authored `Claude`; Arafa's are authored `Ahmed Hossam`. `git log` shows the same split.
- **Additive only:** new migrations and new files. An existing file is changed only when the step needs it, and the log names it. This keeps the merge with `main` (and any vendor fix) simple.
- **No client data in the repo.** V7's data goes in through the system's Excel templates on the server; it never goes into seeders, tests or docs.
- **Branches** (owner, 2026-12-10, `docs/v2/BRANCHING.md` and `docs/v2/DECISIONS.md` P6): merge `main` into this branch whenever `main` changes; optionally `v2-phase1` too, only at a Phase 1 stage boundary signed off in `docs/v2/PHASE-1-LOG.md`; never edit `v2-phase1`. This branch merges into `main` after Phase 1. Before building on code Phase 1 changes, check BRANCHING's "Where Phase 2 depends on Phase 1" table.
- **Database:** new migrations only, never edit one; every change is listed in `DATABASE.md` in the same commit. Permissions change only through migrations, never by re-running the role seeder.
- Work happens on each developer's own machine, **not on the test VM** (owner, 2026-12-09): see `LOCAL-SETUP.md`. Nothing from this branch goes to the live system.
- Before every push, run the backend tests; a change must not add a failure to `test-baseline.md`.

## Who is on what

| Step | Who | Since |
|---|---|---|
| S2 Machines on work orders (part 1 of 3 done; next: machine options, QR lookup, request form) | Moez / Claude | 2026-12-13 |

## Temporary until Phase 1 (V7-TEMP)

Some V7 items need something Arafa builds in Phase 1. The owner's decision (2026-12-13): build them now in a simple form, and mark each one so everyone knows it is temporary. In the code every such place carries a comment starting with **`V7-TEMP(P1-xx)`** (search the repo for `V7-TEMP`). When that Phase 1 task is merged into this branch, the item is switched to the Phase 1 version and its row moves to the log.

| Item (step) | Temporary form now | Becomes, after | Where |
|---|---|---|---|
| Asset status and maintenance dates follow work orders (S2) | A `WorkOrder` model observer calls `AssetMaintenanceState::refresh()` on every relevant change | The work-order state machine calls `refresh()` from its transitions; the observer goes (**P1-25**) | `app/Observers/Industrial/WorkOrderAssetObserver.php`, `AppServiceProvider` (one line), `app/Services/Industrial/AssetMaintenanceState.php` |

## Plan (V7 track)

Goal: V7's site visit in **January 2027**: their machines and facility assets in the system, PPM by running hours on the machines, calendar PPM on the facility assets, and spare parts. No sensors yet.

Scope decision (owner, 2026-12-09): build what V7 needs, in this order. Phase 2 items 2.A (shared reference data) and 2.B (one vocabulary per domain) wait until after the visit. Phase 1 (security and fixes) is skipped for now: this branch is for the demo on the VM, **not for live use by V7** until Phase 1 is done.

| ✓ | Step | What | Source in the review |
|---|---|---|---|
| [x] | **S0 Setup** | Branch `v7-industrial` from `claude/serene-clarke-kgbolo` (since 2026-12-13 it takes `main` in, per `docs/v2/BRANCHING.md`); this log; local PHP 8.2 + MySQL 8.0 to run migrations and tests before every push (`LOCAL-SETUP.md`), test baseline (`test-baseline.md`) | — |
| [x] | **S1 Asset Type** | `facility` / `industrial` on every asset (default `facility`, so nothing changes for existing assets). It decides which fields and screens show. Design first (`docs/v7/S1-asset-type.md`), reviewed by both, then code | Owner's concept, 2026-12-01 |
| [~] | **S2 Machines on work orders** | Asset status and maintenance dates derived from work orders; the machine on corrective requests (pick or scan, staff can correct) | 2.C (CLS-09, G11) |
| [ ] | **S3 Spare parts** | One `work_order_parts` table with a status (requested → approved → issued → used) for both work-order types | 2.D (CLS-10) |
| [ ] | **S4 Running-hours PPM** | Meter readings per machine; a PPM plan's trigger (calendar / running hours / whichever first); hours due per asset; the generator's hours branch; the reading recorded when a work order closes | Phase 3, operating-hours PPM |
| [ ] | **S5 Web screens** | Machine page with its counter, readings round for a line, plan form trigger, line dashboard | Plan of 2026-12-01 |
| [ ] | **S6 V7 data** | The Excel templates get the Asset Type and running-hours columns; V7's data filled from the System Data Pack and uploaded in the usual order (categories, assets, checklists, tasks, PPM plans) | — |
| [ ] | **S7 QA and demo** | Written test cases, a demo script, rehearsals on the VM | — |

Merge order (`docs/v2/BRANCHING.md`): `v2-phase1` → `main` first (Moez reviews); then `main` → this branch (Moez resolves); then this branch → `main` (Arafa reviews). Note: the review documents say `Mobile App/tameer_client/...`; it is now `Mobile App/...`.

## Log

| Date | Who | What | Commit | Left |
|---|---|---|---|---|
| 2026-12-13 | Moez / Claude | **S2 part 1: asset status and dates from work orders (CLS-09).** Owner approved Q1–Q4 as recommended and asked that Phase-1-dependent pieces be built simply now and marked temporary (`V7-TEMP`, table above). New: `App\Services\Industrial\AssetMaintenanceState` (Under Maintenance while a work order is In progress or On hold, back to Operational after; Offline and Critical never overwritten; last = latest completed PPM, next = earliest open PPM, overdue included; no PPM = typed dates kept; refuses Under Maintenance by hand, clearing it during active work, and typed dates once PPMs exist), `App\Observers\Industrial\WorkOrderAssetObserver` (**V7-TEMP(P1-25)**), command `assets:refresh-maintenance-state` (catch-up of existing data), 8 tests in `tests/Feature/Industrial/AssetMaintenanceStateTest.php`. Existing files changed: `AppServiceProvider` (one line), `AssetController` (guard on store and update; `scanQr` reads the dates through the same service, so the mobile QR screen now also shows an overdue PPM as next), `StepOne.tsx` (Under Maintenance not offered by hand). No migration. | (this commit) | S2 part 2 (options, lookup, request form), part 3 (machine scan per site); mobile after |
| 2026-12-13 | Moez / Claude | **Arafa's request (message of 2026-12-13).** (1) Removed his commit `ab5a471` (build files, APK, local publish config, crash logs, pushed here by mistake): branch reset to `dd1dc8b` and force-pushed with lease; nothing of ours was on top. (2) Merged `main` (PR #1: review, V2 plan, `AGENTS.md`, `CLAUDE.md`, `docs/v2/`, the mobile folder move); no conflicts. (3) Full suite on MySQL: 138 tests, 16 failures, 7 errors, 1 skipped; no new failure, `test_bulk_delete_open_ppms` now passes and left `test-baseline.md`. (4) Read `docs/v2/BRANCHING.md`, `DECISIONS.md`, `AGENTS.md`, `CLAUDE.md`; rules above updated. Added `DATABASE.md` (every DB change on this branch). `LOCAL-SETUP.md`: tests use `tameer_test` and only `DB_PORT` is set. | (this commit) | S2, against BRANCHING's dependency table |
| 2026-12-09 | Moez / Claude | **S1 web screens done.** New folder `Website/Frontend/src/dashboard/assets/industrial/`: `IndustrialFields` (Facility / Industrial switch and the industrial fields, after the Site field of the asset form), `industrialForm.ts` (shared zod fields, rules, defaults and payload for the Register modal and the Edit page), `IndustrialInfoCard` (details page: level, criticality, line, area, position, parent, machine, units and components), `ProductionLinesCard` (site Overview: list, add, edit, delete; delete disabled while a line has machines), `productionLines.api/hooks`, `industrial.types`. Existing files changed: `RegisterNewAssetModal`, `EditAsset`, `StepOne` (one line), `AssetDetails` (one card), `AssetsFilters` and `Assets` page (Asset Domain and line filters), `assetsQueries` (`useGetAssets` takes an optional `enabled`), `assets.types`, `sites/pages/siteDetails/Overview` (one card), `public/locales/{en,ar}/assets.json` (new `industrial` block). Checked in the browser on the local system: a machine saved through the form with its line, area, position and criticality; details page of a machine and of its unit; Industrial filter; adding a line. `tsc -b`: no new error (only the 6 old casing errors, FE-02). | (this commit) | — |
| 2026-12-09 | Moez / Claude | **S1 backend done.** Design approved by Moez (Q1–Q5 as recommended). New: migrations `production_lines` and the asset industrial fields (`asset_domain` default facility, `parent_id`, `industrial_level`, `production_line_id`, `line_area`, `line_position`, `criticality`); enums `AssetDomainEnum`, `IndustrialLevelEnum`, `AssetCriticalityEnum`; `ProductionLine` model, controller, requests, resource, routes `/production-lines`; `App\Services\Industrial\IndustrialAssetGuard` (all structure rules); 16 tests in `tests/Feature/Industrial`. Existing files changed: `Asset` model (fields, relations, log snapshot), `StoreAssetRequest`, `UpdateAssetRequest`, `AssetController` (guard on store/update/destroy, line filter, relations), `AssetResource` (new fields), `routes/api/v1/api.php` (one resource route). Full suite: no new failure against the baseline; imagick installed locally, which fixed 2 baseline errors. Migrations roll back and re-run cleanly. | (this commit) | S1 web screens |
| 2026-12-09 | Moez / Claude | **S1 design** written: `S1-asset-type.md` (asset domain facility/industrial, machine → unit → component, production lines per site, criticality). Five open questions (Q1–Q5) for Moez and Arafa. | (this commit) | Answers to Q1–Q5, then code |
| 2026-12-09 | Moez / Claude | **S0 done.** Local PHP 8.2.36, Composer, MySQL 8.0.46 on Moez's machine; all migrations run from an empty database; full test run on MySQL for the first time: baseline in `test-baseline.md`. How-to in `LOCAL-SETUP.md`. Work is local, not on the VM. | (this commit) | — |
| 2026-12-09 | Moez / Claude | Created `v7-industrial` from `claude/serene-clarke-kgbolo` (no merge from `main`: the owner wants the branch separate until the end). Added this log. | (this commit) | Local PHP/MySQL setup; S1 design |
