# AGENTS.md: instructions for coding agents (Codex and others)

This file is read automatically by coding agents working in this repository. **Read all of it before doing anything**, then read the files listed under "Read first".

## The program in one paragraph

This repository is the CAFM system (brand Tameer / hemaiah): a Laravel 13 API (`Website/Backend`), a React 19 web dashboard (`Website/Frontend`) and a Flutter mobile app (`Mobile App/`). A full review (Nov–Dec 2026) produced findings and a plan to build **V2** in three phases:

1. **Phase 1: fix, enhance and stabilise.** This is your job.
2. Phase 2: prepare the system for the new modules.
3. Phase 3: build the new modules (running-hours PPM, warehouse).

The live system (**V1**) is run by an outside vendor from their own repository and keeps running unchanged until V2 is released. **You never touch V1 or any server.**

| Track | Who | Branch |
|---|---|---|
| Facility and general features | As assigned in `docs/HANDOVER.md` and `docs/WORK-SPLIT.md` | `facility-version` |
| Industrial module (running-hours PPM, spare parts) | As assigned in `docs/HANDOVER.md` and `docs/WORK-SPLIT.md` | `facility-industrial` |
| Development-server integration | Arafa merges and tests | `dev` |

**Branch rules:** `docs/v2/BRANCHING.md`. In short:

- Open pull requests into the version branch that owns the change. General changes go into `facility-version` first and reach `facility-industrial` from there.
- Bring one version at a time into `dev` for the development-server test. Arafa merges after green CI during the handover.
- `myclicx-version` and `main` are closed. Live and `production` changes require both Arafa and Moez.

## Read first (in this order)

0. `docs/STEPS.md`: the steps to the live release in order, where we are, and how every change is made.
00. **`docs/HANDOVER.md`: where we stopped on 29 Dec 2026 and what comes next, in order. Read it before anything else.** While its first table says Arafa with Codex holds the work, Codex takes **every** piece that is left, the ones under "Moez with Claude" too, and may work on the industrial line as that file says. Add its closing line at the end of each day.
0a. `docs/WORK-SPLIT.md`: the full description of every piece that is left (M, A and T), and when each one may start.
1. `docs/v2/DECISIONS.md`: every product and technical decision already taken. **Do not re-decide any of them.**
2. `docs/v2/PHASE-1.md`: the ordered Phase 1 task list (P1-00 … P1-43) with what each task closes, how to do it and when it is done.
3. `docs/v2/PHASE-1-LOG.md`: who is on what, and what has been done. Pick the next task from here.
3a. `docs/v2/BRANCHING.md`: the branch model, the merge order, and where Phase 2 depends on Phase 1.
3b. `docs/CONCEPT-CHANGES.md`: how the main concepts worked before, how they work now, and how to go back. Read the entry before you change a concept again.
4. For the task you pick: the findings it closes, in `docs/review/` (each finding ID such as `SEC-02` or `INT-01` has a full write-up with `file:line`, evidence and a fix). Useful indexes:
   - `PROJECT_REVIEW.md`: summary, scorecard, index of all 202 + 74 findings
   - `docs/review/12-fix-plan-addendum.md`: detailed design for workstreams 1.A–1.I, the PPM department design, the release checklist
   - `docs/review/13-roles-and-permissions.md`: production roles and permissions
   - `docs/review/15-production-findings.md`: production findings PROD-01…09
5. `Website/Backend/.cursor/rules.md`: the backend code conventions. They apply here too: thin controllers, logic in services, FormRequests for validation, resources only format, minimal and safe changes.

**Paths:** the review documents were written before the mobile app moved. `Mobile App/tameer_client/<path>` in the documents is now `Mobile App/<path>`.

## Non-negotiable rules

