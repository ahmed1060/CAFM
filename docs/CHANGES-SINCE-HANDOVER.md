# What changed since we received the source code

**The system as the vendor delivered it, and as it is now.** Moez asked for this record on 26 Dec 2026. It is kept by everyone who changes the system: Moez, Arafa and their agents. The company summary is written from it, so every line must be true and must point to the change behind it.

- How each concept worked, in detail, and how to go back: `docs/CONCEPT-CHANGES.md` (CC) and `docs/v7/CONCEPT-CHANGES.md` (IC).
- What is left: `docs/STEPS.md`. The work day by day: `docs/v2/PHASE-1-LOG.md`, `docs/v7/WORKLOG.md`.

**Where the changes are today (30 Dec 2026).** Nothing below is on the live system. The live system still runs the vendor's code, and nothing goes live before the whole project is finished and tested (decision P9).

| Mark | Meaning |
|---|---|
| **Dev** | On `facility-version`, running on the development server, and in `facility-industrial` too. Phase 1 was signed on 29 Dec: "Stage sign-off" in `PHASE-1-LOG.md` |
| **V7** | On `facility-industrial` only. Tested on a laptop and in CI, not yet on the development server |
| **Open** | In a pull request that is not merged |

## The starting point

| Date | What we received |
|---|---|
| 8 Nov 2026 | The source code of the server and the web app: two archives, with no Git history |
| 11 Nov 2026 | The documentation and the server access |
| 18 Nov 2026 | The source code of the mobile app |
| 23 Nov 2026 | This repository begins with that code, unchanged: commit `6e43505` |

**How we know the first commit is what was delivered.** On 26 Dec 2026 its files were compared with the archives, by content: server 711 of 711 the same; mobile 350 of 350 (the signing key was left out on purpose); web 461 of 467, and the other 6 have the same names with folder letters in a different case (their content was not compared). So `git diff 6e43505` shows everything that was done since.

## In numbers

Measured from Git on 27 Dec 2026 at `85c5d72` with `python scripts/changes-since-handover.py`. Run it again to update the table.

| What | Received | Now |
|---|---:|---:|
| Backend tests | 117 | 744 |
| Web tests | 0 | 192 |
| Mobile tests | 1 | 166 |
| Database migrations | 111 | 170 |
| Tables the migrations create | 44 | 62 |
| Permissions | 97 | 109 |
| Workflows on GitHub (checks, deploy, app builds) | 0 | 4 |

276 commits (merges not counted) on 20 different days, 23 Nov to 27 Dec 2026. Files changed: server 700, web 472, mobile 210.

**Known security advisories in the packages we use**, both columns checked on 26 Dec 2026:

| Packages | Received | Now | With Laravel 13 (PR 134, open) |
|---|---:|---:|---:|
| Server (Composer) | 171, of them 3 critical and 45 high | 49, none critical: 10 medium or low, and 39 (5 of them high) listed as exceptions, because only the Laravel upgrade closes them | 0 |
| Web (npm) | 35, of them 4 critical and 19 high | 12, none critical; the 2 high are in test tools that users never receive | the same |

## How it was when we received it

From the full review of 23 Nov 2026 (`PROJECT_REVIEW.md`): **202 findings: 5 critical, 54 high, 99 medium, 44 low.** The 5 critical ones:

| Finding | What could happen | Closed by | Where |
|---|---|---|---|
| SEC-01 | A company admin could make themselves super admin, or take over any account | P1-09, PR 11 | Dev |
| SEC-02 | A user could open and change records of another company by their number | P1-10, PR 12 | Dev |
| FE-01 | The sign-in code was checked on the web page only; the server accepted the user without it | P1-12, PR 14 | Dev |
| MOB-01 | The mobile app did not check the server's certificate | P1-16, PR 33 | Dev |
| API-01 | A supervisor could not assign a corrective request from the mobile app | P1-20, PR 35 | Dev |

Also at that time: none of the server's tests could run from a fresh copy of the code, the web app did not build on Linux, and nothing was checked automatically.

## What changed

### Security

