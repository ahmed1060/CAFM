# Handover: Arafa with Codex carries on from here (29 Dec 2026)

**30 Dec 2026: the order from step 6 on changed (decision P15).** The complete version goes into `facility-industrial` and is tested on the laptop, the general features are finished on `facility-version` and the development server, and only then the server gets its second database and switches to Industrial. Steps 6 and 7 below are read with that.

**29 Dec: Moez is off, and Arafa with Codex goes on with all the work that is left.** The two lists in `docs/WORK-SPLIT.md` ("Moez with Claude" and "Arafa with Codex") are one list until Moez is back. Claude starts nothing in the meantime, so nobody does the same work twice.

This file says where we stopped, what is left, in which order, and what is easy to miss. Where it differs from `AGENTS.md` or `docs/WORK-SPLIT.md` on **who** does something, this file wins. The decisions in `docs/v2/DECISIONS.md` stay as they are.

| Who holds the work | Since | Until |
|---|---|---|
| Arafa with Codex | 29 Dec 2026 | 29 Dec 2026 |
| **Moez with Claude** (Arafa is on leave; Codex starts nothing) | 30 Dec 2026 | Moez says where the work got to |

## 1. Where we stopped

| Part | State on 29 Dec 2026 |
|---|---|
| **Phase 1** (`v2`) | All tasks built and tried on the development server. Stages 0 to 7 are signed. Only "Phase 1 passed" is left to sign |
| **`v2`** | `72a01839`, the merge of [PR 191](https://github.com/ahmed1060/CAFM/pull/191) |
| **Development server** | Healthy, on `cf9c83bd` ([PR 190](https://github.com/ahmed1060/CAFM/pull/190)): **one merge behind `v2`**. The deploy of PR 191 was stopped by CI, see step 1 below |
| **App** | Android 1.2.7 (107), published on the development server. Nothing in the app has changed since |
| **Phases 2 and 3** | Built and tested on the laptop, all together in [PR 182](https://github.com/ahmed1060/CAFM/pull/182) (`claude/v7-complete`), a draft with a green CI. **Not tried on the development server yet** |
| **Live system** | Not touched. Nothing goes live before the whole project is finished (decision P9) |

**Finished on 28 Dec:**

| What | Where | Tried on the development server |
|---|---|---|
| Assign, close and send back a request from the app (CC-35) | PR 186, 188 | Yes: supervisor, site manager and admin on a phone |
| A request's pictures at every status, web and app (CC-36) | PR 190 | Yes: every role, six statuses |
| **"Unlock sign-in"**, for the super admin only (CC-37), asked for by Arafa | PR 191, merged | **No: not deployed yet** |
| The 84 merged branches deleted; who does what written down | PR 187 to 189 | — |

## 2. What to do now, in this order

| # | What | Finished when |
|---|---|---|
| **1** | **Merge [PR 193](https://github.com/ahmed1060/CAFM/pull/193).** CI is green. Two High advisories on the package that checks email addresses came out while PR 191 was deploying, and CI rightly stops every deploy until the package is updated. This merge deploys the update and the unlock button together | The Deploy run is green and `/health` answers "ok" |
| **2** | **Try "Unlock sign-in"** (section 3) and add its row to "Dev-server test results" in `docs/v2/PHASE-1-LOG.md` | The row says Passed |
| **3** | **Merge [PR 192](https://github.com/ahmed1060/CAFM/pull/192)**, after 193: this file, the exit gate of Phase 1, and decisions P13 and P14 | Merged |
| **4** | **Sign "Phase 1 passed".** Moez agreed on 28 Dec to sign with the live server's points still open (P14). Codex prepares the sign-off pull request ("How to sign" in the log): its own pull request, one row, the date of the day it is merged. **Arafa or Moez may sign**; the name in the title is the person who presses Merge. An agent never merges it. Then tick P1-43 in `PHASE-1.md` and row 2.3 in `STEPS.md` in the next pull request | GitHub's "merged by" is the signer |
| **5** | **M3 and A4: the five branches** (section 4) | A merge into `dev` deploys itself |
| **6** | **A5: a database for each version** on the development server. It comes **before** the complete version is deployed, because that version adds 34 migrations and runs on Laravel 13 | Going to the other version and back loses nothing |
| **7** | **M4: the complete version** into `facility-industrial` (section 5) | CI green; machines, spare parts and running-hours screens open on the development server |
| **8** | **A1 and A2.** They need nothing from the steps above, so they can also be done at any time before | As in `WORK-SPLIT.md` |
| **9** | **M5: the general features into `facility-version`** (section 6) | Every row of `GENERAL-FEATURES.md` is done; nothing industrial in the branch |
| **10** | **A6** audit log, then **M6** warehouse part 4, **A7** app versions, **A8** import for one site, **A9** delete a request, **A10** small fixes | As in `WORK-SPLIT.md` |
| **11** | **M7** extra permissions for one user (needs A6). **M8** the pilot machine (test data until the plant answers, P17) | As in `WORK-SPLIT.md` |
| **12** | **T1 to T5**: the full test, the live server, its deploy, the checks on it, the release | As in `WORK-SPLIT.md`. T2 to T5 need both Arafa and Moez |

Arafa deferred the production branch and reviewer setup on 29 Dec. Development work continues with A5. The production setup resumes with Arafa and Moez when it is ready.

**A3** (stores, Firebase keys, iPhone) runs beside all of this. It needs accounts, so Arafa does it by hand.

`docs/WORK-SPLIT.md` has the full description of every M, A and T piece. Read its row before starting one.

## 3. Trying "Unlock sign-in"

On the development server, with a trial technician and never a real person's account:

1. Sign in with a wrong password five times. The right password must now be refused with "Too many sign-in attempts".
2. As the **super admin**, on the web: Users, open that user, **Unlock sign-in**, and confirm. A message says it is done.
3. The technician signs in at once with the same password.
4. As an **admin**: the same page has no such button.
5. The System Logs show who unlocked whom.

It doesn't cover the limit of 20 sign-in requests a minute from one address, which ends by itself within the minute. A locked super admin needs another super admin, so keep two.

## 4. The five branches (M3, A4)

The names, the rules and the order of the change-over are in `docs/v2/BRANCHING.md` (decision P11). The starting points:

| Branch | Starts from |
|---|---|
| `myclicx-version` | `6e43505`, the first commit. Closed |
| `facility-version` | `v2`, after "Phase 1 passed" is signed. Tag that commit `facility-1.0` |
| `facility-industrial` | `v7-industrial` |
| `dev` | `facility-version` |
| `production` | The tag `facility-1.0`. Nothing deploys from it before T3 |

**Easy to miss:**

- `ci.yml` runs only on pull requests into `v2` and `main` (on the industrial line also `v7-industrial`). Add the new names, or their pull requests get no checks at all.
- `deploy.yml` deploys on a push to `v2`: change it to `dev`. It also refuses a production deploy from anything but `main`: change that to `production`.
- Make the change on `facility-version` **and** on `facility-industrial`: a branch uses the workflow files it holds itself.
- Point the open pull requests at the new names **before** an old branch is deleted, or GitHub closes them.
- The two versions publish the app to the same update address on the development server, so the phone gets the last one built. Publish only from the version that `dev` runs.
- Arafa's part needs admin rights: which branches may deploy to `development`, reviewers for `production`, the default branch, branch protection.
- `main` stays as it is, closed, until `dev` is the default branch.
- `AGENTS.md`, `CLAUDE.md`, `STEPS.md` and `deploy/README.md` still use the old names. Change them in the same pull request.

## 5. The complete version (M4, PR 182)

It lacks what `v2` got since 28 Dec: PR 187 and 189 to 193. A trial merge on 29 Dec found **six files** that clash:

| File | How to settle it |
|---|---|
| `order.dart`, `order.g.dart` (app) | Keep both new fields: `ppmPlan` and `media` |
| `order_details_page.dart` (technician, app) | Keep both blocks: the machine's parts and the request's pictures |
| `CorrectiveDetails.tsx` (web) | Keep this line's one parts panel (`WorkOrderPartsPanel`). Take the pictures from `v2`: always shown, under the description. The old condition `imagesCorrective` goes |
| `CorrectiveDetails.test.tsx` (web) | Two different tests with the same name. Keep both: put the one from `v2` in a file of its own, `CorrectiveDetails.photos.test.tsx`, with a stand-in for `WorkOrderPartsPanel` |
| `composer.lock` | Keep this line's (Laravel 13), then run `composer update egulias/email-validator`. It is still on 4.0.5 there, so CI fails without this |

Then: point PR 182 at `facility-industrial`, take it out of draft, CI green, merge. After that, close the 15 pull requests that are inside it (131, 134, 136 to 142, 144, 150, 165, 166, 170, 171) with a line that names PR 182, and delete their branches (`docs/BRANCH-CLEANUP.md`, part 2).

**First deploy of this version:** on its own database (step 6 above), with maintenance mode on. Then open the machine, production line, spare parts, warehouse and running-hours screens as each role, and try the app built from this branch. No role has tried this version on a server yet.

## 6. The general features into `facility-version` (M5)

- **Decided (P13):** nothing industrial goes in, not even switched off. All 19 rows of `docs/v2/GENERAL-FEATURES.md` were chosen; row 1 is done (PR 180), so **18 are left**.
- **Laravel 13 (row 2) comes first,** because rows 5, 12, 13 and 15 to 17 were built on it. Then follow the table's order: it lowers the number of clashes.
- One pull request each, with its own tests. Leave out every link to a machine, above all in rows 8, 18 and 19.
- **Recommended:** after each one, merge `facility-version` into `facility-industrial` at once. The industrial side already holds the same feature, so where the two clash over it, keep the industrial side.
- `docs/v2/GENERAL-FEATURES.md` says from which pull request each one comes.

## 7. Decided already: please don't open again

| What | Decision |
|---|---|
| Deleting a corrective request | The super admin only, fixed in the code, not a permission (P12). Its three details are under "Deleting a request" in `WORK-SPLIT.md` |
| Unlocking a sign-in | The super admin only, fixed in the code (CC-37) |
| A new request from the app | A permission for every role; off for the technician unless the Roles screen gives it (PR 180) |
| Facility version | Facility and the general features only (P13) |
| Signing Phase 1 | Allowed with the live server's points open; every one must pass before any user is let in (P14, "Before go-live" in the log) |
| Audit log | Seen by the super admin only; one year in the system, older kept in a file (`docs/v7/AUDIT-LOG-SCOPE.md`, in PR 182) |
| Warehouse | `docs/v7/WAREHOUSE-DESIGN.md`, in PR 182. Part 5, moving stock between sites, waits for a second site with stock |

## 8. Rules while Moez is off

| Into | Who says yes |
|---|---|
| `v2`, later `facility-version`, `facility-industrial` and `dev` | **Arafa**, after CI is green. Before this it was Moez for code into `v2` |
| `main`, `production`, anything on the live system | **Both Arafa and Moez**, as before |
| A sign-off pull request | Only the person named in it, who presses Merge themselves |

- **Codex opens the pull requests, Arafa merges them.** Moez reads them when back, and Claude reviews them then.
- **Claim first:** your name and the piece's number in "Who is on what" in `docs/v2/PHASE-1-LOG.md`.
- **Merged is not tested.** Every merge that reaches the development server gets a row in "Dev-server test results".
- **CI green before a merge, always.** If "Composer audit" goes red on a package nobody touched, a new advisory came out: update that package in a pull request of its own, as PR 193 did.
- Codex cloud can't reach the development server and has no Flutter. CI runs the app's checks; Arafa does the checks on the server and the phone.
- **The repository is public until A4.** Nothing about a client, no address, password or key, and no details of an open security point, in files or in pull requests.

**Next free numbers:** concept CC-47 (`docs/CONCEPT-CHANGES.md`) and IC-24 (`docs/v7/CONCEPT-CHANGES.md`), decision P19, database row 34 (`docs/v7/DATABASE.md`).

## 9. Small things that are easy to forget

- **Trial data on the development server** stays until T1 is over: work orders PPM 181, 183 and 185; correctives 208 to 223, 227, 230, 231, 241 to 256, 259 and 280 to 300; assets 143 and 144; two incidents. The QA accounts are switched off after T1. Their email domain was changed by hand to `cafm.test` and must go back to `cafm-test.example` first, or the script that switches them off doesn't find them. Moez has that script and the password.
- **Second department lost:** until PR 161 (27 Dec), saving a user could drop their second department. Whoever lost one has to be given it again.
- **Branches that can go now,** their pull requests are merged: `claude/v2-app-assign-close`, `claude/v2-send-back-permission`, `claude/v2-work-split`, `claude/v2-delete-decision`, `claude/v2-request-photos`, `claude/v2-unlock-sign-in`. After steps 1 and 3 also `claude/v2-email-validator` and `claude/v2-close-phase1`.
- **Not tried on a phone yet:** the supervisor's "Do the work" button, and the assign, close and send-back screens in Arabic. Both belong to T1.
- **Only on Moez's laptop:** the trial scripts, the test tracker and the copies of real data. Nothing in the steps above needs them before T1.

## 10. Waiting for someone else

| What | Who |
|---|---|
| The plant's answers, for M8 | The client. Asked, no reply yet. They no longer stop M8: marked test data stands in (P17) |
| A step on the live system in the first week of January | Moez has the details and gives them to Arafa outside the repository |
| The repository made private, then the full description of PR 143 | Arafa (A4), then Claude |

## 11. When Moez is back

Before the end of each day, Codex adds one line here, newest on top, so that Claude can start without asking:

| Date | Steps finished | In progress, and on which branch | Next | Questions for Moez |
|---|---|---|---|---|
| 29 Dec 2026 | PRs 193 and 192 merged in order. Arafa verified Unlock sign-in on development and logged it in PR 194. Phase 1 signed by Arafa in PR 195 and closed in PR 196. The Facility and Industrial workflows landed in PRs 197 and 201. The first automatic deployment from `dev` and Arafa’s `/health`, sign-in and dashboard checks passed (PRs 198 and 199). `dev` is the default and the only development deployment branch. The version and archive rulesets are active, automatic deletion of merged PR branches is on, and 15 component drafts now target `facility-industrial`. | A5 on `codex/a5-development-databases` ([PR 202](https://github.com/ahmed1060/CAFM/pull/202)) is open with green CI. Development database setup and the switch rehearsal are pending. PR 182 remains a draft on `claude/v7-complete`. | Arafa merges PR 202, then applies and tests the two development database profiles. After that passes, proceed to M4 and PR 182. The production branch and reviewers are deferred until the production setup is ready. | Coordinate the production branch and reviewers with Arafa when the setup is ready. |
| 29 Dec 2026 (start) | — | — | Step 1: merge PR 193 | — |

When Moez is back, the table at the top is closed, and `docs/WORK-SPLIT.md` says again who does what.