1. **No production access.** Never connect to, deploy to or change any server, database, Cloudflare, Firebase or vendor repository. Never add real hosts, IPs, passwords or keys to the repository. Server changes are delivered as files under `deploy/` for a human to apply.
2. **No client data in the repository.** No real names, emails, phone numbers or V7/Vitality data in seeders, tests, fixtures or docs. Use factories and obvious fake data.
3. **Secrets:** never commit `.env`, keys or tokens. Use `.env.example` with placeholders.
4. **Permissions change only through migrations.** Never re-run or rely on `RolePermissionSeeder` to change roles on an existing database (it overwrites roles customised on the Roles screen, DB-10) until P1-03 makes it non-destructive. Role lists in `app/Enums/PermissionEnum.php` mirror production (26 Nov 2026) and must stay in step with the migrations.
5. **Tests must not get worse.** Run the backend suite on **MySQL 8** before every commit (SQLite does not work: the migrations use MySQL-only SQL). A change must not add a failure to `docs/v2/test-baseline.md`. When a change fixes a baseline failure, remove it from the baseline file and say so in the log.
6. **Every fix gets a test** that fails before the fix and passes after: a feature test for backend behaviour, a widget or bloc test for Flutter, a Vitest test for the web once P1-36 adds Vitest.
7. **One task at a time, small commits.** Claim the task in `PHASE-1-LOG.md` first. Don't mix tasks in a commit. Don't refactor or reformat code the task doesn't need.
8. **Don't break the API for the apps in the field** unless the task says so. When a task changes a request or response shape, update the web and mobile callers in the same task, and note it in the log.
9. **Database changes are additive and reversible:** new migrations only (never edit an existing migration), a working `down()`, indexes on new foreign keys. History-bearing foreign keys use `restrictOnDelete`.
10. **Respect the Phase 2 branch.** Moez's branch (`facility-industrial`) changes some of the same files (see "Shared files" below). When a Phase 1 task edits one of them, keep the change minimal and add a "V7 overlap" note to the log entry. Phase 2 merges after Phase 1 and adapts to it, so Phase 1 never waits for Phase 2, but it should not rename or move shared code without a reason written in the log.

## Working loop for every task

Use `docs/HANDOVER.md` for the current piece and the version branches above for its pull request. The numbered Phase 1 steps below describe the completed Phase 1 track.

1. Read `PHASE-1-LOG.md`. Take the **lowest-numbered open task** whose dependencies are done, unless the owner named another one.
2. Put your name and date in "Who is on what" and commit that line first: `P1-xx: start`.
3. Read the task in `PHASE-1.md` and every finding it lists in `docs/review/`. Open the cited `file:line` and confirm the problem still exists. If it no longer exists, say so in the log and mark the finding "already fixed".
4. Write the failing test(s). Then make the smallest change that fixes the finding the way the plan describes.
5. Run the checks (commands below). The backend suite must show no new failure against the baseline.
6. Update the docs:
   - in `PHASE-1-LOG.md`, add a log line (newest at the top) with the date, task, what changed, files, tests added, the "V7 overlap" note if any, and what's left; free the task in "Who is on what"
   - in `docs/v2/DEV-SERVER-TEST.md`, in the current stage's section: add the manual checks for what this task changed (the role, the app (web or mobile), the steps and the expected result) and, under "Deploy notes", anything the deploy needs (a migration that changes existing data, a one-time command, a new environment variable, a worker or scheduler change). The owner tests by hand only on the development server at the stage gate (decision P7), so this is how nothing gets missed. Skip the checks only for tasks with nothing visible to test, and say so in the log. Use placeholders such as `<dev-api-host>`, never real hosts, IPs or passwords
   - in `docs/CONCEPT-CHANGES.md`, **when the change alters how an existing concept works** (a rule, a cycle, a status, who sees or does what, the meaning of a field): add or update its entry in the same pull request, with Before, Now, Why, Flow, Where and Going back
   - in `docs/CHANGES-SINCE-HANDOVER.md` (on `facility-industrial`), **when a user, an admin or the company would notice the change**: add or update its row (Was in the delivered code, Now, date, pull request, where). Check "Was" in the delivered code, commit `6e43505`; never write it from memory. A change merged into `facility-version` gets its row when it reaches `facility-industrial`
   - in `PHASE-1.md`, tick the task
   - in `docs/review/12-fix-plan-addendum.md` (section 6) or `PROJECT_REVIEW.md`, tick the finding IDs closed