| Was | Now | Date | Change | Where |
|---|---|---|---|---|
| Records were opened by number, with no check of company or site | Every record is checked against the user's company and sites | 13 Dec | PR 10, 12 | Dev |
| Some pages of the server had no permission check; test pages were open with no sign-in | Every one needs its permission; the test pages are gone | 10–13 Dec | PR 6, 13 | Dev |
| Anyone could register, and choose their own role | Only an admin makes accounts | 10–17 Dec | PR 7, 20, 71 | Dev |
| A sign-in never ended, even after a password change | It lasts 7 days (30 with "Remember me"), and ends when the password changes or the user is suspended | 15 Dec | PR 18 | Dev |
| Photos and files were in a public folder, open for ever to anyone with the link | They are private, each link works 30 minutes, and a file is checked by its content (CC-21) | 15 Dec | PR 16, 17 | Dev |
| The mobile app wrote sign-in keys and replies to the phone's log | Release builds write none | 15 Dec | PR 33 | Dev |
| The emails that let a user set a new password opened a page the web app did not have | A page of its own, and "Forgot your password?" on the sign-in page | 27 Dec | PR 155 | Dev |
| Company settings, exports and import results had rules of their own | The same permissions as the company form, and a file opens only for the person who made it | 27 Dec | PR 143, 154 | Dev |
| Laravel 10, out of security support since February 2025 | Laravel 13, supported until March 2028 | 26 Dec | PR 134 | V7 |

### Corrective requests and work orders

| Was | Now | Date | Change | Where |
|---|---|---|---|---|
| A request had a fixed Work Order Type **and** a Department, and the two could disagree | One list, Department, edited by the company. It sets the SLA, who sees the request, the technicians and the reports (CC-8) | 17 Dec | PR 52 | Dev |
| One department list for all companies | Each company has its own; each site ticks the ones it offers (CC-8, CC-9) | 17 Dec | PR 51, 73 | Dev |
| A status could change to any other; a closed request could start again | Fixed steps, and nothing leaves Closed (CC-12) | 15 Dec | PR 27 | Dev |
| A request with no department was hidden from supervisors | Every request has a department, and one rule says who sees it (CC-10) | 17 Dec | PR 50, 53 | Dev |
| The user form listed every department, whatever site was chosen, and a supervisor's team was every technician of the site | The departments the user's sites offer, and the technicians of the supervisor's own departments (CC-32) | 27 Dec | PR 161 | Dev |
| Technicians could finish requests but not PPMs; supervisors could not assign PPMs | One permission for both kinds. History shows who acted for whom (CC-13) | 15 Dec | PR 22 | Dev |
| Where a site had no SLA, the times were unclear | The site's SLA, then the company's default, then "No SLA", left out of the on-time figures (CC-11) | 17 Dec | PR 50, 72 | Dev |
| A request sent to the wrong department stayed there | The department can change before assignment, the technician on hold or in review (CC-25) | 24 Dec | PR 97 | Dev |
| Whoever did the work could also take it off hold | Resuming is its own permission; the technician does not have it (CC-24) | 24 Dec | PR 95 | Dev |
| When a technician left, their work stayed with them and nobody was told | It goes back to the queue, or stays on hold, with a flag that it needs a technician (CC-18, CC-28) | 17–24 Dec | PR 55, 100 | Dev |
| Clients and site managers could not raise a request on the web: the site list was empty | They see their own sites only, and can (CC-16) | 23–24 Dec | PR 91 | Dev |

### Planned maintenance (PPM)

| Was | Now | Date | Change | Where |
|---|---|---|---|---|
| A PPM could be overdue at 12:01 AM on its own due day | "Due within (days)" says how long the work may take (CC-1) | 24 Dec | PR 93 | Dev |
| A late PPM was locked for good | It can still be assigned; the lock is a company setting (CC-2) | 24 Dec | PR 93 | Dev |
| The nightly run could skip a machine silently and move on to the next cycle | A plan that failed stays due and is tried again; every skip is logged; numbers never repeat (CC-5) | 15 Dec | PR 28 | Dev |
| A plan had no department, so every department saw its work | A department is required, and carried by every PPM (CC-4) | 17 Dec | PR 53 | Dev |
| Anyone could put a PPM on hold, for any reason and time | Two reasons, an expected end of 90 days at most, and an approval for the "other" reason (CC-23) | 24 Dec | PR 95 | Dev |
| The frequency was asked for on the plan and again on the checklist | On the plan only; the checklist shows it (IC-13) | 25 Dec | PR 114 | V7 |

### Industrial module (new)

