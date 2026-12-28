# Who does what: from here to the live release

Moez asked for this on 28 Dec 2026, so that Moez (with Claude) and Arafa (with Codex) each know their part and nobody waits for the other. **`docs/STEPS.md` has the order of the project; this file has the owner of each piece of work that is left.** It holds from the day its pull request is merged.

## Where we are (28 Dec 2026)

| Part | State |
|---|---|
| **Phase 1** | Built, tried on the development server; stages 0 to 7 signed by Moez on 28 Dec. "Phase 1 passed" is left |
| **Phases 2 and 3**: industrial module, spare parts, warehouse parts 1 to 3, Arabic, Laravel 13, API standards | Built and tested on the laptop, put together in [PR 182](https://github.com/ahmed1060/CAFM/pull/182) with a green CI. **Not tried on the development server yet** |
| **The new live server and the release** | To do |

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
| **M1** | The app: assign, close and send back a request ([PR 186](https://github.com/ahmed1060/CAFM/pull/186)) | Started | Tried on a phone as supervisor, site manager and admin |
| **M2** | Sign "Phase 1 passed" | M1 is on the development server | Moez merged its pull request |
| **M3** | The five branches: make them, then the workflows, `AGENTS.md`, `CLAUDE.md` and `STEPS.md` with the new names (`docs/v2/BRANCHING.md`) | M2 | A merge into `dev` deploys itself |
| **M4** | The complete version (PR 182) into `facility-industrial`, with what `v2` got since | M3 | CI green; the machines, spare parts and running-hours screens open on the development server |
| **M5** | `facility-version` gets all the general features (`docs/v2/GENERAL-FEATURES.md`). **Recommended, waits for Moez's answer:** begin it from the complete version with the industrial part closed by a setting, instead of moving 18 features one by one | M4, and the answer | A Facility client sees nothing industrial, on the web and in the app |
| **M6** | Warehouse, part 4: the app's "available" mark, and the machine form no longer sends an old stock number (`docs/v7/WAREHOUSE-DESIGN.md`, in PR 182). Part 5, transfer between sites, waits for a second site with stock | M4 | Tried on a phone |
| **M7** | Step 5.4: extra permissions for one user, on top of the role | M4 and A6, which records them | Works on the web and in the app |
| **M8** | The pilot machine: the plant's answers, its data, the rehearsal again on the development server (step 5.2) | M4, and the plant's answers | The machine runs the whole cycle there |

## Arafa with Codex

| # | What | Starts when | Finished when |
|---|---|---|---|
| **A1** | The real server: install it by `deploy/README.md` with HTTPS and its own certificate, its own `APP_KEY`, and a backup kept off the server | Now | `/health` answers 200 over HTTPS |
| **A2** | GitHub settings, which need an admin: `dev` may deploy to the `development` environment, `production` with required reviewers, `dev` as default branch, the others protected, head branches deleted automatically after a merge, the repository private | The repository: at the start of January. The rest: with M3 | Each setting is tried once |
| **A3** | The deploy to the live server: starts from `production`, waits for a press of approval, takes a backup first, can go back | A1 and M3 | A deploy and a rollback were tried on that server, before it has users |
| **A4** | A database for each version on the development server, and the way to change between them | M3 | Going to the other version and back loses nothing |
| **A5** | The app and its versions (`docs/v2/API-STANDARDS.md`, in PR 182): C, the app sends its version and shows "Please update"; then E, it reads the new fields; F last, the old fields go | M4 | An old build is asked to update, and a new one works |
| **A6** | Step 5.3: the audit log (`docs/v7/AUDIT-LOG-SCOPE.md`, in PR 182; its decisions are taken, don't reopen them) | M4 | Its own checks pass on the development server |
| **A7** | The stores: new Firebase keys (SEC-20), the store accounts, signing, the iPhone build | Now | Both apps install from a test track, and a notification arrives |
| **A8** | Small things on the screens, one pull request for all: the icons on the black "Assigned Sites" chip can hardly be seen; "Back" on the PPM assign page is always English; editing an asset asks for a manufacturer although it is optional when adding; a client user sees the "all companies" filter; the old `/clients/add` page is still there | M4 | Looked at in both languages |

A5 and M6 both change the app: whoever comes second starts from the other's merged code.

## Together

| # | What | Starts when |
|---|---|---|
| **T1** | Step 6, the full test: every role, web and phone, and the upgrade on a fresh copy of the live data. Moez takes the roles, Arafa the upgrade | Everything above is done |
| **T2** | The five "Checks that need the real server" in `docs/v2/PHASE-1-LOG.md` | A3 and A7 |
| **T3** | Step 7, the release, by `docs/v2/RELEASE-MANUAL.md` | T1 and T2 pass, and both say yes |

## Branches that are not needed any more

The list, and when each one may go, is in `docs/BRANCH-CLEANUP.md`.
