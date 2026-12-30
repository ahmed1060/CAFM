# The steps: from today to the live release

**This is the reference for the whole project.** Moez asked for it on 25 Dec 2026, so that nobody loses the way or repeats a step. Read it before starting anything. If something you are about to do is not in it, stop and ask which step it belongs to.

**The goal (decision P9):** the whole system, all phases with their improvements, finished and tested on the development server. **Nothing goes live before that.** There is no separate demo version.

- What each step contains: `docs/v2/PHASE-1.md`, `docs/review/12-fix-plan-addendum.md`, `docs/v7/WORKLOG.md` (on `v7-industrial`).
- What was decided: `docs/v2/DECISIONS.md`. What changed in a concept: `docs/CONCEPT-CHANGES.md`.
- **Who does what is left: `docs/WORK-SPLIT.md`** (28 Dec 2026). **Since 29 Dec Arafa with Codex carries on with all of it: `docs/HANDOVER.md`.**
- This file says only **the order, and where we are**.

## Where we are

Update this table in the same pull request that finishes a step. A step is **Done** only when its "Finished when" is true.

| # | Step | Where | Finished when | State |
|---|---|---|---|---|
| **1** | **What can be done away from the office** | Laptop, GitHub | The rows 1.1 to 1.5 are done | **In progress** |
| 1.1 | Bring the latest `v2` into `v7-industrial` | GitHub | CI green, merged | Done 25 Dec 2026 (PR 116); again on 27 Dec in PR 163 |
| 1.2 | Incident types and links (PR 113), checklists and permits (PR 114) | Laptop, GitHub | Upgrade tried on copies of real data, rolled back and run again; CI green; merged into `v7-industrial` | Done 25 Dec 2026 (PR 113, PR 114) |
| 1.3 | The upgrade on the live data | Laptop | Every migration runs on a copy of the live database; record counts compared | Done 25 Dec 2026 on the laptop; PR 117 merged 27 Dec |
| 1.4 | Web checks of `v2` on the laptop | Laptop | Each screen tried; problems fixed in a pull request | Done 25 Dec 2026; the fixes were merged 27 Dec (PR 121) |
| 1.5 | Shared tables: who owns each one (INT-20) | GitHub | Table and recommendation written; Moez decides | Done 25 Dec 2026: Moez accepted the recommendations (`docs/v7/SHARED-TABLES.md` on `v7-industrial`) |
| **2** | **Close Phase 1 on the development server** | Company network, phone | Rows 2.1 to 2.4 are done | **Done 29 Dec 2026** |
| 2.1 | Web, mobile and SLA checks, on the newest app build | Development server | Every line of "Full Phase 1 regression" passes or is accepted in writing | Run 27 and 28 Dec 2026, the last fixes rechecked; the results are in `docs/v2/PHASE-1-LOG.md`. The deploy with maintenance mode passed on 28 Dec. A client reporting an incident from the app moved to step 4.6 (Moez, 28 Dec) |
| 2.2 | Full upgrade rehearsal on the Stage 0 backup | Development server | Record counts match, as in `DEV-SERVER-TEST.md` | Rehearsed 27 Dec 2026; see `docs/v2/PHASE-1-LOG.md` |
| 2.3 | Sign-off of stages 0 to 7, then "Phase 1 passed" | `PHASE-1-LOG.md` | Each stage has a name and a date | Done. Stages 0 to 7 signed by Moez on 28 Dec 2026. "Phase 1 passed" signed by Arafa on 29 Dec 2026 ([PR 195](https://github.com/ahmed1060/CAFM/pull/195)) |
| 2.4 | The five branches (decision P11) | GitHub | The change-over in `docs/v2/BRANCHING.md` is done | Done 29 Dec 2026, by Arafa with Codex. `production` is made later |
| **3** | **Two versions, each complete.** Facility first, then one switch to Industrial (P15) | GitHub, development server | Both versions were tried on the development server | **In progress** |
| 3.1 | The general features into `facility-version`, and nothing industrial (P13) | One pull request each | The list in `docs/v2/GENERAL-FEATURES.md` is done | To do |
| 3.2 | `facility-version` into `facility-industrial`: with the complete version now (PR 182), then after each feature of 3.1 | GitHub, laptop | CI green, and the upgrade tried on a copy of real data | To do |
| 3.3 | The development server switches to `facility-industrial`, after 3.1 is done (`deploy/DEVELOPMENT-DATABASES.md`) | Deploy workflow | The machines, spare parts and running-hours screens open there | To do |
| **4** | **The rest of Phase 2** | One pull request each | Each one tried on the development server | To do |
| 4.1 | Shared tables, as decided in 1.5 | | INT-20 ticked | Nothing left to build, INT-20 ticked 25 Dec 2026; to be tried on the development server |
| 4.2 | Imports: read the file once, safe to repeat, text cells | | Importing the same file twice adds nothing | Built 25 Dec 2026; to be tried on the development server |
| 4.3 | API standards: one reply shape, times with a time zone, versions | | Old app builds still work | Approved by Moez, 26 Dec 2026 (`docs/v2/API-STANDARDS.md`, D22). Server and web built and tested on the laptop the same day (`claude/v7-api-replies`, on top of 4.5); merged after 4.5. The app's part (its version, the update screen, the new fields) waits for the phone tests of 2.1 |
| 4.4 | Mobile foundations, translation, accessibility | Laptop, GitHub | As in the plan | Web done 25 Dec 2026: translation (PR 122) and accessibility (`claude/v7-web-accessibility`). Mobile left, after the phone tests of 2.1: it changes the sign-in code those tests cover |
| 4.5 | Laravel 13 (by way of 12) and dependency clean-up | | CI green, no open High advisory | Built and tested on the laptop 26 Dec 2026 (`claude/v7-laravel-13`, which holds the Laravel 12 step too; `claude/v7-laravel-12` is the way back); **not to be merged before Phase 1 is in `main`** (`docs/v2/BRANCHING.md`) |
| 4.6 | A client reports an incident from the app (PR 150), moved here from Phase 1 | Development server, phone | The incident arrives with its type and one of the four severities | To do |
| **5** | **The rest of Phase 3** | One pull request each | | To do |
| 5.1 | Warehouse: stock, issue and receive, reorder, the keeper's role | | Design approved, then built | Design approved by Moez, 25 Dec 2026 (`docs/v7/WAREHOUSE-DESIGN.md`). Parts 1 to 3 of 5 built and tested on the laptop 26 Dec 2026 (`claude/v7-warehouse-stock`, `claude/v7-warehouse-keeper`, `claude/v7-warehouse-reorder`, on top of 4.3); merged after 4.5 and 4.3 |
| 5.2 | Pilot machine set up | | The pilot decisions in `DECISIONS.md` ("Deferred") are taken | Machine chosen by Moez, 25 Dec 2026, and rehearsed on the laptop (`docs/v7/PILOT.md`); needs the plant's answers and step 3 |
| 5.3 | Audit log (P8) | | Scope written, then built | Scope written 26 Dec 2026 (`docs/v7/AUDIT-LOG-SCOPE.md`); its six decisions taken by Moez the same day; ready to build in its turn |
| 5.4 | Extra permissions for one user, on top of the role | | The extras work on web and app, and the audit log records them | Decided by Moez, 26 Dec 2026: only adds, never takes away; it holds on every site the user has; the super admin alone gives it, with a reason; it goes when the role changes. Before it: the places that ask for a role's name instead of a permission |
| **6** | **The full test** | Development server, phones | Every role, web and mobile, and the upgrade on a fresh copy of the live data; signed by name and date | To do |
| **7** | **Production** | Owner | `RELEASE-MANUAL.md`, step by step. Before go-live, the five "Checks that need the real server" in `docs/v2/PHASE-1-LOG.md` pass on it | To do |

The Laravel upgrade (4.5) comes before the warehouse because it touches the whole backend: the warehouse is then built once.

## How every change is made

1. **Take the latest code first:** `git fetch`, and check that the folder has nothing unsaved.
2. **A branch of its own** from the latest `facility-version` or `facility-industrial`, following decision P11 (`docs/v2/BRANCHING.md`).
3. **Change only what the step needs.** Every fix has a test. New migrations only; never edit one that has run.
4. **Try it on the laptop:** the tests and, when rows change, the upgrade on a copy of real data: up, back, and up again.
5. **Pull request, and CI green.**
6. **Merge:**

| Into | What happens | Who says yes |
|---|---|---|
| `facility-version`, `facility-industrial` | Nothing deploys | Arafa after green CI during the handover |
| `dev` | **The development server updates itself** when deployable files change | Arafa after green CI during the handover |
| A sign-off pull request (P10) | Documentation only | The named signer presses Merge themselves |
| `production` | The live release, starting at T3 | Arafa and Moez |

7. **Check it on the development server** when it reaches it, and write the result in the log.
8. **Update the log** and the table above, in the same pull request. If a user, an admin or the company would notice the change, add its row to `docs/CHANGES-SINCE-HANDOVER.md` too.

## Rules that keep us on the way

- **One step at a time, in order.** Something new goes under the step it belongs to, not in front of the current one.
- **Two people never work on the same step.** Whoever starts writes their name in the log first, and starts from the latest code. This holds for Arafa, Moez and every agent.
- **Merged is not tested.** A stage is "passed" only after its checks ran on the development server and someone signed with a name and a date.
- **Signing** needs no permission on GitHub: Arafa (Ahmed Hossam, GitHub `ahmed1060`) or Moez (GitHub `euphron123`) writes their name and the date in "Stage sign-off" in `PHASE-1-LOG.md`. An agent never signs for them. It may prepare a sign-off pull request, which the named signer merges themselves on GitHub; that press is the signature ("How to sign" in the log).
- **Nobody touches the live system** before step 7.
- **No client data** in the repository, not even in a screenshot.

## What stops the work, and who can open it

| Needs | For |
|---|---|
| The company network | Steps 2, 3.2 and 6: the development server is reachable only from there |
| A phone with the newest build | The mobile checks in 2.1 and 6 |
| Moez or Arafa | Signing and version-branch approvals. Anything on the live system needs both Arafa and Moez. |
| A decision | Shared tables (1.5), the warehouse keeper (5.1), the pilot machine (5.2) |