7. Commit with the subject `P1-xx: <what changed>`, with the closed finding IDs in the body. Open or update the pull request into the applicable version branch.
8. **If that was the stage's last task, do its stage gate** (in `PHASE-1.md`): complete the stage's section of `DEV-SERVER-TEST.md`, write "Stage N ready for the dev-server test" in the log, and stop. Don't start the next stage until Arafa or Moez signs it under "Stage sign-off" in `PHASE-1-LOG.md` (decision P10); an agent never signs. When a stage's checks have passed on the development server, you may prepare a sign-off pull request for the signer ("How to sign" in the log), but never merge it, not even on a yes in chat: the signer's own press of Merge on GitHub is the signature. While you wait, fix only the problems the owner records for that stage (`Stage N fix: <what>`, each with a test).

## Stop and ask the owner (don't guess) when

- a fix needs a product decision that isn't in `docs/v2/DECISIONS.md`
- the code differs from the finding's description so much that the planned fix no longer fits
- a task would change behaviour for live users in a way the plan doesn't describe (removing a field, changing a status code, changing who can see what)
- a migration would delete or rewrite existing data
- a task needs a server, an account or a credential
- the backend suite shows a new failure you can't explain
- a stage is finished and waiting for the owner's dev-server test (stage gate)

Write the question in the log under "Questions for the owner", leave the task claimed, and stop.

## Commands

**Where they run.** Phase 1 is developed and tested in **Codex cloud**, with the environment from `docs/v2/CODEX-SETUP.md` (decision P7). Run the commands below directly. **Each stage of `PHASE-1.md` ends with a gate:** the owner deploys `v2` to the development server and tests it with that stage's section of `docs/v2/DEV-SERVER-TEST.md`. You prepare that section and then stop; you never deploy anything (rule 1). **Never set `DB_DATABASE` as an environment variable:** it would override the test database, and the tests wipe their database on every run (the P1-00 guard stops this).

The backend runs from `Website/Backend`. Setup is in `docs/v2/CODEX-SETUP.md`. The tests use the MySQL database `tameer_test` (`phpunit.xml`; `DB_USERNAME`/`DB_PASSWORD` come from the environment) and wipe it on every run (`RefreshDatabase`), so never point them at a database with real data. If MySQL isn't running, start it first: `service mysql start`.

```bash
php vendor/bin/phpunit
```

```bash
php vendor/bin/pint --test
```

```bash
composer audit --locked
```

The web app runs from `Website/Frontend`:

```bash
npm ci
```

```bash
npm run lint
```

```bash
npx tsc -b
```

```bash
npm run build
```

The mobile app runs from `Mobile App` (needs the Flutter SDK):

```bash
flutter analyze
```

```bash
flutter test
```

Lint and type-check have known failures today (51 ESLint errors, the casing errors of FE-02). Don't add new ones. Fix them only in the tasks that own them.

## Shared files with the Phase 2 branch

Moez's S1 work on `v7-industrial` changed these files. Phase 1 may need them, so keep edits minimal and mark them "V7 overlap" in the log:

- `Website/Backend/app/Models/Asset.php`
- `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php`
- `Website/Backend/app/Http/Requests/Dashboard/Assets/StoreAssetRequest.php` and `UpdateAssetRequest.php`
- `Website/Backend/app/Http/Resources/Dashboard/AssetResource.php`
- `Website/Backend/routes/api/v1/api.php`
- the web asset screens under `Website/Frontend/src/dashboard/assets/` and `public/locales/{en,ar}/assets.json`

V7 also adds new tables (`production_lines`, asset industrial fields). Don't create anything with those names in Phase 1.

## Definition of done for Phase 1

All tasks P1-00…P1-43 are ticked, or moved to a later phase with the owner's written agreement in the log. Every stage has "passed" under "Stage sign-off" in `PHASE-1-LOG.md`. In addition:

- no open Critical or High security finding
- the backend suite is green on MySQL 8 in CI (baseline empty or justified in writing)
- CI runs on every pull request
- deploy and backup scripts exist under `deploy/` for the V2 server

See the exit gate in `docs/v2/PHASE-1.md`.
