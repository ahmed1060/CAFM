# Branches and merge order (owner, 10 Dec 2026)

## From the day Phase 1 is signed: five branches (decision P11, 28 Dec 2026)

**In force since 29 Dec 2026:** "Phase 1 passed" is signed, the branches are made and the workflows use the new names. `production` is the one branch not made yet: Arafa put it off on 29 Dec, until it is needed. Everything under "Until then" below is history.

| Branch | What it is | Who puts code in it |
|---|---|---|
| `myclicx-version` | The code as we received it: the first commit, `6e43505` | Nobody. Closed |
| `facility-version` | The system for Facility clients. Begins as today's `v2` | Facility and general features, by pull request |
| `facility-industrial` | Facility and Industrial together. Begins as today's `v7-industrial` | Industrial features by pull request, and `facility-version` by merge |
| `dev` | What the development server runs. A merge deploys itself | One of the two versions, to be tried |
| `production` | What the live server runs. A merge deploys itself after an approval | A tested tag of one of the two versions, when Moez and Arafa say so |

**The way of a change:** its own branch → its version → `dev`, tried on the web and the app → `production`.

**The five rules**

1. **Features go into two versions only.** Nothing goes into `myclicx-version`.
2. **A general change goes into `facility-version` first,** and reaches `facility-industrial` by merging the one into the other. So it is made once. An Industrial change goes into `facility-industrial` only, and `facility-industrial` is never merged into `facility-version`.
3. **A check point is a tag, made after the test on `dev` passed:** `facility-1.0`, `industrial-1.0` and so on. The live server gets exactly that tag, so what goes live is what was tried.
4. **`dev` carries one version at a time.** Before a release, the version that will go live is the one tried there. Each version gets its own database on the development server, and a release is refused on the other one's (`deploy/DEVELOPMENT-DATABASES.md`). **Until the general features are finished, `dev` carries Facility** (P15).
5. **The live deploy starts by itself but waits for a press of approval,** and takes a backup first.

Going from Facility to Facility/Industrial on the live server adds tables and is easy. Going back after people have worked on it means restoring a backup.

**The change-over,** in this order:

| # | What | Who |
|---|---|---|
| 1 | "Phase 1 passed" is signed; tag `facility-1.0`. **Done 29 Dec** | Arafa signed |
| 2 | Make the five branches. `main` stays, closed. **Done 29 Dec**, `production` later | Agent |
| 3 | The workflows, `AGENTS.md`, `CLAUDE.md`, `STEPS.md` and the open pull requests use the new names. **Done 29 Dec** | Agent, by pull request |
| 4 | Let `dev` deploy to the `development` environment; `production` with required reviewers. **`dev` done 29 Dec**, `production` later | Arafa (needs admin) |
| 5 | `dev` becomes the default branch, so that "Run workflow" keeps working; protect the other four. **Done 29 Dec** for the default branch, `myclicx-version`, `facility-version` and `facility-industrial`. Left: protect `dev` and `main`, and require the four CI checks | Arafa (needs admin) |
| 6 | **Now:** bring the general features into `facility-version`: `docs/v2/GENERAL-FEATURES.md` | Agent, after the choice |

## Until then

**Renamed 20 Dec 2026 (owner and Arafa):** the Phase 1 branch `v2-phase1` is now **`v2`**. Older logs and decisions keep the old name. A merge into `v2` deploys itself to the development server (`deploy/README.md`, "Automatic deploys").

Two developers build V2 in parallel, each on their own branch. **Phase 1 merges into `main` first; Phase 2 merges after it.**

| Branch | Who | What | Merges into `main` |
|---|---|---|---|
| `main` | — | The stable base. Only reviewed pull requests, plus the owner's small app fixes | — |
| `v2` | Arafa (Ahmed Hossam), with Codex | Phase 1: `docs/v2/PHASE-1.md` | **First**, when the Phase 1 exit gate passes |
| `v7-industrial` (Moez's Phase 2 branch; another name may be used if Moez's log says so) | Moez, with Claude | Phase 2 of the plan, together with the industrial module (`docs/v7/WORKLOG.md` there) | **Second**, after `main` (with Phase 1) has been merged into it |

**Order:**

1. `v2` → `main` (pull request, Moez reviews).
2. `main` → the Phase 2 branch (Moez merges it in and resolves conflicts on his side).
3. The Phase 2 branch → `main` (pull request, Arafa reviews).

## Start (once)