| Was | Now | Date | Change | Where |
|---|---|---|---|---|
| One flat list of assets | Facility or Industrial; machine, unit and component; production lines; criticality A, B or C (IC-1, IC-2) | 9–22 Dec | S1 in `docs/v7/WORKLOG.md` | V7 |
| A PPM by the calendar only | By running hours, by calendar, or whichever comes first, counted for each machine from its counter (IC-3) | 13 Dec | S4 | V7 |
| No counter readings | Readings on the machine, a round for a whole line, a dashboard for each line, and the counter when a PPM is finished on the app | 13–24 Dec | S5, PR 112 | V7 |
| A client's list of machines was empty | The machine is picked or scanned; a site can require the scan (IC-6, IC-11) | 13–24 Dec | S2, PR 105, 112 | V7 |
| Parts asked for and parts used were two lists that never met | One list: requested, approved, issued, used (IC-7) | 13–22 Dec | S3 | V7 |
| No list of a machine's parts | A parts catalog for each machine, with stock and suppliers, filled from a file, on the web and the app (IC-8) | 23 Dec | Rows of 23 Dec in `WORKLOG.md` | V7 |
| No stock of spare parts | Each part's stock at each site, with a history of every change: counted, received, issued to a work order, returned. The last piece can't be promised or issued twice (IC-17) | 26 Dec | PR 137 | V7 |
| Six roles; whoever approved a part also handed it out | A seventh role, Store Keeper, tied to its site, with its own Warehouse page. Where there is one, the approver no longer issues (IC-18) | 26 Dec | PR 138 | V7 |
| Nobody was told that a spare part ran low | A reorder list for each site, with suppliers and an Excel file; the store keeper and the site manager are told once (IC-19) | 26 Dec | PR 139 | V7 |
| Our number for a machine was written in the serial number | An Asset ID of its own, unique in its site (IC-9) | 23 Dec | Rows of 23 Dec in `WORKLOG.md` | V7 |

### Sites, data and imports

| Was | Now | Date | Change | Where |
|---|---|---|---|---|
| Deleting a site hid it, and PPMs were still made for it | Archive first, with restore; deleting for good keeps the history (CC-14) | 15 Dec | PR 30 | Dev |
| Every site saw the whole category tree | Each site ticks the categories it uses (CC-27) | 24 Dec | PR 99 | Dev |
| One long "System Configuration" page, and "category" meant two things | A tab for each subject, with a search; a department's categories are "request categories" (CC-33) | 27 Dec | PR 162 | Dev |
| A link to a deleted user, client, site or work permit opened an empty page | The page says the record is gone, or that the user has no access to it, with a way back | 27 Dec | PR 167 | V7 |
| An incident's type and classification were picked separately and could disagree | One list of 16 types that sets the classification, with links to the machine, building and floor (IC-12) | 25 Dec | PR 113 | V7 |
| A work permit did not say what kind of work it covers | One of eight types on the permit (IC-14) | 25 Dec | PR 114 | V7 |
| The server, web and app each had their own copy of every list of statuses and types | One list from the server (IC-15) | 24 Dec | PR 115 | V7 |
| Importing the same file twice made the records twice | Nothing is added twice, and errors name the right row (IC-16) | 25 Dec | PR 120, 125 | V7 |

### Web and mobile

