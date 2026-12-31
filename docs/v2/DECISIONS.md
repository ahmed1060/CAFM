# V2 Decisions (owner-approved)

These are settled. An agent implementing V2 follows them and **does not re-open them**. If a task seems to need a different decision, stop and ask the owner (see `AGENTS.md`).

Source: the review conversation and documents of 23 Nov – 10 Dec 2026 (`PROJECT_REVIEW.md`, `docs/review/12-fix-plan-addendum.md` decision log, `docs/review/13-roles-and-permissions.md`, `docs/review/15-production-findings.md`).

## Program

| # | Decision | Date |
|---|---|---|
| P1 | The work builds **V2** on the current codebase. **V1** (live) stays with the vendor, unchanged, until V2 is released and replaces it. Live problems are reported to the vendor; V2 designs them out. | 30 Nov |
| P2 | **Three phases:** (1) fix, enhance and stabilise; (2) prepare the system for the new modules; (3) build the new modules. Then the V2 release checklist (`12-fix-plan-addendum.md` section 7). | 26 Nov |
| P3 | **Team:** two full-stack developers. Estimates are in developer-weeks. Phase 1 is done by Arafa (Ahmed Hossam) with Codex; Phase 2 (with the industrial module) by Moez with Claude. | 29 Nov, 10 Dec |
| P4 | **The live Vitality pilot waits until Phases 1 and 2 are done.** The industrial module is built on branch `v7-industrial`. **Changed 25 Dec (Moez): there is no separate demo; see P9.** | 26 Nov, 9 Dec, 25 Dec |
| P5 | No client data in the repository (seeders, tests, docs). Client data goes in through the system's Excel templates on a server. | 9 Dec |
| P6 | **Branches and merge order:** Phase 1 on `v2-phase1` (Arafa with Codex) merges into `main` **first**; Phase 2, with the industrial module, on Moez's branch (`v7-industrial`) merges **after**, once it has brought in `main` with Phase 1. Each final merge is a pull request reviewed by the other developer. Details: `docs/v2/BRANCHING.md`. | 10 Dec |
| P7 | **Phase 1 is developed and tested in Codex cloud** (environment in `CODEX-SETUP.md`; automated tests on MySQL 8). **At the end of each stage (0–7) the owner deploys `v2-phase1` to the development server and tests it** with that stage's section of `docs/v2/DEV-SERVER-TEST.md`; the next stage starts only after the stage is signed off in `PHASE-1-LOG.md` (by whom: P10). P1-43 adds a full regression and a full upgrade rehearsal before merging into `main`. No local Docker setup. Agents never deploy (rule 1). **Changed 15 Dec (owner): one dev-server test after all of Phase 1, not one per stage;** stage gates no longer stop the work, and every stage's checks run together after P1-43. | 10 Dec (replaces the same-day Docker decision and the test-only-at-the-end version); 15 Dec |
| P8 | **After all three phases are finished, overhaul and expand the audit log (system log).** Planning only for now: nothing is built for it in Phases 1–3 beyond what their tasks already log. The scope is written when Phase 3 is done. In scope (owner, 15 Dec): the three "Recent activity" cards, which read the same `system_logs` table: the user page (that user's own last 25 actions), the web dashboard home (last 5 actions by anyone in the selected sites; with no site picked a super admin sees every site or the picked company, an admin their assigned sites, a site manager and everyone else only their current site) and the manager home (last 5 work-order actions in the current site). Out of scope (owner, 15 Dec): the "Audit Trail" card on the corrective request details page stays as it is. | 15 Dec |
| P9 | **The goal is the whole system, not a demo** (Moez, 25 Dec). All phases with their improvements are finished and tested on the development server first; **nothing goes to production before that**. The order is in `docs/STEPS.md`. Older documents and log rows that say "V7 demo" mean the industrial module on `v7-industrial`. | 25 Dec |
| P10 | **Stages are signed by name** (Moez, 25 Dec): Arafa (Ahmed Hossam, GitHub `ahmed1060`) or Moez (GitHub `euphron123`) writes their name and the date in "Stage sign-off" after the stage's checks passed on the development server. It needs no permission on GitHub. An agent never signs. **27 Dec (Arafa):** the two people who may sign are named here; "the owner" in the older sign-off lines now reads "Arafa or Moez". **Checks that need the real server (Arafa, 27 Dec):** a stage may be signed while these are open; the five are named under "Stage sign-off" and all must pass before go-live. **An agent may prepare the signature (Arafa, 27 Dec):** once the stage's checks have passed, it may open a sign-off pull request that fills in the stage's row. The named signer reviews it and presses Merge on GitHub themselves, and that press is the signature. An agent never merges a sign-off pull request, not even on a yes in chat. The steps are in `PHASE-1-LOG.md` under "How to sign". | 25 Dec; 27 Dec |
| P11 | **Five long-lived branches after Phase 1 is signed** (Moez and Arafa, 28 Dec): `myclicx-version` (the code as received, closed), `facility-version`, `facility-industrial`, `dev` (deploys itself to the development server) and `production` (deploys itself to the live server, after a press of approval and a backup). Every feature is built on a branch of its own, goes into its version, then to `dev` to be tried on the web and the app, and only then to `production`. Production takes Facility or Facility/Industrial, as they decide. The five rules and the change-over: `docs/v2/BRANCHING.md`. **Replaces P6 from that day**; until then P6 holds. P9 stands. | 28 Dec |
| P12 | **Deleting a corrective request is for the super admin only**, fixed in the code and not a permission on the Roles screen. How it is built: `docs/WORK-SPLIT.md` (A9). | 28 Dec (Moez, asked for by Arafa) |
| P13 | **`facility-version` holds the Facility system and the general features Moez chose, and nothing industrial**: no industrial screens, tables or code, not even switched off. It begins as `v2`, and the features in `docs/v2/GENERAL-FEATURES.md` are moved onto it one pull request at a time. Starting it from the complete version with a setting that closes the industrial part was offered and refused. | 28 Dec (Moez) |
| P14 | **"Phase 1 passed" may be signed while the points that need the live server are open.** They are listed under "Before go-live" in `docs/v2/PHASE-1-LOG.md`, and every one must pass before any user is let in. | 28 Dec (Moez) |
| P15 | **Facility is finished first on the development server; Industrial goes on locally until then.** The development server stays on Facility while the general features in `docs/v2/GENERAL-FEATURES.md` are moved and tried there one by one. Each one then reaches `facility-industrial` by merge, which is tested on the laptop. When the list is done, the server switches once to Industrial, on a copy of the Facility database, and every role is tried there (`deploy/DEVELOPMENT-DATABASES.md`). A showing to a client before that is from the laptop. Replaces the order in which A5 and the first Industrial deploy came before the general features. | 30 Dec (Moez) |
| P16 | **The target now is the whole plan finished on the development server, with everything tried there and working.** The live server, the release and the stores (A3, T2 to T5 in `docs/WORK-SPLIT.md`, and the upgrade on a copy of the live data in T1) are not being worked on, and nothing waits for them. Going to production is a decision of its own, taken after that. | 31 Dec (Moez) |
| P17 | **The plant's missing answers and data do not stop the work.** What is missing is filled with made-up test data, so that the pilot machine and the industrial screens can be finished and tried. Each test record is marked so that it can be found and deleted when the real data comes: its name starts with `TEST -` in English and `تجربة -` in Arabic, its code or number starts with `TEST-`, and where only one value of a real record is made up, its notes say `TEST VALUE:` and which one. No client data goes into the repository, as before. | 31 Dec (Moez) |
| P18 | **Facility is finished completely before the switch, then Industrial.** "Finished" means every item tried by each role it concerns, on the web and the phone, and **every problem found is fixed, small ones too**; nothing is left over. Only a new request may wait, if Moez says so. The work that serves both versions (A1, A2, A6 to A10, M7) is done on `facility-version` and tried on the development server, then merged into `facility-industrial`. After that the server switches once, and Industrial is finished the same way (M6, M8, and everything again by role). Changes the place of the switch in P15, which came right after the general features. | 31 Dec (Moez) |
| P19 | **The parts catalog, the stock, the warehouse and the store keeper (row 19) stay in Industrial only.** They were made for a machine's parts. If Facility needs something like it one day, it is thought through then, from the start. Facility keeps the list of spare parts on a work order (row 18). Changes P13, which had chosen all 19 rows. | 31 Dec (Moez) |
| P20 | **The present live system is not changed before the upgrade.** What was planned for it in January goes out with the Facility version, when that is decided (P16). | 31 Dec (Moez) |

## Work type and departments

| # | Decision | Date |
|---|---|---|
| D1 | **"Work Order Type" (service type) and department are one concept: Department.** One **per-company, editable** list, labelled **"Department"** on screen. Each department has its own editable **categories** (labelled **"Category"**), replacing the fixed Maintenance categories. The department decides the SLA, visibility, technician lists, notifications and reports. The hard-coded service-type list goes away; old records keep their old value for history. | 29 Nov |
| D1a | **Each site ticks which departments it offers** (all by default). Request forms and pickers show only departments offered at the site. **Built in P1-31 (17 Dec):** existing sites and new sites offer every department; codes MNT/CLN/PST/LND/SEC/TRN and classes (Maintenance Hard, the other five Soft) were filled in by the migration, and admins can change them. | 29 Nov |
| D1b | **No staff-only (hidden) departments.** The system is for internal use and client users exist for transparency, so clients see every department their site offers. | 29 Nov |
| D1c | Two teams for the same service at **different** sites need no second department: site membership already separates them. | 29 Nov |
| D5a | **A company has a default SLA per priority** (response and fix times, during and after working hours). It applies when the site has no SLA for that department and priority; the site's own SLA always comes first. With neither, the request has **no SLA**: no deadline, shown as "No SLA" and left out of on-time counts. The default **starts empty**; a super admin or that company's admin fills it in. When SLAs move to departments (P1-31) the same fallback stays. The settings screen is Track B. | 15 Dec |
| D2 | **Departments belong to a company** (`departments.company_id`). Only that company's admins (and the super admin) manage them. **On the move (owner, 17 Dec): every company gets its own copy of all of today's departments**, so nobody loses a department they expect; admins delete the ones they don't need. A deleted department is copied only to the companies that still use it. A new company starts with its own Maintenance department. | 26 Nov, 17 Dec |
| D3 | **A PPM plan has a department** (and an optional category). Every work order it generates inherits them. A machine needing two trades gets one plan per trade. **Built in P1-32 (17 Dec):** the department is required on the plan form and the import; moving a plan moves its open orders and unassigns technicians outside the new department; finished orders keep theirs. | 26 Nov |
| D4 | **Company admins see only their own departments' work**, like supervisors. Site managers and the super admin keep site-wide or global visibility. **Built in P1-32 (17 Dec)** for both work-order types and PPM plans (lists, counts, dashboards, show, actions, technician picks and notifications). | 26 Nov |
| D5 | **All existing data belongs to the Maintenance department.** Backfills set Maintenance where a department is missing, and the first department mapping sends everything to Maintenance, so users see no change on day one. | 26 Nov |
| D7 | **A checklist is offered at one or more sites** (owner, 17 Dec, P1-33). A checklist for one asset stays on that asset's site. A checklist for a category can be offered at several sites: the super admin picks from any company, a company admin or supervisor only from sites they can access. Anyone with one of its sites sees it and can use it in that site's PPM plans; changing or deleting it (or its tasks) needs all of its sites, so a checklist shared across companies is changed by the super admin only. Old checklists with no site stay visible to the super admin only until they get a site. A site can't be taken off a checklist while PPM plans there still use it. | 17 Dec |

## Who does the work

| # | Decision | Date |
|---|---|---|
| D6 | **One `work_orders.execute` permission for correctives and PPMs** (respond, start, hold, resume, complete, tick tasks, log parts) and **`work_orders.act_on_behalf`**. | 26 Nov |
| D6a | **Technicians act only on work assigned to them.** No self-claiming of unassigned work. | 26 Nov |
| D6b | **Supervisors, site managers and admins may act on behalf** of the assignee. The action is written to the status history and system log as "by X on behalf of Y". No reason is asked for (owner, 15 Dec: was "a reason is mandatory"). | 26 Nov, changed 15 Dec |
| D6c | **Clients close or reopen only requests they reported.** (In production, client users currently have no close or reopen permission; the rule applies whenever they're given it.) | 26 Nov |

## Roles and permissions

| # | Decision | Date |
|---|---|---|
| R0 | The seeded role lists (`PermissionEnum::for*Role()`) **mirror the production Roles screen of 26 Nov 2026**, except that client users don't have `work_orders.edit` (R8). Matrix: `docs/review/13-roles-and-permissions.md`. | 26–30 Nov |
| R1–R7, R9, R10 | These production role settings are **intended** (owner, 29 Nov):<ul><li>technicians can't create correctives or report incidents</li><li>technicians can edit correctives</li><li>site managers can't view sites or users</li><li>admins can list but not open sites</li><li>only supervisors create PPM plans</li><li>only the super admin manages users, sites, companies and departments</li><li>technicians have no dashboard home page</li><li>clients can't close, reopen or edit requests, nor view assets, sites or PPMs</li></ul> | 29 Nov |
| R11 | **Site managers and client users can list sites** (`sites.view_list`; owner, 7 Dec). This replaces R1–R7 for the site list only: they see the sites they belong to, so they can pick one on a request, and still can't open a site's page. | 7 Dec |
| R12 | **Every role can report an incident** (Moez, 27 Dec). This replaces R1–R7 for incidents only: technicians get `incidents.create`. The Roles screen can still take it from a role. | 27 Dec |
| R8 | **Client users must not complete PPMs:** `work_orders.edit` is removed from client_user (unticked in production 30 Nov; removed from the seed). | 29–30 Nov |
| R-mig | **Role and permission changes ship as idempotent migrations** that add or remove specific permissions. They never re-sync whole roles over customisations. | 26 Nov |

## Data, imports and machines

| # | Decision | Date |
|---|---|---|
| L1 | **Asset location is the site, by design.** No building or floor fields on assets. Generated PPM work orders keep the site and leave building and floor **empty**, instead of using the site's first building and floor. | 30 Nov |
| L2 | **Work orders the PPM generator makes are created by a hidden System account** (one per installation, no role, site or company, can't sign in or reset its password, left out of user lists and stats). **The PPM plan itself records the real person who created it and who last edited it**; the System account is never a plan's creator or editor. Plans made before 15 Dec 2026 show both as empty. | 15 Dec |
| D1 | **Deleting a site happens in two steps.** The first delete **archives** it: everything under it stops (PPM plans pause), its history stays readable and it can be restored; on restore only what the archive stopped starts again. Deleting it **again while archived** deletes everything under it (assets, buildings, floors, zones, units, plans, memberships). Work orders, incidents and permits are kept either way. | 15 Dec |
| D2 | **Only the super admin sees an archived site**, in the archive list, and only the super admin restores it or deletes it for good. Company admins and everyone else no longer see it. | 15 Dec |
| D3 | **Open work orders freeze when their site is archived**: the SLA is on hold and they carry on normally when the site is restored (the frozen time is added to the SLA). Users keep their membership while the site is archived; a user whose current site it was moves to another of their sites, and one with no other site can't sign in until it's restored or they're added elsewhere. | 15 Dec |
| D4 | **A company can't be deleted while it still has sites** that aren't archived or deleted. | 15 Dec |
| D5 | **Automatic PPM work orders are made only for sites that are Active or Under maintenance.** Inactive, Pending onboarding, archived and deleted sites get none. | 15 Dec |
| D6 | **A deleted user's email and employee ID, and a deleted asset's serial number, can be used again** by a new record. The deleted record keeps its history and its own value. Numbers the system makes itself (work orders, incidents, checklists, site and category codes) are never reused. | 15 Dec |
| D8 | **An inactive site is read-only** (owner, 17 Dec, P1-34). People still open it, read its history and finish the work orders already open there, but nothing new is made there: no request, asset, incident, PPM plan or work permit, and no record moves into it. Under maintenance and Pending onboarding are not inactive. | 17 Dec |
| D9 | **An asset never moves to another site** (owner, 17 Dec, P1-34). Its site is fixed once it is created, on every path (form, API, import, code). A machine that really moves is a new asset at the new site. | 17 Dec |
| D10 | **Deleting a PPM plan removes its work orders that nobody started** (Submitted or Assigned), with a system log for each, and is **refused while any of its orders is started** (Responding, In progress, On hold, Pending review). Closed orders stay as history. (Owner, 17 Dec, P1-34.) | 17 Dec |
| D11 | **A user who leaves hands their open work orders back to the queue.** Suspending or deactivating them, deleting them, changing their role away from technician, or taking a site off them sends their open orders (at that site) back to Submitted with no technician, with a history row and a system log. A technician or client user belongs to one site. (Default told to the owner, 17 Dec, P1-34.) | 17 Dec |
| D12 | **A site stays in its company.** `company_id` can't change after the site is created. The owner decided on 17 Dec that a site never moves to another company, so there is no "transfer a site" action, not even for the super admin. (P1-34, 17 Dec.) | 17 Dec |
| D13 | **Notifications reach the people who can open the record and act on it.** A site's notifications go to supervisors, site managers, company admins and super admins whose current site or site membership is that site; company admins and supervisors get work-order news and summary figures only for their own departments. The site manager chosen on a site becomes a member of it. Each work-order step after assignment tells the people who act next, nobody is told about their own action, and the hidden System account sends what no person did. SLA breach alerts run every 5 minutes and alert once per breach, again only if the deadline moves. (P1-35, 17 Dec.) | 17 Dec |
| D14 | **A PPM is due within a number of days, counting its due day.** The plan's "Assign Due Date (Days)" is now "Due within (days)": suggested by frequency (Daily 1, Weekly 1, Monthly 3, Quarterly 9, Yearly 36), changed freely by the user from 1 up to the plan's cycle, and empty means the due day only. A PPM is overdue from the day after its last day. **A late PPM can still be assigned.** A company may turn the old lock on in Settings; it is off by default. Before and after: `docs/CONCEPT-CHANGES.md`, CC-1 and CC-2. | 23 Dec |
| D15 | **Every change to an existing concept is recorded** in `docs/CONCEPT-CHANGES.md`, in the same pull request: how it was, how it is, why, and how to go back. | 23 Dec |
| D16 | **Resuming work on hold is a permission of its own, `work_orders.resume`** (Moez, 24 Dec), for PPMs and correctives. Super admin and supervisor have it by default, the technician doesn't; starting or finishing work on hold needs it too, and changing its technician doesn't end the hold. It takes "resume" out of D6 (`work_orders.execute`). Before and after: `docs/CONCEPT-CHANGES.md`, CC-24. | 24 Dec |
| D17 | **A corrective request can change department while it waits for assignment, and technician while on hold or in review** (Moez, 24 Dec). The move may go to any department its site offers, also by supervisors and company admins (before, only between their own departments, P1-29). Before and after: `docs/CONCEPT-CHANGES.md`, CC-25. | 24 Dec |
| D18 | **A required drop-down with one choice is selected by itself and dimmed**, on the web; never on optional fields or filters (Moez, 24 Dec). `docs/CONCEPT-CHANGES.md`, CC-26. | 24 Dec |
| D19 | **Each site has its own list of asset categories**, ticked out of the one shared tree, as with departments (Moez, 24 Dec). Every site starts with the whole tree; saved records keep their category. `docs/CONCEPT-CHANGES.md`, CC-27. | 24 Dec |
| D20 | **Work on hold stays on hold when its technician is no longer available**, and every request or PPM that lost its technician this way is flagged until someone is assigned (Moez, 24 Dec). It changes D11 for work on hold. `docs/CONCEPT-CHANGES.md`, CC-28. | 24 Dec |
| D22 | **One shape for the server's replies, on `/api/v1`** (Moez, 26 Dec): new fields beside the old ones, no `/api/v2`; an old app build is blocked only at the last step, with a message and a link to the update. `docs/v2/API-STANDARDS.md`. | 26 Dec |
| X1 | **Imports and exports are Excel only** (`.xlsx`/`.xls`). Web import forms stop offering CSV; exports stay `.xlsx`. | 30 Nov |
| M1 | **Machine on corrective requests:** the requester *may* pick or scan the machine, and staff can correct it later (option c). | 30 Nov |
| M2 | **Per-site "Require machine scan"** (yes/no, default no, in Site details). When yes, requests in that site's **Hard-service** departments need a **QR scan**; picking from the list is not enough. Soft-service departments never require it. **Staff** (supervisor, site manager, admin) may pick from the list when a sticker is damaged, with a note. The QR holds the asset id, so the lookup must return only machines at the user's site. | 30 Nov |
| A1 | **Asset domain (Facility / Industrial), machine → unit → component, production lines per site and criticality** are designed and built on the V7 track (S1, `docs/v7/S1-asset-type.md` on `v7-industrial`). Phase 1 does not build or change them. | 9 Dec |

## Production (V1) and release

| # | Decision | Date |
|---|---|---|
| V1a | Live issues (public phpMyAdmin, PHP executing under `/storage`, debug mode, real client IP, origin TLS, queue consumers, backups) are **reported to the vendor**. V2 designs them out (Phase 1, P1-37/P1-38). | 30 Nov |
| V1b | The seeded super-admin password on V1 has been changed by the owner. | 30 Nov |
| V1c | Debug mode stays on in V1 while testing. For V2 it is switched off in the release checklist (7.1). | 30 Nov |

## Industrial review (owner's document of 23 Nov)

| # | Decision | Date |
|---|---|---|
| IR | Corrections C1, C3, C4 and C5 approved; **C2 withdrawn** (site-level location, L1). Gaps G1–G8 and G10–G13 approved; **G9 (AI drafting of maintenance rules) deferred**. | 30 Nov |

## Deferred (don't implement without a new decision)

- AI drafting of maintenance rules: provider, cost, whether OEM manuals may be sent outside.
- Pilot decisions:
  - the pilot machine's asset ID
  - the counter behind each rule
  - the OEM anchor and reset behaviour
  - the deadline after a threshold is crossed
  - who enters and corrects readings
  - what happens when several thresholds are missed
  - job-specific permits and who approves them
  - how live machine data is read
  - who the warehouse keeper is
