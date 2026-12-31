# Who does what: from here to the live release

Moez asked for this on 28 Dec 2026, so that Moez (with Claude) and Arafa (with Codex) each know their part and nobody waits for the other. **`docs/STEPS.md` has the order of the project; this file has the owner of each piece of work that is left.** It holds from the day its pull request is merged.

**29 Dec 2026:** Moez was off, and Arafa with Codex did steps 1 to 5 of `docs/HANDOVER.md`. **30 Dec 2026:** Arafa is on leave, and Moez with Claude carries on with both lists. Codex starts nothing until Moez writes where the work got to.

## Where we are (28 Dec 2026)

| Part | State |
|---|---|
| **Phase 1** | Done: stages 0 to 7 signed by Moez on 28 Dec, "Phase 1 passed" by Arafa on 29 Dec |
| **Phases 2 and 3**: industrial module, spare parts, warehouse parts 1 to 3, Arabic, Laravel 13, API standards | Built and tested on the laptop, put together in [PR 182](https://github.com/ahmed1060/CAFM/pull/182) and merged into `facility-industrial` on 30 Dec. **Not tried on the development server yet** |
| **The new live server and the release** | Not being worked on. Decided on its own, after everything else is finished and tried on the development server (**P16**, 31 Dec) |

**The order now (P18, 31 Dec 2026):** rows 14 to 18 on the development server; then A1, A2, A6 to A10 and M7 on `facility-version` (row 19, the warehouse, stays in Industrial: P19), each tried there; then all of it into `facility-industrial`, the one switch (A5), M6 and M8, and T1. Where a "Starts when" below names M4 or the switch for one of the shared items, this order wins.

## The rules

1. **One owner for each piece.** The other person doesn't start it. To swap, change the owner here first, by pull request.
2. **Take a piece only when its "Starts when" is true.** Until then take the next one in your list.
3. **Before starting:** `git fetch`, a new branch from the latest version branch, and one row in the log with your name and the piece's number.
4. **The other person reviews your pull request**, Moez for Arafa's and Arafa for Moez's.
5. **Merged code reaches the development server.** Say so before you merge, so that nobody loses a test that is running.
6. **Only the owner of a piece merges it**, after CI is green. Code into `v2` needs Moez's yes, as in `docs/STEPS.md`.
7. An agent (Claude or Codex) never touches a server, a secret or an account. It prepares the files and the commands, and Moez or Arafa runs them.

## Moez with Claude

| # | What | Starts when | Finished when |
|---|---|---|---|
| **M1** | The app: assign, close and send back a request ([PR 186](https://github.com/ahmed1060/CAFM/pull/186)) | — | **Done 28 Dec 2026**: tried on a phone as supervisor, site manager and admin |
| **M2** | Sign "Phase 1 passed" | M1 is on the development server | Moez merged its pull request |
| **M3** | The five branches: make them, then the workflows, `AGENTS.md`, `CLAUDE.md` and `STEPS.md` with the new names (`docs/v2/BRANCHING.md`) | M2 | A merge into `dev` deploys itself |
| **M4** | The complete version (PR 182) into `facility-industrial`, with what `v2` got since | M3 | CI green; the machines, spare parts and running-hours screens open on the laptop. **Done on 30 Dec.** On the development server after M5 (P15) |
| **M5** | `facility-version` gets the general features Moez chose (`docs/v2/GENERAL-FEATURES.md`), one pull request each, in the order written there. It begins as `v2` and never holds anything industrial (**decided by Moez, 28 Dec 2026**, P13) | M3 | Every row there is done and tried on the development server; there is no industrial screen, table or code in the branch |
| **M6** | Warehouse, part 4: the app's "available" mark, and the machine form no longer sends an old stock number (`docs/v7/WAREHOUSE-DESIGN.md`, in PR 182). Part 5, transfer between sites, waits for a second site with stock | M4 | Tried on a phone |
| **M7** | Step 5.4: extra permissions for one user, on top of the role. **Built** 31 Dec 2026 on `facility-version` (CC-50) | M4 and A6, which records them | Works on the web and in the app |
| **M8** | The pilot machine: its data, with marked test data where the plant has not answered (**P17**), and the rehearsal again on the development server (step 5.2) | A5's switch | The machine runs the whole cycle there |

## Arafa with Codex

| # | What | Starts when | Finished when |
|---|---|---|---|
| **A1** | "Select all" in the departments list, when adding or editing a user who may have several departments. It takes only the departments of the chosen sites (asked for by Arafa, 28 Dec) | **Built** 31 Dec (Claude), in `facility-version` after its PR; tried there on the web on 31 Dec (PR 233) | One press selects them, another clears them, and it saves |
| **A2** | No "Delete account" in the app: the button goes from every profile page, and the server refuses `DELETE /auth/delete-account`, because apps already installed still show the button. The web has no such button. Accounts are deleted from the Users page only, by whoever has that permission (Arafa, 28 Dec) | **Built** 31 Dec (Claude), in `facility-version` after its PR; tried there on the web on 31 Dec (PR 233) | No role sees the button, and an old build is refused |
| **A3** | The stores: new Firebase keys (SEC-20), the store accounts, signing, the iPhone build | With the release (**P16**) | Both apps install from a test track, and a notification arrives |
| **A4** | GitHub settings, which need an admin: `dev` may deploy to the `development` environment, `production` with required reviewers, `dev` as default branch, the others protected, head branches deleted automatically after a merge, the repository private | The repository: at the start of January. The rest: with M3 | Each setting is tried once |
| **A5** | A database for each version on the development server, and the way to change between them. **The files and the command are ready (PR 202)**; the server is prepared after M5, just before the one switch (P15) | M5 | Going to the other version and back loses nothing |
| **A6** | Step 5.3: the audit log (`docs/v7/AUDIT-LOG-SCOPE.md`, in PR 182; its decisions are taken, don't reopen them) | M4 | Its own checks pass on the development server |
| **A7** | The app and its versions (`docs/v2/API-STANDARDS.md`): C, the app sends its version and shows "Please update"; then E, it reads the new fields; F last, the old fields go | M4 | An old build is asked to update, and a new one works. **C and E done on `facility-version`, 31 Dec (CC-52)**; on the development server since PR 233, tried on the web. F waits until everyone has a new build |
| **A8** | Importing for one site: choosing one site comes first, and the template downloaded holds that site's lists only. Today the templates differ: some hold every site the user has, some the current site, some none. Importing sites themselves stays as it is (Arafa, 28 Dec) | M4 | Every import page asks for the site; a file made for another site is refused with a clear message. **Done on `facility-version`, 31 Dec (CC-51)**; on the development server since PR 233, tried on the web |
| **A9** | Deleting a corrective request, for the super admin only (Arafa, 28 Dec). See "Deleting a request" below | A6, which records it | **Built** 31 Dec (Claude, CC-49), in `facility-version` after its PR; tried there on the web on 31 Dec (PR 233). Only a super admin sees the button, and the server refuses everyone else |
| **A10** | Small things on the screens, one pull request for all: the icons on the black "Assigned Sites" chip can hardly be seen; "Back" on the PPM assign page is always English; editing an asset asks for a manufacturer although it is optional when adding; a client user sees the "all companies" filter; the old `/clients/add` page is still there; the cards on the site manager's home page in the app cover the user's picture and the bell; the site page logs an error when the client has no limit of users or assets (it divides by zero) | **Built** 31 Dec (Claude), in `facility-version` after its PR; tried there on the web on 31 Dec (PR 233) | Looked at in both languages |

A2, A7 and M6 all change the app: whoever comes second starts from the other's merged code.

### Deleting a request (A9)

- **Fixed to the super admin** in the code, not a permission (**decided by Moez, 28 Dec 2026**, as Arafa asked). The three points under this one are how it is meant to be built; say so here if one should change. Today it is a permission, `corrective_requests.delete`, which the Roles screen can give to any role, and no page has the button. It leaves the Roles screen.
- **For trial and duplicate requests.** Real work is closed, not deleted, or the reports and the time figures change.
- **Asks for a reason**, and keeps who deleted it, when and why. The request leaves the lists and reports but stays in the database, as deleting already does, so it can be brought back.
- **Refused while spare parts issued on it haven't been returned**, or the stock would be wrong.

## Together, at the end

**T1 on the development server ends the present target (P16, 31 Dec 2026).** Its upgrade on a copy of the live data is tried on a laptop once Facility is finished (P21). T2 to T5 start only when Moez and Arafa decide to go to production.

**The live server is set up after everything above is finished** (Arafa, 28 Dec 2026). The order:

| # | What | Who | Starts when |
|---|---|---|---|
| **T1** | Step 6, the full test on the development server: every role, web and phone, and the upgrade on a fresh copy of the live data | Moez the roles, Arafa the upgrade | M1 to M8 and A1 to A10 are done |
| **T2** | The live server: installed by `deploy/README.md` with HTTPS and its own certificate, its own `APP_KEY`, and a backup kept off the server | Arafa | T1 passed |
| **T3** | The deploy to it: starts from `production`, waits for a press of approval, takes a backup first, can go back. A deploy and a rollback are tried before it has users | Arafa | T2 |
| **T4** | Everything under "Before go-live" in `docs/v2/PHASE-1-LOG.md`, the five real-server checks among them | Both | T3 |
| **T5** | Step 7, the release, by `docs/v2/RELEASE-MANUAL.md` | Both say yes | T4 passed |

T4 is the first time the system meets that server. Leave time between T2 and the release date, in case a check fails.

## Branches that are not needed any more

The list, and when each one may go, is in `docs/BRANCH-CLEANUP.md`.