| Was | Now | Date | Change | Where |
|---|---|---|---|---|
| Much of the web was in English for an Arabic user | Every screen in Arabic, in the right direction; codes accept Arabic digits | 25 Dec | PR 122, 123, 128, 132 | V7 |
| The server gave the reason for a refusal in English only, in the app and on the web | In the user's language, Arabic or English | 27 Dec | PR 166 | V7 |
| Buttons and menus that the keyboard or a screen reader could not use; pale text | Usable by keyboard, named, and dark enough to read | 16–25 Dec | PR 44, 123 | Dev, the rest V7 |
| Dates written in three ways, and several pages wider than a phone's screen | One way for every date and time; the pages fit a phone, in Arabic and English | 26 Dec | PR 140 | V7 |
| Some buttons shown to roles that may not use them (a client saw "Complete" on a request), and a permission error on opening it | Each role sees only what it may do | 26 Dec | PR 140 | V7 |
| Permissions with short names and no explanation, some of them misleading | A "?" beside each says what it opens, in Arabic and English, and the names say what they do | 26 Dec | (this PR) | V7 |
| Seeing a list also allowed exporting it; editing a site also allowed deleting its buildings and changing its SLA | Export, delete, site SLA and production lines each have their own permission; only the technician's exports were taken away | 26 Dec | (this PR) | V7 |
| Ten permissions on the role's page changed nothing; only the super admin could change asset categories and task groups | The ten are off the page; categories and task groups are two permissions that can be given | 26 Dec | (this PR) | V7 |
| A technician could not report an incident, and in the app nobody else had the form | Every role can report one, in the app and on the web (IC-21) | 27 Dec | (this PR) | V7 |
| 1,690 KB of code loaded before the first web page | 1,281 KB, measured 16 Dec | 16 Dec | PR 43 | Dev |
| Many lists loaded every row | 100 rows a page at most; large exports run in the background | 17–18 Dec | PR 60, 79, 80 | Dev |
| Invented figures, users and switches on the mobile pages | Real data only, and tabs by what the user may do (CC-29) | 24 Dec | PR 102, 104 | Dev |
| Mobile: a wrong field signed the user out, and deleting the account failed | Both work | 15 Dec | PR 35 | Dev |
| Notifications went to people who could not open the record; no SLA breach alerts | They go to those who can act, in Arabic and English, with breach alerts (CC-20) | 17–24 Dec | PR 56, 101 | Dev |
| The server answered in several shapes, and wrote most times with no time zone | One shape for every read, and times with their zone for the web (D22). The app's old fields stay until its next build | 26 Dec | PR 136 | V7 |
| In the app only a client could raise a request; the other roles had to use the web | Every role that has the permission can raise one from the app; an admin picks the site first (IC-22) | 28 Dec | PR 180 (`v2`), 170 | Dev |
| In the app a request could only be assigned, by a supervisor and while new; closing it, sending it back or changing its technician was on the web, and a site manager had no list of requests | Supervisor, site manager and admin run a request from the phone with the web's steps, each by its permission (CC-35) | 28 Dec | PR 186 (`v2`), 182 | Dev |
| Every active account could sign in to the web, and nothing on the user said where they work | Two boxes on the user, Web and Mobile app; closing one signs the user out there on the next call (IC-23) | 28 Dec | PR 171 | V7 |
| Opening a page while the server was being updated showed the sign-in page, as if signed out | The page says the system is being updated, keeps the user signed in and opens by itself | 28 Dec | PR 169 | Dev |
| A request's pictures were on its web page at three statuses only, and the technician's and supervisor's pages in the app did not show them | They are shown at every status, on the web and in the app, to everyone who may open the request (CC-36) | 28 Dec | PR 190 | Dev |
| After several wrong passwords a user had to wait, and nobody could let them in sooner | The super admin has "Unlock sign-in" on the user's page (CC-37) | 28 Dec | PR 191 | Dev |

### How the system is built, tested and run

| Was | Now | Date | Change | Where |
|---|---|---|---|---|
| Nothing was checked automatically | Every pull request runs the tests of the server, web and app, and a security check of the packages | 10–23 Dec | PR 4, 21, 46 | Dev and V7 |
| A push to the vendor's main branch went straight to the live system, with no test and no backup | Our deploy takes a backup, checks the release and has a way back. A merge into `v2` updates the development server by itself: 21 of 22 runs succeeded, 20 to 24 Dec (CC-22) | 15–20 Dec | PR 29, 85 | Dev |
| The server's setup was not written anywhere in the code | It is kept as files in `deploy/`, and the development server is set up from them | 15–20 Dec | PR 23 | Dev |
| No release instructions | `RELEASE-MANUAL.md`, and an upgrade tried on a copy of the live database | 17–25 Dec | PR 67, 103, 117 | Dev |

## Waiting

| What | State | Change |
|---|---|---|
| Laravel 13 (by way of 12) | Tested on a laptop; merged after Phase 1 is in `main` | PR 134 |
| One shape for the server's replies: the mobile app's part | After the phone tests; the server and the web are built (Open) | `docs/v2/API-STANDARDS.md` |
| Warehouse: the keeper's role, its own page, reorder, transfer between sites | Design approved by Moez, 25 Dec; part 1 of 5 is built (Open) | `docs/v7/WAREHOUSE-DESIGN.md` |

## Keeping this file up to date

**The rule:** a change that a user, an admin or the company would notice gets a row here **in the same pull request**. That covers a feature, a rule, a screen, a security fix, and how the system is run. It holds for Moez, Arafa and every agent.

1. **Look at the code first.** "Was" is what the delivered code did: check it with `git show 6e43505:<path>`. The mobile app was in `Mobile App/tameer_client-v2/`. Write only what you saw, never from memory.
2. **One row a change**, in its area: Was, Now, Date, Change (the pull request) and Where (Dev, V7 or Open).
3. **Something that changes again:** edit its row, don't add a second one. "Was" stays as delivered.
4. **A change merged into `v2`** gets its row when `v2` is brought into `v7-industrial`, because this file lives there until step 3 of `STEPS.md`.
5. **When a change moves** (merged, on the development server, live), update its "Where".
6. **Numbers come from the script**, with the commit they were measured at. Never type one by hand.
7. No vendor, client or person's data; no server addresses.

Small fixes, tests and documents need no row: the logs hold them.