1. Merge the review branch `claude/serene-clarke-kgbolo` into `main` by pull request. It carries the plan, `AGENTS.md`, `docs/v2/` and the role and test alignment, and it merges cleanly with `main` (checked 10 Dec).
2. **Arafa:** create `v2` from that `main`.
3. **Moez:** merge that `main` into `v7-industrial`, so the Phase 2 branch has the same plan documents, the role alignment, the test fixes and the mobile-folder move (`Mobile App/tameer_client/` → `Mobile App/`).

## While both phases run

| Rule | Why |
|---|---|
| **Neither branch merges into `main` early.** Small, urgent app fixes for the owner may still go to `main`. | Keeps the merge order |
| **Both branches merge `main` in whenever `main` changes.** | Small conflicts often, instead of one big one at the end |
| **Optional, recommended:** Moez merges `v2` into the Phase 2 branch **at Phase 1 stage boundaries** (when a whole stage in `PHASE-1.md` is ticked and Arafa or Moez has signed it off after the dev-server test), never in the middle of a task. | Phase 2 then builds on the fixed code, and its final merge only has to resolve the last stage |
| **`v2` never merges the Phase 2 branch.** | Phase 1 must be able to merge without Phase 2 |
| **Migrations are only added, never edited.** A Phase 2 migration that needs a Phase 1 table or column (for example `departments.company_id`, `department_categories`) is created **after** that Phase 1 stage is merged in, so its timestamp sorts after it. | Fresh databases run migrations in timestamp order |
| **Permissions change only through migrations,** using the helper from P1-03 (`RolePermissions::grant/revoke`). Both branches keep `PermissionEnum::for*Role()` in step with their migrations. | Both branches touch roles |
| **Each branch keeps its own test baseline:** `docs/v2/test-baseline.md` for Phase 1, `docs/v7/test-baseline.md` for the Phase 2 branch. | Each side proves it added no failure |
| **Shared files:** when one side edits a file the other side also changed (the asset model, controller, requests and resource, `routes/api/v1/api.php`, `PermissionEnum`, the asset web screens), keep the edit minimal and note it in that branch's log. | Makes the final merge predictable |

## Where Phase 2 depends on Phase 1

Phase 2 can start now, but these parts change underneath it during Phase 1. Build them against today's code only where the table says so, and plan to adapt them after merging Phase 1.

| Phase 2 / V7 item | Depends on Phase 1 task | Advice while Phase 1 runs |
|---|---|---|
| Machine on corrective requests (2.C step 2, V7 S2) | P1-31 Department merge (the Soft/Hard class decides where a scan is required), P1-07 rule factory, P1-10 site checks | Build the asset options and QR lookup endpoints now, with the site check. Wire the "Hard-service only" rule after P1-31 lands |
| Asset status from work orders (2.C step 1, V7 S2) | P1-25 work-order state machine | Read status changes through one small function, so it can move into the state machine later |
| One spare-parts model (2.D, V7 S3) | P1-18 `work_orders.execute`, P1-25 transitions | New tables are fine now. Permission checks use `work_orders.execute` once P1-18 is merged in; use `work_orders.edit` until then |
| Running-hours PPM (Phase 3, V7 S4) | P1-26 PPM generator and numbering, P1-32 PPM departments, P1-18 | Keep the hours branch in its own class beside the generator. Merge P1-26 and P1-32 in before finishing it |
| 2.A reference data from the API | P1-19 / P1-31 departments options endpoint | Reuse that endpoint; don't add a second one for departments |
| 2.B incidents, checklists, permits vocabulary | P1-10 (incident, checklist and permit controllers get tenant scoping), P1-23 (permit tasks) | Start after Stage 1 and Stage 2 of Phase 1 are merged in |
| **Laravel 12 upgrade, API standards** (one envelope, ISO timestamps, shared enums, versioning) | Touch nearly every file Phase 1 changes | **Do these last in Phase 2, after Phase 1 is in `main`** |

## Finishing Phase 1 (merge ①)

1. The exit gate in `PHASE-1.md` passes; CI is green on `v2`.
2. Merge `main` into `v2` once more; CI green again.
3. Open a pull request `v2` → `main`. **Moez reviews it.**
4. After it's merged, tell Moez, so he can do merge ②.

## Finishing Phase 2 (merges ② and ③)

1. Merge `main` (now with Phase 1) into the Phase 2 branch. Resolve the conflicts on the Phase 2 side, keeping Phase 1's behaviour (security, departments, execute rules) and adapting Phase 2 code to it.
2. Re-check the "Depends on Phase 1" table: every item uses the Phase 1 version (Department instead of service type, `work_orders.execute`, the state machine, the PPM generator's service path).
3. Run all migrations from an empty database, and on a copy of the development server's database. The full test suite must show no failure beyond the baseline. CI green.
4. Open a pull request from the Phase 2 branch → `main`. **Arafa reviews it.**
