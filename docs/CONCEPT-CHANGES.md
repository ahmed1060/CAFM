# Concept changes: what it was, what it is now, and how to go back

This file records every **concept** of the system that already existed and that we changed: a rule, a cycle or a word that people rely on. It has two uses:

1. If a change turns out to be wrong, this page says how it worked before and how to get back to it.
2. Later, the guide to the whole system is written from these pages.

It is not a list of every fix. Fixes are in `docs/v2/PHASE-1-LOG.md`, the owner's decisions are in `docs/v2/DECISIONS.md`. The industrial (V7) concepts are in `docs/v7/CONCEPT-CHANGES.md` on `v7-industrial`.

## The rule

**A change to how an existing concept works adds or updates an entry here, in the same pull request.** Copy the shape of the entries below: Before, Now, Why, Flow, Where in the code, Going back. A brand-new feature that changes nothing old doesn't need one, unless it replaces something. Give the next free number (`CC-n`) and never use a number again. If a change is undone, keep the entry and write "Undone on <date>, because …" at its top.

## Going back: read this first

- **Before anything, take a database backup.** Every deploy makes one (`cafm-backup --pre-deploy`, see `deploy/README.md`).
- **Code** goes back with `git revert -m 1 <merge>` or `git revert <commit>` on a branch, then a pull request like any other change. The commit is named in each entry. Later work may be built on it, so expect to fix conflicts and run the tests.
- **Data** goes back with a **new migration**, never by editing or deleting an old one. `php artisan migrate:rollback` undoes the *latest batch*, which may hold other changes too: use it only right after a deploy.
- The entries mark each change:
  - 🟢 **Easy:** a setting, a permission or one commit.
  - 🟡 **With care:** later work is built on it, or rows need a new migration.
  - 🔴 **Needs the old backup:** the data was reshaped. The old values can't be worked out again from the new ones.

## The two main cycles today

**Corrective request**

```
Request raised (site, department, priority) ── SLA times set from the site, or the company default, or none
   Submitted ─ assign ─> Assigned ─ respond ─> Responding ─ start ─> In progress ─ complete ─> Pending review ─ close ─> Closed
                                                       │   ▲                                        │
                                                    hold   resume, supervisor (CC-24; SLA moves)    ├─ same technician ─> Reassigned ─> start again
                                                       ▼   │
                                                      On hold
   While Submitted, the department can change. On hold or in review, another technician can be assigned (CC-25).
```

**PPM (planned maintenance)**

```
Plan (site, department, assets, checklists, frequency, start date, due within days)
   │  every night, when the plan's next due date arrives
   ▼
One work order per asset, with its own copy of the checklist tasks ── the plan's next due date moves one cycle on
   Submitted ─ assign ─> Assigned ─ start ─> In progress ─ all tasks + photo ─> Closed
   │                                               │   ▲
   │                       hold (reason + expected end) resume, supervisor (CC-24)
   │                                               ▼   │
   │                                              On hold ── spare part: time stops at once
   │                                                      ── other reason: time runs until a supervisor approves, then stops from the request (CC-23)
   │                                                      ── expected end passes: time runs again, supervisor alerted
   │
   └─ the last allowed day passes ─> also marked Overdue (it can still be assigned, unless the company locks late PPMs)
      "Time" here is both the SLA deadlines and the date that marks the PPM Overdue.
```

## Index

| # | Concept | Changed | Going back |
|---|---|---|---|
| [CC-1](#cc-1) | When a PPM is overdue | 24 Dec 2026 | 🟢 |
| [CC-2](#cc-2) | Assigning a late PPM | 24 Dec 2026 | 🟢 setting |
| [CC-3](#cc-3) | A PPM's Service (Soft or Hard) | 23 Dec 2026 | 🟢 |
| [CC-4](#cc-4) | A PPM plan has a department | 17 Dec 2026 | 🟡 |
| [CC-5](#cc-5) | How PPM work orders are made and numbered | 15 Dec 2026 | 🟡 |
| [CC-6](#cc-6) | What a PPM work order holds: tasks, assets, place | 15–17 Dec 2026 | 🟡 |
| [CC-7](#cc-7) | Deleting a PPM plan | 17 Dec 2026 | 🟢 |
| [CC-8](#cc-8) | Work Order Type became Department | 17 Dec 2026 | 🔴 |
| [CC-9](#cc-9) | Departments belong to a company | 17 Dec 2026 | 🔴 |
| [CC-10](#cc-10) | Who sees a work order | 15–17 Dec 2026 | 🟡 |
| [CC-11](#cc-11) | SLA times, and "No SLA" | 15 Dec 2026 | 🟡 |
| [CC-12](#cc-12) | The order of work-order statuses | 15 Dec 2026 | 🟢 |
| [CC-13](#cc-13) | Who carries out a work order | 15 Dec 2026 | 🟡 |
| [CC-14](#cc-14) | Deleting a site | 15 Dec 2026 | 🟡 |
| [CC-15](#cc-15) | Inactive sites, and what never moves | 17 Dec 2026 | 🟢 |
| [CC-16](#cc-16) | Who can list sites | 23 Dec 2026 | 🟢 |
| [CC-17](#cc-17) | Accounts and signing in | 10–15 Dec 2026 | 🟡 |
| [CC-18](#cc-18) | When a user leaves | 17 Dec 2026 | 🟢 |
| [CC-19](#cc-19) | Using an email or serial number again | 15 Dec 2026 | 🟡 |
| [CC-20](#cc-20) | Who gets a notification | 17 Dec 2026 | 🟢 |
| [CC-21](#cc-21) | Photos and files | 15 Dec 2026 | 🟡 |
| [CC-22](#cc-22) | How a change reaches the development server | 20 Dec 2026 | 🟢 |
| [CC-23](#cc-23) | Putting a PPM on hold | 24 Dec 2026 | 🟡 |
| [CC-24](#cc-24) | Who resumes work on hold | 24 Dec 2026 | 🟢 |
| [CC-25](#cc-25) | Moving a corrective request to another department or technician | 24 Dec 2026 | 🟢 |
| [CC-26](#cc-26) | A required drop-down with one choice fills itself | 24 Dec 2026 | 🟢 |
| [CC-27](#cc-27) | Each site has its own list of asset categories | 24 Dec 2026 | 🟢 |
| [CC-28](#cc-28) | Work whose technician is no longer available | 24 Dec 2026 | 🟢 |
| [CC-29](#cc-29) | What the mobile app shows an admin and a client | 24 Dec 2026 | 🟢 |
| [CC-30](#cc-30) | A department or checklist in use can't be deleted | 25 Dec 2026 | 🟢 |
| [CC-31](#cc-31) | What "Completed Corrective" counts | 25 Dec 2026 | 🟢 |
| [CC-32](#cc-32) | A user's departments follow their sites; a supervisor's team follows their departments | 27 Dec 2026 | 🟢 |
| [CC-33](#cc-33) | One settings tab for each subject; a department's categories are "request categories" | 27 Dec 2026 | 🟢 |
| [CC-34](#cc-34) | Who can raise a request from the app | 28 Dec 2026 | 🟢 |
| [CC-35](#cc-35) | Assigning, closing and sending back a request from the app | 28 Dec 2026 | 🟢 |
| [CC-36](#cc-36) | A request's pictures are shown at every status | 28 Dec 2026 | 🟢 |
| [CC-37](#cc-37) | The super admin lets a locked user sign in again | 28 Dec 2026 | 🟢 |
| [CC-38](#cc-38) | An incident has one type, which sets its classification | 30 Dec 2026 | 🟢 |
| [CC-39](#cc-39) | Every role can report an incident | 30 Dec 2026 | 🟢 |
| [CC-40](#cc-40) | Where the names of statuses and types come from | 30 Dec 2026 | 🟢 |
| [CC-41](#cc-41) | How often a checklist runs | 30 Dec 2026 | 🟢 |
| [CC-42](#cc-42) | The type of a work permit | 30 Dec 2026 | 🟢 |
| [CC-43](#cc-43) | Permissions that opened more than their name says | 30 Dec 2026 | 🟢 |
| [CC-44](#cc-44) | Who may use the mobile app, and its tabs | 30 Dec 2026 | 🟢 |
| [CC-45](#cc-45) | Where a user may work: web, mobile or both | 30 Dec 2026 | 🟢 |
| [CC-46](#cc-46) | One list of spare parts on a work order | 30 Dec 2026 | 🟢 |
| [CC-47](#cc-47) | Nobody deletes their own account from the app | 31 Dec 2026 | 🟢 |
| [CC-48](#cc-48) | Every change leaves a line, and the super admin reads them on a screen | 31 Dec 2026 | 🟡 |
| [CC-49](#cc-49) | Only the super admin deletes a corrective request, with a reason | 31 Dec 2026 | 🟢 |
| [CC-50](#cc-50) | One person can have more than their role | 31 Dec 2026 | 🟡 |
| [CC-51](#cc-51) | An import is for one site, chosen first | 31 Dec 2026 | 🟡 |
| [CC-52](#cc-52) | The app says its version, and an old one can be asked to update | 31 Dec 2026 | 🟡 |
| [CC-53](#cc-53) | An asset's status and maintenance dates follow its work orders | 31 Dec 2026 | 🟡 |

---

# PPM

<a id="cc-1"></a>
## CC-1 · When a PPM is overdue

**Changed** 24 Dec 2026, by Moez's decision (23 Dec). 🟢

**Before.** The plan had an optional number called "Assign Due Date (Days)". It was meant as the time to *assign a technician*, but it also decided when the PPM was late:

- **Empty:** the PPM was overdue at 12:01 AM **on its own due day**, before anyone could start. PPMs finished on the due day also counted as **late in the SLA reports**.
- **0:** the same, and nobody could be assigned to it from that minute (CC-2).
- **N:** overdue after N days.
- Any number up to 3,660 was accepted, so a daily PPM could stay "on time" for ten years.
- Five places in the code each had their own copy of the rule, and one (the site page) was already different.

**Now.** The number is **"Due within (days)"**: how many days the work may take, counting the due day.

| Plan's days | A PPM due on 10 January is on time until the end of | Overdue from |
|---|---|---|
| empty, or 1 | 10 January | 11 January |
| 3 | 12 January | 13 January |

- **Suggested on a new plan** (about a tenth of the cycle, and the user can change it): Daily 1, Weekly 1, Monthly 3, Quarterly 9, Yearly 36.
- **At most the plan's own cycle:** Daily 1, Weekly 7, Monthly 30, Quarterly 90, Yearly 365. So a PPM is late before the next one opens. The smallest is 1.
- Screens show the **last day on time** (10 January), not "11 January 12:01 AM".
- An overdue PPM shows a red **Overdue** badge next to its status.

**Why.** A technician can't be late on the morning of the day the work is due. The number also had two meanings, and the people filling it knew only one.

**Flow.** The nightly run makes the work order and **writes the deadline on it** (`target_resolution_at`; also `assignment_expires_at` when the plan has a number). Changing the plan later changes new work orders only. Every list, card, count, export and report compares against that deadline.

**Data.** The number on existing plans was not changed. An old 0 works as 1. Open work orders without a number had their deadline moved to the end of their due day. **Finished work orders were left as they were**, so SLA figures for past months still hold the old, stricter rule.

**Still open.** ~~Holding a PPM moves its deadline in the SLA reports, but not the date that marks it Overdue, so a held PPM can show as overdue.~~ Settled on 24 Dec 2026 by CC-23: a hold that stops time moves the Overdue date by the same minutes as the SLA.

**Where.** `App\Support\PpmDueWindow` (the rule), `WorkOrder::ppmEffectiveDueAt()` and `scopePastPpmDeadline()` (the only two readers), `App\Rules\FitsPpmCycle` (the limit), web `src/dashboard/ppms/utils/dueDays.ts`. The column is still called `assign_due_days`. Migration `2026_12_24_100100_give_open_ppms_their_whole_due_day`. Tests: `OpenPpmAssignDueTest`, `GeneratePpmWorkOrdersCommandTest`, `dueDays.test.ts`.

**Going back.** Revert the pull request "PPM: due within days". Open work orders keep the later deadline until a new migration does what this one's `down()` does (moves them back to 12:01 AM of the due day). To change only the suggested or largest numbers, edit `PpmDueWindow` and `dueDays.ts` together.

<a id="cc-2"></a>
## CC-2 · Assigning a late PPM

**Changed** 24 Dec 2026, by Moez's decision (23 Dec). 🟢 It is a setting.

**Before.** When the plan had a number of days and they passed, the PPM was **Expired** and **locked**: no technician could be assigned, from the page or in bulk. The only way out was to change the plan or the data by hand, so a missed PPM stayed open for good.

**Now.** A late PPM is only **Overdue**, and can still be assigned and finished. A company that wants the lock turns it on: **Settings → General → PPM Settings → "Stop assigning late PPMs"**. It is **off** for every company. With it on, a late PPM shows "Overdue, locked". A plan with no number of days never locks, as before.

**Why.** Late work still has to be done. Moez: the lock may stay as an option in Settings.

**Flow.** Deadline passes → is the company's lock on? **No:** Overdue, can be assigned. **Yes:** Overdue and locked (`schedule_status` = `expired`), and the server refuses to assign it.

**Where.** `companies.lock_late_ppm_assignment` (migration `2026_12_24_100000`), `App\Support\LatePpmLock`, `WorkOrder::isPpmAssignmentExpired()`, web `PpmSettings.tsx`. It is saved through the company, so it needs `companies.configure_settings` (super admin today).

**Going back.** Turn the setting on. No code change.

<a id="cc-3"></a>
## CC-3 · A PPM's Service (Soft or Hard)

**Changed** 23 Dec 2026. 🟢

**Before.** Service on a plan is optional. A plan without one was counted on neither the Soft nor the Hard card, and the total added those two, so the dashboard could show 0 open PPMs while some were open.

**Now.** A plan with no Service uses its **department's**. The total counts every open PPM. The plan itself isn't changed: fill its Service and that is used instead.

**Flow.** Plan's own Service → otherwise the department's → otherwise none (counted in the total only).

**Where.** `PpmPlan::scopeOfServiceClass()`, `DashboardCardService`, `OpenPpmDataExport`. Commit 25c4093.

**Going back.** Revert 25c4093 (it also holds the other fixes of that day, see CC-16).

<a id="cc-4"></a>
## CC-4 · A PPM plan has a department

**Changed** 17 Dec 2026 (P1-32, decision D3). 🟡

**Before.** A plan had no department. Its work orders had none either, so supervisors and admins of every department saw all of them.

**Now.** Department is **required** on a plan (form and Excel, column K), and must be one the site offers. Every work order it makes carries it. A machine that needs two trades gets one plan per trade. Moving a plan to another department moves its open work orders and takes off technicians who aren't in the new one. Finished work orders keep theirs.

**Data.** Every existing plan was given its company's Maintenance department.

**Where.** Migration `2026_12_17_120000`, `App\Support\PpmPlanDepartment`. Commit 636e581 (web 10338c5).

**Going back.** Departments on plans can be made optional again in the plan rules. Removing the columns loses the choice made on each plan: export the plans first.

<a id="cc-5"></a>
## CC-5 · How PPM work orders are made and numbered

**Changed** 15 Dec 2026 (P1-26 and P1-28, decision L2; sites from D5). 🟡

**Before.** The next number was "the highest number + 1". When two records were made at the same moment, one failed, and the nightly run could **skip a machine silently and still move the plan to its next cycle**. The creator was whichever user came first in the table. Work orders were also made for deleted and inactive sites. Monthly dates drifted at month ends.

**Now.**

- Numbers come from a locked counter (`number_sequences`), so they never repeat.
- If any machine of a plan fails, the plan stays due and is tried again. Every skip is logged.
- The creator is the hidden **System** account. The plan records who made it and who last edited it.
- Only **Active** and **Under maintenance** sites get PPMs.
- Dates are counted from the start date: 31 Jan, 28 Feb, 31 Mar.

**Flow.** Nightly at 01:00: active plans whose next due date has arrived → for each asset, skip it if that cycle's order already exists → make the order → when all are done, move the next due date.

**Where.** `GeneratePpmWorkOrders`, `App\Support\NumberSequence`, `App\Support\PpmSchedule`. Commits a36f55a, 276d869.

**Going back.** Not advised: the old way lost work orders.

<a id="cc-6"></a>
## CC-6 · What a PPM work order holds: tasks, assets, place

**Changed** 15–17 Dec 2026 (P1-28, P1-33, P1-34; decisions D7, L1). 🟡

| | Before | Now |
|---|---|---|
| Tasks | Read live from the checklist: renaming or deleting a task changed old work orders | **Copied** onto the work order when it is made. Old orders never change |
| An asset no checklist covers | Got a work order with no tasks, closed with one photo | The plan can't be saved, and the nightly run skips that asset. An order with no tasks can't be completed |
| Assets of a plan | From any site | Only from the plan's site |
| Checklist | Belonged to no site or one | Offered at **one or more** sites; used only by plans there |
| Building and floor | The site's first building and floor, a guess | Empty. The place is the site |
| Start date | Optional, so an active plan could never run | Required on an active plan |

**Where.** Migrations `2026_12_15_140100` and `2026_12_17_130000`, `App\Support\PpmPlanSiteLinks`. Commits 276d869, efdd1b4, 038f6e1.

**Going back.** Each row can be reverted alone. Keep the copied tasks: without them, closed work orders lose the record of what was done.

<a id="cc-7"></a>
## CC-7 · Deleting a PPM plan

**Changed** 17 Dec 2026 (decision D10). 🟢

**Before.** The plan went away and its open work orders stayed.

**Now.** Refused while any of its work orders is **started** (Responding, In progress, On hold, Pending review). Otherwise its unstarted work orders are removed with it, each with a line in the system log. Closed ones stay as history.

**Going back.** Part of P1-34 (038f6e1): change the delete in `PpmPlanService`.

<a id="cc-23"></a>
## CC-23 · Putting a PPM on hold

**Changed** 24 Dec 2026, by Moez's decision (24 Dec, "تمام، مفيش مشكلة، ممكن تعملها"). 🟡

**Before.**

- Anyone working the PPM could put it on hold, for any reason, typed as free text. There was no expected end.
- The time stopped at once, with no one approving it.
- On resume, the SLA deadlines moved by the time on hold. The date that marks the PPM Overdue did **not** move, so a held PPM could show as overdue (CC-1, "Still open").
- A hold could last as long as anyone liked.

**Now.**

- **Two reasons only:** waiting for a spare part, or other reason. The reason, an expected end and remarks are all required; the remarks say what the other reason is. The expected end is at most 90 days ahead.
- **Spare part is the only reason that stops time by itself.** The supervisors of its department get a notice, and can still approve or reject it.
- **Other reason:** the work order is On hold, but time keeps running until a **supervisor** of its department approves. The approval stops time **from when the hold was asked for**, not from the approval (Moez, 24 Dec), so a late answer doesn't count against the technician. A company admin cannot decide; a super admin can.
- **Nobody decides on a hold they asked for themselves**, unless they are super admin.
- **Rejected:** counts as if there had been no hold. Any minutes already stopped are taken back, and the work order goes back to the status it had before.
- **The expected end passes:** time runs again on its own, and the technician and the supervisors get a notice. The technician can ask for more time; a supervisor approves or rejects it. An approval stops time again from when the technician asked, not from when the end passed.
- **Deciding late:** when a supervisor approves a hold whose expected end has already passed, they give a new end, and the whole hold counts as stopped.
- **SLA alerts** are quiet only while time is stopped. A hold that waits for approval, or whose end passed, still raises them.
- **"Time" means both** the SLA deadlines (response and resolution) **and** the date that marks the PPM Overdue. While time is stopped, the PPM can't turn Overdue.
- **Resuming needs its own permission, and the technician doesn't have it:** CC-24.
- **The Open PPMs list shows PPMs on hold** with the rest of the open work (Moez, 24 Dec). Before, they only showed when the Status filter was set to On Hold, so a supervisor could miss a hold that waits for their approval. The Excel export follows the list.
- Resuming ends the hold. The minutes it stopped are kept on the work order (`ppm_due_shift_minutes`).
- **Corrective requests** keep their own hold: it stops time at once, with no approval or expected end. Resuming them follows CC-24.

**Why.** A hold stopped the clock with no check, so it could be used to hide late work. Moez: a spare part is a real outside wait; anything else needs a supervisor's word. A first version had five reasons (operations, site access and contractor besides these two); Moez cut it to two on 24 Dec ("اتنين بس"), since they all waited for approval anyway and the remarks carry the detail.

**Flow.**

```
Technician: hold ─ reason + expected end + remarks
   ├─ spare part ───────────> time stopped ──┐
   └─ other reason ─> time runs, supervisors notified
          ├─ supervisor approves ─> time stopped, from the request ──┤
          └─ supervisor rejects ─> back to the old status, as if no hold
   time stopped ─ expected end passes (checked every 5 minutes) ─> time runs again, technician + supervisors notified
          └─ technician asks for more time ─> supervisor approves ─> time stopped again
   supervisor resumes (CC-24) ─> hold ends, technician notified; deadlines and Overdue date moved by the stopped minutes
```

**Data.** A new `ppm_holds` table keeps each hold and every decision; `work_orders` gets `ppm_due_shift_minutes` and `ppm_due_frozen_since`. A new permission `ppm_holds.decide` is given to super admin and supervisor by a migration. PPMs already on hold when this is deployed keep the old rule until they are resumed. Each step goes to the system log and sends a notice.

**Old apps.** A mobile build from before this change sends a typed reason and no expected end. The server takes it as "other reason", so it waits for a supervisor, and the supervisor sets the expected end when approving.

**Where.** `App\Services\PpmHoldService` (the rules), `App\Models\PpmHold`, `App\Enums\PpmHoldReasonEnum`, `WorkOrderService::setOnHoldOpenPpm()` and `resumeSlaIfOnHold()`, `CorrectiveWorkOrderService::resumeSlaIfOnHold()`, `WorkOrder::ppmEffectiveDueAt()` and `scopePastPpmDeadline()`, `OpenPpmController` (`hold/decide`, `hold/extend`, `hold/extension/decide`), the `ppm-holds:lapse` command (every 5 minutes), `WorkOrderNotifier`. Migrations `2026_12_24_120000_create_ppm_holds_table`, `2026_12_24_120100_grant_ppm_hold_decide_permission`. Web: `src/dashboard/ppms/components/openPPMsView/PpmHold{Card,Dialog}.tsx`. Mobile: the hold dialog and "Ask for more time" in `order_details_page.dart`. Tests: `PpmHoldRulesTest`, mobile `fields_agree_test.dart`. Branch `claude/v2-ppm-hold`.

**Going back.** Revert the pull request "PPM hold rules". Before that, resume every PPM that is on hold under the new rule, so its stopped minutes are applied; the old code doesn't read the new columns, so a hold still open at that point loses its stopped time. Then a new migration can drop `ppm_holds` and the two columns, and take back `ppm_holds.decide`. To keep the rules but let any reason stop time at once, change `PpmHoldReasonEnum::freezesAtOnce()`.

---

# Requests and departments

<a id="cc-8"></a>
## CC-8 · Work Order Type became Department

**Changed** 17 Dec 2026 (P1-31, decision D1). 🔴

**Before.** A request had **two** answers to "who does this?": a fixed Work Order Type (Maintenance, Cleaning, Pest control, Landscape, Security, Training), which set the SLA, and a Department, which set who saw it. Nothing kept them the same: a request could be type Cleaning and department Security. Maintenance had its own fixed categories.

**Now.** **One list: Department.** The company edits it. Each department has a code, a Service (Soft or Hard) and its own **Categories**. The department decides the SLA, who sees the request, which technicians can be picked, the notifications and the reports. **Each site ticks the departments it offers**, and forms show only those.

**Flow.** Pick the site → the departments it offers → optionally one of that department's categories.

**Data.** Each old type was matched to a department: Maintenance MNT (Hard), Cleaning/House Keeping HK or CLN, Pest PST, Landscape/Agriculture AGR or LND, Security SEC, Training TRN. The old `service_type` stays on old records. Requests whose two answers disagreed are listed by `php artisan work-orders:department-mismatches`.

**Where.** Migrations `2026_12_17_110000` and `_110100`, tables `department_categories` and `department_site`. Commits 1300bd1, a5066eb, 611ee4a, 780e28a.

**Going back.** Restore the backup from before the deploy. Undoing the migration **deletes** SLAs saved after the change and makes newer requests "Maintenance". To get the old look only, put the type on a report from `service_type`.

<a id="cc-9"></a>
## CC-9 · Departments belong to a company

**Changed** 17 Dec 2026 (P1-30, decision D2). 🔴

**Before.** One department list for all companies. An admin of one company who renamed a department renamed it for everyone.

**Now.** Each company has its own list, and its admins manage it. A new company starts with Maintenance.

**Data.** Every company received a copy of every department, and its requests and users were pointed at its own copy.

**Where.** Migration `2026_12_17_100100`. Commit 7f8b80f.

**Going back.** Restore the backup: the copies were edited separately since.

<a id="cc-10"></a>
## CC-10 · Who sees a work order

**Changed** 15–17 Dec 2026 (P1-29 and P1-32, decisions D4, D5). 🟡

**Before.** Department was optional on a request. Without one, supervisors and admins couldn't see it, while they were still notified about it. PPMs ignored departments.

**Now.** One rule for requests and PPMs:

| Role | Sees |
|---|---|
| Super admin | Everything |
| Site manager | Everything at their sites |
| Company admin, supervisor | Their own departments, at their sites |
| Technician | The work at their site. They can act only on what is assigned to them (CC-13) |
| Client | Only the requests they raised |

A request always has a department. When none is chosen it gets Maintenance, and it can't be cleared later.

**Where.** `App\Support\WorkOrderVisibility`, `App\Support\MaintenanceDepartment`. Commits 29fd2ad, 636e581.

**Going back.** To let one person see more, add them to more departments. No code is needed.

<a id="cc-11"></a>
## CC-11 · SLA times, and "No SLA"

**Changed** 15 Dec 2026 (P1-29, decision D5a); on departments from 17 Dec. 🟡

**Before.** SLA times were set per site and Work Order Type. Where a site had none, the request's times were unclear and it could count in the on-time figures.

**Now.** The site's SLA for that department and priority → otherwise the **company's default** for that priority → otherwise **No SLA**: no deadline, and left out of on-time figures. The default starts empty. Changing the site, department or priority works the times out again from when the request was raised.

**Hold.** While a request is on hold the clock stops. On resume, the deadlines move by the held time. Who may resume: CC-24.

**Where.** `App\Support\SlaLookup`, table `company_default_slas`, Settings → Default SLA. Commits 29fd2ad, dcf0a69.

**Going back.** Leave the default empty, and only site SLAs are used.

<a id="cc-12"></a>
## CC-12 · The order of work-order statuses

**Changed** 15 Dec 2026 (P1-25). 🟢

**Before.** A request's status could go from anything to anything: a closed request could be started again, and a new one closed with no work. Pressing Hold twice lost the held time. PPMs had different rules.

**Now.** One table says what each action may start from (the cycles at the top of this page). **Nothing leaves Closed.** Only Pending review can be closed. Pressing Hold, Resume or Start twice does nothing the second time.

**Where.** `App\Support\WorkOrderTransitions`: the whole rule is the `ALLOWED` table. Commit 69f1ac3.

**Going back.** To allow one more step, add the status to that action's row in `ALLOWED`, with a test.

<a id="cc-24"></a>
## CC-24 · Who resumes work on hold

**Changed** 24 Dec 2026, by Moez's decision. For PPMs and corrective requests alike. 🟢

**Before.** Whoever could carry out the work could also resume it: the technician, or anyone acting for them. Starting or finishing work on hold also took it out of hold. On a PPM, a technician could hold, resume and hold again, and each hold stopped the time again.

**Now.**

- Resuming is a permission of its own, **`work_orders.resume`**. Super admin and supervisor have it; any other role can be given it on the role permissions page. The technician doesn't have it.
- **There is no way around it.** Without the permission, Respond, Start and Complete are refused too while the work is on hold. Ticking checklist tasks still works: it doesn't change the status.
- The person who resumes doesn't have to be the assigned technician, but must see the work order (its site and department).
- **Changing the technician doesn't end the hold.** Work on hold goes to its new technician (`work_orders.assign`) still on hold: time stays as it was, and the new technician can't start until someone resumes it. The notice to them says so. Before, assigning ended the hold, so an admin or a site manager, who have no Resume, could take work out of hold by giving it to someone else.
- On a PPM, the open hold and any decision it waits for carry on (CC-23). If the hold is then rejected, the work goes back to Assigned, since the new technician hasn't started it.
- When the system takes the technician off the work, because they left the site, their account was closed, or the PPM plan moved to a department they don't work in, the hold goes on too, and the work asks for a new technician (CC-28). Until 24 Dec this ended the hold.
- When a corrective request is put on hold, the supervisors of its department get a notice (a PPM's supervisors already do, CC-23). When work is resumed, its technician gets one.

**Why.** Moez: "Resume must not be with the technician in any form. It is with whoever has the permission." It closes the way to stop a PPM's time again and again, and the supervisor decides when the work can go on.

**Flow.**

```
Technician: hold ─> On hold ─> the department's supervisors are notified
   technician: no Resume, Start or Complete; the app says it waits for a supervisor (on a PPM: "Ask for more time")
   technician changed: still On hold, with the new technician
   whoever has work_orders.resume: resume ─> In progress, deadlines moved by the stopped time, technician notified
```

**Old apps.** A resume or completion sent by an older build, or waiting in its offline queue, for work on hold is refused; it goes to the app's list of failed changes.

**Where.** `App\Support\WorkOrderTransitions::assertMayLeaveHold()` (the one check, on every status change), `OpenPpmController` and `CorrectiveWorkOrderController` (`setOnProgress`), `WorkOrderNotifier::onHoldNeedsResume()` and `resumed()`. Migration `2026_12_24_120200_grant_work_order_resume_permission`. Web: Resume in `OpenPPMView.tsx` and `CorrectiveRequestTable.tsx` (it was called "Re Open" there). Mobile: `on_hold_notice.dart`. Tests: `PpmHoldRulesTest`, `WorkOrderExecutionTest`, `WorkOrderTransitionsTest`, `NotificationAudienceTest`, mobile `fields_agree_test.dart`.

**Going back.** Give the technician role `work_orders.resume` on the role permissions page. No code change is needed on the server or the web; the app shows no Resume button.

<a id="cc-25"></a>
## CC-25 · Moving a corrective request to another department or technician

**Changed** 24 Dec 2026, by Moez's decision. 🟢

**Before.** The web had no way to change a request's department. The server let supervisors and company admins move one only between their own departments, so a request raised to the wrong department stayed there. After review, the only choice was the same technician. On hold, the web offered no way to change the technician.

**Now.**

| Status | What can be done | Permission |
|---|---|---|
| Pending Assignment (the first status) | **Change the department**, and its category when it has any | `corrective_requests.edit` |
| On hold | **Change the technician.** The work stays on hold until someone resumes it (CC-24) | `corrective_requests.assign` on the web, `work_orders.assign` on the server |
| Pending review | **Re-assign to the same technician** (with a reason), or **to a different technician** | the same; sending back to the same technician needs `corrective_requests.change_status` on the server |

- While a request waits for assignment, it can go to **any** department its site offers, not only the user's own. Whoever moves it out of their departments stops seeing it (CC-10).
- The new department's supervisors and company admins get a notice. The SLA is worked out again from when the request was raised (CC-11).
- Once a technician is assigned, the department doesn't change. That holds too when the technician was taken off while the request was on hold (CC-28): give it a new technician instead (25 Dec 2026; before, the server still let it move between the user's own departments).
- Finished work given to a different technician counts as open again: its completion time is cleared, as with the same technician. The technician taken off is told.
- The technician page lists the technicians of the request's own department. The current one is marked and can't be chosen.

**Flow.**

```
Pending Assignment ─ change department ─> Pending Assignment, in the new department (its people are notified)
On hold ─ change technician ─> still On hold, with the new one ─ resume (CC-24) ─> In progress
Pending review ─ same technician, with a reason ─> Reassigned
               └ different technician ─> Assigned to the new one
```

**Where.** `UpdateCorrectiveWorkOrderRequest`, `CorrectiveWorkOrderService` (`update`, `applyAssign`), `WorkOrderNotifier::movedToDepartment()`. Web: `ChangeDepartmentDialog.tsx`, `CorrectiveDetails.tsx`, `CorrectiveAssign.tsx`. Tests: `CorrectiveDepartmentIntegrityTest`, `WorkOrderTransitionsTest`.

**Going back.** In `UpdateCorrectiveWorkOrderRequest::validateDepartmentAndPriority()`, replace the status check with one that limits supervisors and admins to their own departments.

<a id="cc-26"></a>
## CC-26 · A required drop-down with one choice fills itself

**Changed** 24 Dec 2026, by Moez's decision. 🟢 Web only.

**Before.** The user opened the list and chose its only line, on every form.

**Now.** On a **required** field, when the list holds exactly one choice, that choice is selected and the field is dimmed.

- It waits until the list has loaded. A "Select..." row doesn't count as a choice.
- When the field above changes (a department and its categories), the list is looked at again: one choice fills itself, several leave the field open.
- A saved value that is no longer in the list stays as it is, and the field stays open.
- Optional fields and filters never fill themselves: the user would send something they didn't choose, or see less data without knowing.

**Where.** `BaseSelect.tsx` (`autoSelectSingle`), `onlyChoice.ts`. A new required field gets the behaviour by adding `autoSelectSingle`. Tests: `BaseSelect.test.tsx`.

**Going back.** Remove `autoSelectSingle` from a field, or from `BaseSelect` for all of them.

<a id="cc-13"></a>
## CC-13 · Who carries out a work order

**Changed** 15 Dec 2026 (P1-18, decisions D6–D6c). 🟡

**Before.** The same action needed one permission on a request and another on a PPM. Technicians could finish requests but not PPMs, and supervisors couldn't assign PPMs.

**Now.** `work_orders.execute` covers start, hold, complete, ticking tasks and logging parts, for both kinds. Technicians act only on work assigned to them. Supervisors, site managers and admins may act for the technician (`work_orders.act_on_behalf`), and history says "by X on behalf of Y". No reason is asked. A client closes or reopens only a request they raised. (Resume was part of `work_orders.execute` until 24 Dec 2026: CC-24.)

**Where.** Migration `2026_12_15_100000`, `App\Support\WorkOrderExecution`. Commits e4230a3, 336ce05.

**Going back.** Permissions are on the Roles screen: untick `act_on_behalf` for a role to stop it.

---

# Sites

<a id="cc-14"></a>
## CC-14 · Deleting a site

**Changed** 15 Dec 2026 (P1-27, decisions D1–D5 under "Data"). 🟡

**Before.** Delete hid the site and nothing else. Its assets, plans and people stayed active, and PPMs kept being made for it.

**Now.** Two steps:

```
Delete  ─> Archived: plans pause, open work orders freeze (SLA on hold), people move to another of their sites
             ├─ Restore ─> only what the archive stopped starts again; the frozen time is added to the SLA
             └─ Delete again ─> assets, buildings, plans and memberships go for good. Work orders, incidents and permits stay
```

Only the super admin sees the archive, restores, or deletes for good. A company with live sites can't be deleted.

**Where.** `App\Services\SiteArchiveService`, page `/sites/archived`. Commits d43e845, d314e5d.

**Going back.** A mistaken delete: restore it from Archived sites. A second delete can only be undone from a backup.

<a id="cc-15"></a>
## CC-15 · Inactive sites, and what never moves

**Changed** 17 Dec 2026 (P1-34, decisions D8, D9, D12). 🟢

| | Before | Now |
|---|---|---|
| Inactive site | A label with no effect | **Read-only:** history opens and open work can be finished, nothing new is made there |
| Asset | Could be moved to another site | Its site is fixed. A machine that really moves is a new asset |
| Site | Its company could be changed | It stays in its company |

**Where.** Trait `App\Traits\OnlyNewAtOpenSites`. Commits 038f6e1, 1b0c31c.

**Going back.** Set the site to Active to work there again. The two fixed fields are rules in the update requests.

<a id="cc-16"></a>
## CC-16 · Who can list sites

**Changed** 23 Dec 2026 (decision R11 of 7 Dec). 🟢

**Before.** Site managers and clients had no permission to list sites. The request form requires a site, so their list was empty and they couldn't raise a request on the web.

**Now.** They have `sites.view_list` and see **only the sites they belong to**. They still can't open a site's page.

**Where.** Migration `2026_12_23_100000`. Commit 25c4093.

**Going back.** Untick `sites.view_list` for the two roles on the Roles screen.

<a id="cc-27"></a>
## CC-27 · Each site has its own list of asset categories

**Changed** 24 Dec 2026, asked for by Moez. 🟢 Lists on the web, rules for everyone.

**Before.** One tree of Category → Sub Category → Type for the whole system. Every site saw all of it, in every form and Excel template.

**Now.** The tree is still one, kept by the super admin in Settings → Asset Categories (System Configuration before CC-33). Each site **ticks the part it uses**, in **Site Settings → "Asset categories used"**, the same idea as the departments a site offers.

- **Every site starts with the whole tree.** Nothing changes for a site until someone edits its list. A new site also starts with all of it.
- Ticking a row ticks what is under it and what is above it. Unticking takes off what is under it.
- A **new asset, checklist or work permit** can only use the site's list: in the forms, in the API and in the Excel import. A checklist for several sites needs a category all of them use.
- The Excel templates of assets, checklists and work permits list the categories of the site the file is for.
- **What is already saved stays.** An asset whose category was unticked keeps it and can still be edited; it just can't be chosen again.
- A category added later goes to every site, or, when it is under another one, to the sites that use its parent.
- The filters on the lists still show the whole tree, so older assets can still be found.

**Why.** A compound and a factory don't share the same equipment. A short list is faster to fill and has fewer mistakes.

**Who.** Seeing the list needs `sites.view_details`, changing it `sites.edit`, and only for a site the user belongs to: the same as the site's departments.

**Where.** Table `asset_category_site` (migrations `2026_12_24_130000` and `_130100`), `App\Support\SiteAssetCategories` (all the rules), `SiteAssetCategoryController` (`GET`/`PUT sites/{id}/asset-categories`), `asset-categories?site_ids[]=`. Web: `SiteAssetCategoriesCard.tsx`, `categoryTree.ts`, `siteCategories.ts`. Tests: `SiteAssetCategoriesTest`, `categoryTree.test.ts`, `siteCategories.test.ts`.

**Going back.** For one site, tick everything. For all of them, revert the pull request; the table can stay, nothing else reads it.

---

# People

<a id="cc-17"></a>
## CC-17 · Accounts and signing in

**Changed** 10–15 Dec 2026 (P1-05, P1-12, P1-14, P1-17). 🟡

| | Before | Now |
|---|---|---|
| New accounts | Anyone could sign up in the app and choose a role | Made by an admin only |
| Email code (2FA) | Shown on screen, not enforced by the server | Enforced. The code lasts 10 minutes, with 5 wrong tries in 15 minutes |
| How long a sign-in lasts | For ever | 7 days, or 30 with "Remember me" |
| Suspending a user | Their phone stayed signed in | Signed out everywhere, and push messages stop |
| Wrong passwords | No limit per account | 5 per account and place, 20 per account, in 15 minutes |

**Where.** `AuthService`, `TwoFactorAuthentication`, `SANCTUM_DEFAULT_EXPIRATION` and `SANCTUM_EXPIRATION` in `.env`. Commits 2ce3be6, f6d82b4, e41cab9, 7483df7, 803d49d.

**Going back.** The number of days is a setting on the server. 2FA is a company setting. Sign-up shouldn't come back without a decision: it was a security hole.

<a id="cc-18"></a>
## CC-18 · When a user leaves

**Changed** 17 Dec 2026 (P1-34, decision D11). 🟢

**Before.** Their open work orders stayed with them and nobody was told.

**Now.** Suspending, deactivating or deleting a technician, changing their role, or taking a site off them **sends their open work orders back to the queue** (Submitted, no technician), written in the history. Since 24 Dec work on hold stays on hold instead, and all of it shows that it needs a new technician (CC-28). A technician or client user belongs to one site.

**Where.** `WorkOrderService::returnAssignedOrdersToQueue`. Commit 038f6e1.

**Going back.** Assign the orders again: the history shows who had them.

<a id="cc-28"></a>
## CC-28 · Work whose technician is no longer available

**Changed** 24 Dec 2026, asked for by Moez. For PPMs and corrective requests alike. 🟢

**Before.** The system took the technician off (CC-18, or the PPM plan moved to another department) and the work went to the queue looking like any new one. Work on hold lost its hold: its time ran again, and an approval it had was gone. On the web, the technician of a PPM on hold could only be changed with Bulk Assign from the Open PPMs list.

**Now.**

- **Work on hold stays on hold**, with its reason, its approval and its stopped time as they were. Only the technician is taken off.
- Other work goes back to Submitted, as before.
- Both show a **flag**: "The technician is no longer available. This needs a new technician", with who it was and why, on the page, and a badge in the list where the technician's name would be. It goes away when someone is assigned.
- **Work on hold can't be resumed, started or finished until it has a technician.** Then whoever has `work_orders.resume` resumes it (CC-24).
- A PPM hold rejected before that sends the PPM to the queue (Submitted), still flagged.
- A PPM on hold has a **Change technician** button on its own page (`work_orders.assign`), as corrective requests have (CC-25). It stays on hold.

**Why.** Moez: the hold shouldn't end because the technician left; the request or the PPM should say clearly that it needs a re-assign, so the work can go on.

**Flow.**

```
On hold ─ technician leaves ─> On hold, no technician, flagged ─ assign ─> On hold, with the new one ─ resume (CC-24) ─> In progress
Assigned / Responding / In progress ─ technician leaves ─> Submitted, no technician, flagged ─ assign ─> Assigned
```

**Where.** `WorkOrderService::takeTechnicianOff()`, `WorkOrder::needsReassign()`, `PpmHoldService::technicianRemoved()`, `WorkOrderTransitions`. Columns `technician_unavailable_at`, `technician_unavailable_reason` and `unavailable_technician_id` on `work_orders` (migration `2026_12_24_140000`). In the API: `technician_unavailable`. Web: `TechnicianUnavailable.tsx`, `OpenPPMView.tsx`, `CorrectiveDetails.tsx` and the two lists. Tests: `UnavailableTechnicianTest`, `TechnicianUnavailable.test.tsx`.

**Going back.** Revert the pull request; the columns can stay, nothing else reads them.

<a id="cc-19"></a>
## CC-19 · Using an email or serial number again

**Changed** 15 Dec 2026 (P1-28, decision D6 under "Data"). 🟡

**Before.** A deleted user's email or employee ID, or a deleted asset's serial number, was taken for ever.

**Now.** A new record may use it. The deleted one keeps its own value. Numbers the system makes (work orders, incidents, codes) are never used twice.

**Where.** Migration `2026_12_15_140000`. Commit 276d869.

**Going back.** Fails once a value has been used again: free those rows first.

---

# Everything else

<a id="cc-20"></a>
## CC-20 · Who gets a notification

**Changed** 17 Dec 2026 (P1-35, decision D13). 🟢

**Before.** Admins got news and daily summaries of sites they couldn't open. Some steps told nobody. There were no SLA breach alerts although Settings offered them.

**Now.** News goes to the people who **can open the record and act on it**. Each step tells who acts next, and nobody hears about their own action. SLA breach alerts are checked every 5 minutes, once per breach.

**Where.** `SiteNotificationRecipients`, `sla:alert-breaches`. Commits 8854122, 73f094a.

**Going back.** Each kind of message can be switched off in Settings → Notifications.

<a id="cc-21"></a>
## CC-21 · Photos and files

**Changed** 15 Dec 2026 (P1-13). 🟡

**Before.** Files of assets, incidents and work orders were in a public folder: anyone with the link could open them for ever.

**Now.** They are private, and each link works for 30 minutes. Files are checked by their content: images, PDF, and Excel for imports, 20 MB at most.

**Where.** `private` disk, `GET /api/v1/media/file`, `php artisan media:move-to-private` at release. Commits 11e611e, 4bc9bef.

**Going back.** Files already moved must be moved back too. Not advised.

<a id="cc-22"></a>
## CC-22 · How a change reaches the development server

**Changed** 20 Dec 2026 (P1-43). 🟢

**Before.** Copied by hand.

**Now.** Every merge into `v2` runs the checks, takes a backup, and deploys by itself to the **development** server. It never touches the live system.

```
Branch ─> pull request into v2 ─> checks (CI) ─> review and merge ─> deploy to the development server ─> test there
```

**Where.** `.github/workflows/ci.yml` and `deploy.yml`, `deploy/release.sh`. Pull requests #85–#87 and #90.

**Going back.** Run the Deploy workflow with `rollback` to return to the previous release. The database isn't rolled back: use the backup if a migration was the problem.

<a id="cc-29"></a>
## CC-29 · What the mobile app shows an admin and a client

**Changed** 24 Dec 2026 (MOB-15, PR 102), found by the phone test of app 1.1.9 (17). 🟢 App only.

**Before.** An admin's tabs were Home, Sites, Analytics and Settings, filled with invented users, sites and numbers, and the admin could not sign out. A client had a Support tab with nothing in it. The Security page had a two-step sign-in switch, "changed 2 months ago" and Revoke, which did nothing; the manager's pages showed invented figures and the technician a made-up rating.

**Now.** An admin has **Requests, Notifications and Profile**, all with real data, and can sign out. The client has no Support tab. The switches and figures that did nothing are gone. Every other role keeps its tabs. Nothing changes on the web or on the server: what each role may do is still its permissions.

**Why.** The screens showed things that are not in the system, so people could act on numbers that don't exist.

**Where.** `Mobile App/lib/features/main/main_page.dart` (the tabs per role), the pages named in the PR 102 row of `PHASE-1-LOG.md`. The old admin pages stay in the code, unreachable, until they are built with real data. Commit d78539e. Test: `dev_server_fixes_test.dart`.

**Going back.** Put the routes back in `main_page.dart` and build the app again. Not advised while the pages hold made-up data.

---

<a id="cc-30"></a>
## CC-30 · A department or checklist in use can't be deleted

**Changed** 25 Dec 2026, found by the web checks on the laptop (step 1.4). 🟢 Server only.

**Before.** Delete removed a department even with open work orders and running PPM plans, and a checklist that PPM plans still used. The department's people lost sight of that work, and the plan went on making work orders without the checklist's tasks.

**Now.** The delete is refused, and the message says what still uses it:

| Delete | Refused while there are | Not counted |
|---|---|---|
| A department | Work orders that aren't closed, or PPM plans that aren't completed | Closed work orders, completed or deleted plans |
| A checklist | PPM plans that aren't completed | Completed or deleted plans |

A company admin still deletes the departments they don't need (decision D2): close or move the work first.

**Why.** Asset categories already work this way (INT-03); these two were missed.

**Where.** `DepartmentService::delete`, `ChecklistService::delete`. Tests: `DepartmentCompanyTest`, `ChecklistSitesTest`.

**Going back.** Remove the two `delete` methods. Nothing in the database changes.

---

<a id="cc-31"></a>
## CC-31 · What "Completed Corrective" counts

**Changed** 25 Dec 2026, by Moez's decision. 🟢 Server only; the web and the mobile app show the server's number.

**Before.** The dashboard card counted every corrective request whose work was finished, also the ones still waiting for review. Those were counted in "Open Corrective" at the same time.

**Now.** Only **Closed** requests, by the date the work was finished, as the card's own text says ("This is closed Corrective"). Its list holds the same rows. A request in Pending review is open until someone closes it.

**Where.** `DashboardCardService` (`summary`, `completedDetailsQuery`). Test: `DashboardCardsTest`.

**Going back.** Remove the two status conditions. Nothing in the database changes.

---

<a id="cc-32"></a>
## CC-32 · A user's departments follow their sites; a supervisor's team follows their departments

**Changed** 27 Dec 2026, by Arafa's decision. 🟢 No rows change.

**Before.** The user form listed every department, whatever site was chosen, and saved one department for a technician or a supervisor: saving someone who had two took one away. The server only checked that the department belonged to the right company, and only when the departments were sent. A supervisor's team was every technician of the site, in any department.

**Now.**

| Who | Departments they can have |
|---|---|
| Company admin | The active departments of their company |
| Everyone else | The active departments offered at one or more of their sites. Several are allowed |

- Changing the sites takes off, in the form, a department the new sites don't offer. The server refuses one that is sent, and refuses a move that would leave one behind.
- A department the user already has never blocks an edit that leaves the sites as they are, also when the site stopped offering it later.
- A supervisor's team is the technicians of the site who share one of the supervisor's departments, and only the work of those departments is counted. A supervisor with no department has no team.

**Why.** Requests and plans already follow the departments a site offers (D1a) and the departments a person works in (D2). The user form and the team did not, so people were given departments their site doesn't have and saw other departments' technicians.

**Where.** `StaffDepartments::siteProblem` and `siteProblemFor`, `SupervisorHomeController::teamQuery`; on the web `departmentsForUser.ts`. Tests: `DepartmentCompanyTest`, `TechnicianDepartmentsTest`, `departmentsForUser.test.ts`.

**Going back.** Remove the `siteProblem` calls from the three user requests, and use `techniciansOnSiteQuery` again in the controller. Nothing in the database changes.

<a id="cc-33"></a>
## CC-33 · One settings tab for each subject; a department's categories are "request categories"

**Changed** 27 Dec 2026, by Arafa's and Moez's decision. 🟢 No rows and no permissions change.

**Before.** "System Configuration" held asset categories, checklist task groups and four number cards on one page, with small scrolling lists and the same add button twice. "Departments" listed all the companies' departments together. "Category" meant two things: what an asset is, and what a request is about.

**Now.**

| Tab | What it holds | Permission |
|---|---|---|
| Asset Categories | One tree (category, sub category, type) with a search in both languages. A new row is added from the row it goes under | `settings.configuration` |
| Checklist Task Groups | The groups by their order, with a search | `settings.configuration` |
| Departments | A table under each company: code, class, request categories, users, and how many sites offer it | `departments.view_list` |

- A department's categories are called **request categories** in settings, in the corrective request and in the PPM plan form. Asset categories keep their name.
- The old address `/settings/configuration` opens Asset Categories.

**Why.** People got lost between the two tabs, and mixed up the two kinds of category.

**Where.** `dashboard/settings/pages`, `components/AssetCategories`, `components/DepartmentsList`, `components/TaskGroups`. `GET /departments` rows now carry `categories`. Tests: `categoryNodes.test.ts`, `departmentGroups.test.ts`, `DepartmentCompanyTest`.

**Going back.** Revert the pull request. Nothing in the database changes.

<a id="cc-34"></a>
## CC-34 · Who can raise a request from the app

**Changed** 28 Dec 2026, by Moez's decision. 🟢 No rows and no permissions change.

**Before.** The "New Request" card was on the client's home page only. A supervisor, a site manager and an admin had the permission to create a request but could use it on the web only.

**Now.** The card goes by the permission `corrective_requests.create`, whatever the role.

- **Where:** on the home page of the client, the supervisor and the site manager, and above the requests list for an admin, whose app has no home page.
- **The technician** doesn't have the permission to begin with, so sees no card. Giving it on the Roles screen shows the card on the technician's home page after the next sign-in.
- **An admin** isn't bound to one site, so the form asks for the site first; the departments and buildings are then that site's. Everyone else's request goes to their current site, as before, and the building list now holds that site's buildings only.
- **After the app update** a user who was already signed in signs out and in once: the app keeps the permissions at sign-in.

**Why.** Whoever may raise a request on the web must be able to raise it on the phone too.

**Where.** `NewRequestSection`, `SiteWidget` and `AddRequestPage` in the app. Test: `new_request_card_test.dart`. The same change, with the machine, is IC-22 on `v7-industrial`.

**Going back.** Take `corrective_requests.create` from the role on the Roles screen (this closes the web form for it too).

<a id="cc-35"></a>
## CC-35 · Assigning, closing and sending back a request from the app

**Changed** 28 Dec 2026, by Moez's decision. 🟢 No rows, no permissions and no server code change.

**Before.** In the app only a supervisor could assign, and only a new request, from their tasks. Everything after that was on the web: closing finished work, sending it back, changing the technician, resuming work on hold. A site manager's app had no list of requests.

**Now.** The request's page in the app has the steps of the web's page, each by its permission, whatever the role.

| Status | Button | Permission |
|---|---|---|
| Submitted | Assign technician | `corrective_requests.assign` and `work_orders.assign` |
| Pending review | Approve and close (asks first) | `corrective_requests.close` |
| Pending review | Send back to the same technician, with the reason | the two of Assign, and `corrective_requests.change_status` |
| Pending review | Assign to another technician | as Assign |
| On hold | Resume work | `work_orders.resume` |
| On hold | Change technician; "Assign technician" when the last one is no longer available, and then without Resume (CC-28) | as Assign |
| Assigned to In progress, Reassigned | Do the work, on the technician's behalf | `work_orders.execute` and `work_orders.act_on_behalf` |

- **Who can be picked:** the active technicians of the request's site and department, from the server. Whoever has the work now is shown but can't be picked again.
- **Where from:** the requests list (admin), the new Requests card on the site manager's home page, the supervisor's tasks (a new one still opens the assign page), and a notification.
- **A notification** about a request opens the request for everyone but the technician, who still gets the work itself. Before, a supervisor, a site manager and an admin got the technician's page; "Do the work" takes them there.
- The list is called "My Requests" for a client only, "Requests" for the others.
- **Not in the app:** moving a new request to another department (CC-25). It stays on the web.

**Why.** Whoever runs the work on the web has to be able to run it from the phone, with the same flow.

**Where.** `RequestAction` (which steps), `RequestActions` and `TechnicianPicker` in the app. Test: `request_actions_test.dart`.

**Going back.** Take the permission from the role on the Roles screen (this closes the web's button too), or revert the pull request.

---

<a id="cc-36"></a>
## CC-36 · A request's pictures are shown at every status

**Changed** 28 Dec 2026, asked for by Moez. 🟢 No rows and no permissions change.

**Before.** The web's request page showed the pictures only at Submitted, Pending Review and Closed. In the app, the technician's work page and the supervisor's assign page never showed them, and the request's own page had them at the very bottom.

**Now.** Whoever may open a corrective request sees its pictures at every status, on the web and in the app, right under the description. They are the ones it was raised with and, after the work, the ones the technician added. The technician sees them before starting, and also offline once the work has been opened. In Arabic the web's title says "صور الطلب" instead of "الصور بعد الإصلاح" (pictures after the repair).

**Why.** The picture shows what is wrong, so it is needed while the work is being given and done, not only after it.

**Where.** `CorrectiveDetails.tsx`; `RequestPhotos` in the app; `task.media` in the supervisor's task details. Tests: `CorrectiveDetails.test.tsx`, `request_photos_test.dart`, `TechnicianDepartmentsTest`.

**Going back.** Revert the pull request.

---

<a id="cc-37"></a>
## CC-37 · The super admin lets a locked user sign in again

**Changed** 28 Dec 2026, asked for by Arafa. 🟢 No rows and no permissions change.

**Before.** After 5 wrong passwords from one address, or 20 from all of them, an account waited up to 15 minutes ("Too many sign-in attempts. Try again later."). Nobody could shorten it.

**Now.** The user's page on the web has **Unlock sign-in**, which asks first. It forgets that user's wrong tries: passwords from any address, the sign-in code, reset emails and reset codes. The password doesn't change, and the limits count again from zero.

- **Super admin only**, fixed in the code and not a permission on the Roles screen. The server refuses everyone else.
- Each use is written in the System Logs, with who did it and for whom.
- **Not covered:** the limit of 20 sign-in requests a minute from one address, for everyone behind it. It ends by itself within the minute.
- A super admin who is locked out needs another super admin, or the 15 minutes.

**Where.** `AuthAttemptLimiter::unlock()`, `POST /users/{user}/unlock-sign-in`, `UnlockSignIn.tsx`. Tests: `AuthThrottlingTest`, `UnlockSignIn.test.tsx`.

**Going back.** Revert the pull request.

<a id="cc-38"></a>
## CC-38 · An incident has one type, which sets its classification

**Changed** 30 Dec 2026 (row 8 of `docs/v2/GENERAL-FEATURES.md`; owner, Moez, 28 Dec). The same change, with a link to a machine, is IC-12 on `facility-industrial`.

**Before.** An incident had a type (11 words such as Slip or Leak) and a classification (7, such as Personnel or Security), picked separately, so the two could disagree. The phone had no types: it sent a classification's name and the server guessed. An incident could not say which building or floor it happened at, except in free text.

**Now.**
- **One list of 16 types** on the web, the phone, the Excel template and the server: the 11 old ones plus Equipment Failure, Process Deviation, Property Damage, Security and Other.
- **The type sets the classification.** Only **Other** asks for one.

| Type | Classification |
|---|---|
| Slip, Injury, Accident, Hazard, Safety Incident | Personnel |
| Leak, Equipment Failure | Equipment Asset |
| Environmental | Environment |
| Alarm, Process Deviation | Process Deviation |
| Fire, Property Damage | Property Damage |
| Theft, Security | Security |
| Near Miss | Near Miss |
| Other | chosen by the reporter |

- **An incident may point at a building and a floor** of its site, on the web form. Both are optional.

**Data.** Nothing old is rewritten. An incident saved before keeps its type, even a free-text one, and its classification; the web form shows the difference with a **Correct it** button. Phones with an older build keep working: the server turns the classification they send into its type. The migration also adds an `asset_id` column, which stays empty in this version: it is the same migration as on `facility-industrial`, so a database copied from here to there needs nothing more.

**Where.** `IncidentTypeEnum::classificationMap()`, `IncidentService`, `IncidentLinks`, `IncidentController::storeMobile`, `IncidentTemplateImport`; the web `IncidentForm.tsx`, `IncidentClassificationField.tsx`, `IncidentLinkFields.tsx`; the app's `IncidentTypeEnum` and `create_incident_page.dart`; migration `2026_12_25_100000_add_asset_and_location_to_incidents`.

**Going back.** Revert the change. Rolling the migration back drops the building and floor, so any chosen since are lost; types and classifications stay.

<a id="cc-39"></a>
## CC-39 · Every role can report an incident

**Changed** 30 Dec 2026 (row 9 of `docs/v2/GENERAL-FEATURES.md`; decision R12, Moez, 27 Dec). It is IC-21 on `facility-industrial`.

**Before.** A technician could not report an incident. In the app the form was on the technician's page only, so nobody else could open it there either.

**Now.** Every role can report one. In the app, an "Incident report" card is on the home page of the technician, the client, the supervisor and the site manager, and above the requests for the admin, whose app has no home page. On the web, as before, from the incident list.

**Data.** `incidents.create` is added to the roles that miss it. Nothing is taken away, and the Roles screen can still take it from a role.

**Where.** `PermissionEnum::forTechnicianRole()`, migration `2026_12_27_100000_let_every_role_report_an_incident`; `ReportIncidentSection` in the app. Tests: `EveryRoleReportsIncidentsTest`, `report_incident_section_test.dart`.

**Going back.** Roll the migration back: it takes the permission from the technician only.

<a id="cc-40"></a>
## CC-40 · Where the names of statuses and types come from

**Changed** 30 Dec 2026 (row 11 of `docs/v2/GENERAL-FEATURES.md`; CLS-12). It is IC-15 on `facility-industrial`.

**Before.** The server, the web and the app each had their own copy of every fixed list (statuses, priorities, types, frequencies). A value added on the server showed on the web as a raw key, and in the app as another value's name: an unknown status read "Submitted", an unknown priority "Low". Several web copies had drifted from the server.

**Now.** The server gives every list in one answer, `GET /api/v1/meta/enums`: each value's id with its English and Arabic name. The web and the app find a name by the **id**: their own translation first, then the server's name for a value they don't know, then "—". They never show another value's name. The lists are read after sign-in; the app keeps the last copy for a start without a connection.

**Why.** Adding a value is now one change on the server, and an app already on a phone shows it with no new release.

**What a user notices.** No name or rule changed, but wrong ones now read right. Web: site contract and working hours, user, asset and PPM statuses read in Arabic too; the contract type on a client's page is the saved one; a site's third and fourth status no longer read "Inactive"; an overdue PPM shows its status. App: a PPM plan's frequency is a word, not "frequency: 4"; the request filter offers Overdue; work with no priority shows "—" where it used to say "Low".

**Data.** None. No migration. The lists that belong to Industrial (asset domain, level, criticality, site domain, meter readings, spare parts on a work order) are not in this version.

**Where.** Server: `app/Support/EnumCatalog.php`, `EnumCatalogController`; a new enum is added to that one list. Web: `core/hooks/useEnumLabels.ts`, `core/utils/enumLabels.ts` and `enumCatalog.ts`. App: `core/utils/enum_catalog.dart`, `AuthRepository.loadEnumCatalog`. `/service-types` and `/company-industries` stay for app builds from before this.

**Going back.** Remove the call to `/meta/enums` in the web and the app: every value they know today keeps its name.

<a id="cc-41"></a>
## CC-41 · How often a checklist runs

**Changed** 30 Dec 2026 (row 10 of `docs/v2/GENERAL-FEATURES.md`; CLS-06). It is IC-13 on `facility-industrial`.

**Before.** A frequency was asked for twice: on the checklist and on the PPM plan. Only the plan's was used. A Monthly checklist on a Weekly plan ran weekly, and its screen still said Monthly.

**Now.** Only the **plan** has a frequency. A checklist **shows** the frequency of the plans that use it, one or several, or "Not on a plan". The filter, the cards and the exports go by the same thing, counting only plans the user may see.

**What a user notices.** No Frequency field on the checklist form or in its Excel template. The list may show another frequency than before, because it is now the one that really runs.

**Why.** Two values for one thing, one of them ignored, told people the wrong schedule.

**Data.** The old value stays in `ppm_checklists.frequency` and is no longer read; new checklists leave it empty. A frequency sent by an older client is ignored. An Excel file made from the old template still imports.

**Where.** `Checklist::planFrequencies()`; `ChecklistResource` (`frequencies`, and `frequency` when there is exactly one); `ChecklistController`; the checklist template, import and exports; the web `ChecklistFrequencies.tsx`; migration `2026_12_25_110000_make_checklist_frequency_nullable`.

**Going back.** Revert the change and roll the migration back: a checklist saved without a frequency takes the most frequent of its plans, or Monthly when it has none.

<a id="cc-42"></a>
## CC-42 · The type of a work permit

**Changed** 30 Dec 2026 (row 10 of `docs/v2/GENERAL-FEATURES.md`; CLS-07). It is IC-14 on `facility-industrial`.

**Before.** The kind of work a permit covers was kept on each of its **tasks**, only the tasks' Excel import could set it, and no screen showed it. The permit itself had a "safety category" that mixes when (Pre Work, Post Work) with what (Emergency).

**Now.** The **permit** has a type, one of eight: Hot Work, Confined Space Entry, Working at Heights, Electrical Work, Excavation, Chemical Handling, Heavy Lifting, General Maintenance. The web form asks for it on a new permit; the list, the filter, the details page, the Excel template and the exports carry it. The safety category stays as a second, separate label.

**What a user notices.** One more required field on a new permit, a Permit Type column and filter, and the type in place of the fixed "per work" badge on the details page. An old permit without a type says "Not set" and can still be edited without choosing one.

**Why.** The permit type is what a safety officer looks for first, and one permit covers one kind of work.

**Data.** An old permit stays "Not set" until someone picks its type. Its tasks can't tell: the old form offered asset categories under the label "Work type", so their `work_type` may hold a category's id. The API doesn't require the type, so an older client still saves; a value outside the eight is refused. An old Excel file without the column still imports.

**Where.** `work_permits.work_type` (`WorkPermitWorkTypeEnum`); the permit requests, resource, counts, template, import and exports; the names come from the `work_permit_work_type` list (CC-40); the web `WorkPermitForm.tsx`, `PermitTypeBadge.tsx`, `WorkPermitFilters.tsx`; migration `2026_12_25_120000_add_work_type_to_work_permits`.

**Going back.** Revert the change and roll the migration back: the column goes, with the types chosen since.

<a id="cc-43"></a>
## CC-43 · Permissions that opened more than their name says

**Changed** 30 Dec 2026 (row 13 of `docs/v2/GENERAL-FEATURES.md`). It is IC-20 on `facility-industrial`, less production lines and spare parts, which are not in this version.

**Before.** Seeing a list also meant exporting it. Editing a site also meant deleting its buildings and changing its SLA. The names on the Roles screen did not say what a permission opens, and some opened nothing.

**Now.** Each of these is a permission of its own:

| New | Came out of | Needs the old one too |
|---|---|---|
| Export PPM, clients, incidents, work permits | View list | Yes |
| Delete buildings, floors, units and zones | Edit a site | Yes |
| The site's SLA | Edit a site | No |

- **No role lost or gained a right by the split.** Every role that had the old one was given the new one. Taking it away is a choice on the Roles screen.
- **The technician has no exports** (Moez): the app has none, and one of them was the list of clients. The client keeps theirs.
- **Asset categories and task groups** were the super admin's by role. They are now two permissions, which only the super admin has until someone gives them. Both are one list for every client and site, and their "?" says so.
- **Eleven permissions that change nothing** are no longer on the Roles screen. The roles keep them. The list is `PermissionEnum::withoutEffect()`: a name leaves it when the code starts to ask for it.
- **A "?" beside every permission** says what it opens and what it needs with it, in Arabic and English.

**What a user notices.** The export buttons follow the export permission. Before, some of them followed "import" or "manage plans", so a role that could export did not always see the button. It does now. `ppm.create_plan` was left as it is: it also edits and deletes plans, and its name says so.

**Why.** Moez asked for permissions with more detail, 26 Dec 2026.

**Data.** Six permissions (`2026_12_26_130000_split_wide_permissions`), two more and the technician's exports (`2026_12_26_140000_open_categories_and_task_groups_and_take_exports_from_technicians`).

**Going back.** Roll both migrations back with the code: the wide permissions open everything again.

**Where.** `PermissionEnum`, the `__construct` of each controller, `RolePermissionController`; the texts in `public/locales/*/roles.json`. Tests: `SplitPermissionsTest`, `RolesScreenTest`, `permissionHelp.test.tsx`.

<a id="cc-44"></a>
## CC-44 · Who may use the mobile app, and its tabs

**Changed** 30 Dec 2026 (row 14 of `docs/v2/GENERAL-FEATURES.md`). It is IC-10 on `facility-industrial`.

**Before.** Any active user could sign in to the app, and the app chose its tabs by the role's name.

**Now.**

- **Signing in on the app** needs the role's `mobile.access`. Every role starts with it. Taking it away works on the user's next call: the app signs them out and says why.
- **The tabs** follow the user's permissions, so a new role gets the pages its permissions open.
- **The supervisor's home** and **the site manager's home** each have a permission (`mobile.supervisor_home`, `mobile.site_manager_home`). Each role starts with its own home only.
- **The numbers on the home page** need `dashboard.home.view`, on the web and the app.

**Data.** Two migrations, permissions only: `2026_12_22_100000_grant_mobile_access_permission` and `2026_12_22_110000_grant_mobile_home_permissions`.

**Going back.** Tick the permissions on the Roles screen, or roll both migrations back with the code.

**Where.** `MobileClient`, `EnsurePlatformAccess`, `SupervisorHomeController`, `ManagerHomeController`; `main_page.dart` and `header_interceptor.dart` in the app. Tests: `MobileAccessTest`, `HomeByPermissionTest`, and two of the app's.

<a id="cc-45"></a>
## CC-45 · Where a user may work: web, mobile or both

**Changed** 30 Dec 2026 (row 15 of `docs/v2/GENERAL-FEATURES.md`). It is IC-23 on `facility-industrial`, less the store keeper, who comes with the warehouse (row 19).

**Before.** Everyone with an active account could use the web. The app went by the role only (CC-44).

**Now.** Two boxes on the user, **Web** and **Mobile app**, when a user is made and when they are edited.

- **The web** opens if the user's Web box is ticked.
- **The app** opens if the Mobile app box is ticked **and** the role has `mobile.access`. The role says who can have the app at all, and the box says which of them.
- **Closing a box works on the next call.** The user is signed out there and told why, in their language. Their session on the other one stays.
- **At least one stays open.** A role without the app cannot be left without the web. A super admin always has both.
- **What a user may do is still the permissions**, one list for the web and the app. The boxes only say where, and are not a security barrier.

Every existing user keeps both. A new **technician** or **client** starts with the app only (Moez, 28 Dec 2026), and the form can change it. Every other new user starts with both.

**App builds from before this change** do not say they are the app, so neither the role nor the boxes stop them. They have to be updated first.

**Data.** `users.web_access` and `users.mobile_access`, both on by default (`2026_12_28_100000_add_platform_access_to_users_table`).

**Going back.** Tick both boxes for everyone, or roll the migration back with the code.

**Where.** `PlatformAccess`, `EnsurePlatformAccess`, `AuthService::login()`; `PlatformAccess.tsx` on the web. Tests: `PlatformAccessTest`, `PlatformAccess.test.tsx`, `AddUser.test.tsx`.

<a id="cc-46"></a>
## CC-46 · One list of spare parts on a work order

**Changed** 30 Dec 2026 (row 18 of `docs/v2/GENERAL-FEATURES.md`). It is S3 on `facility-industrial`, less the machine's parts list and the stock (row 19).

**Before.** Two lists that did not know each other. A PPM had the parts already fitted, typed on its page. A corrective had the parts asked for, shown on its page with no way to add one there and nothing after the request: nobody could accept, refuse or hand out a part.

**Now.** One list on both kinds of work order. Each part goes **requested → approved → issued → used**, or ends **rejected** or **cancelled**.

- **Asking, recording as fitted and cancelling** follow the rule of the work order itself: the technician it is assigned to, or someone who may act on their behalf (`work_orders.execute`). Only the person who asked can cancel, and only before the approval.
- **Approving, rejecting and issuing** need the new permission `work_order_parts.approve`: super admin, admin, site manager and supervisor start with it. A rejection needs a reason.
- **A part fitted without a request** is recorded straight as used, as on a PPM before. It can be removed if it was a mistake. A part that was asked for keeps its history.
- **The department's supervisors are told** of a request, and the company's procurement address if it has one.
- **A closed work order's parts can no longer change** through the steps.
- **"With spare parts"** on the PPM list, its export and the asset's history count every part that is not rejected or cancelled. The export says the status.

The part is written in words, with an optional number. Picking it from a list is in Industrial only (row 19, P19). The app has no page for parts yet.

**Data.** A new table `work_order_parts` (`2026_12_13_110000`), the rows of the two old tables copied into it once (`_110100`), and the permission (`_110200`). The old tables stay as they were and are no longer written to. The old addresses (`work-orders/{id}/spare-parts`, `spare-parts/{id}`, `corrective-work-orders/{id}/spare-parts-requests`) answer as before from the new table.

**Going back.** Roll the three migrations back with the code. The old rows are still in their tables; parts added since are not in them and are lost.

**Where.** `App\Services\Industrial\WorkOrderPartService` (every rule; the name is the one it has on `facility-industrial`), `WorkOrderPartController`, `WorkOrderPartResource` (`can`: the buttons), `WorkOrderPartStatusEnum`; the web `dashboard/workOrderParts`. Tests: `WorkOrderPartsTest`, `WorkOrderPartsPanel.test.tsx`.

<a id="cc-47"></a>
## CC-47 · Nobody deletes their own account from the app

**Changed** 31 Dec 2026 (A2 in `docs/WORK-SPLIT.md`, asked for by Arafa on 28 Dec). 🟢

**Before.** Every profile page in the app had a "Delete account" button. Two presses removed the account, with the work still assigned to it.

**Now.** The button is gone, and the server refuses the request from everyone (403, with the reason in the user's language), because apps installed earlier still show the button. An account is deleted from the Users page only, by whoever has that permission.

**Check it.** On an older app, press "Delete account": the message says to ask the administrator, and the user stays signed in. `DeleteAccountRefusedTest`.

<a id="cc-48"></a>
## CC-48 · Every change leaves a line, and the super admin reads them on a screen

**Changed** 31 Dec 2026 (step 5.3, decisions P8 and A1 to A6; `docs/v2/AUDIT-LOG.md`). 🟡

**Before.** Work orders, assets and the archiving of a site left lines in `system_logs`. Everything else left nothing: users, roles and their permissions, clients, departments, categories, places, PPM plans, checklists, SLA, incidents, work permits, and signing in. A background job wrote the lines after the change, so a line could be lost. No screen showed them, and whoever was given `view system logs` could read the lines of every client.

**Now.**

- **Every change leaves a line** with who, when, from where, and the values before and after. Signing in, a wrong password, a lock, signing out and a password change leave one too, and so does every export.
- **The line is saved with the change.** Neither can exist without the other, and no line can be changed or deleted by the system.
- **"Activity log"** in the web menu, for the super admin only. `view system logs` is no longer offered on the Roles screen, and holding it is not enough.
- **Notifications** stay stored and are hidden unless asked for.
- **"Change history"** on the page of an asset, a PPM plan, a user, a site and a role shows that record's last five lines, for the super admin.
- **Three things alert the other super admins at once:** the permissions of a role changed, someone was made super admin or admin, an account was locked after wrong passwords.
- **Lines older than a year** move to a file that nothing deletes, on the first of each month. A line leaves the table only after its file was written and read back, and the move leaves a line.
- **The "Recent activity" cards** no longer show notifications, sign-ins or changes to accounts.

**Flow.** A record is saved → its `Audited` trait compares the values → one line in the same transaction → the screen turns numbers into names ("Status: Active → Suspended").

**Data.** Nothing is moved and no table changes. The log starts on the day this is released: earlier changes were never recorded.

**Going back.** Revert the commit. The lines already written stay and do no harm. Lines moved to files stay in the files.

**Where.** `App\Models\Concerns\Audited`, `App\Support\Audit\*`, `SystemLogService`, `SystemLogController`; the web `dashboard/activityLog`. Tests: `AuditTrailTest`, `AuditCoverageTest`, `ChecksAuditLog`.

<a id="cc-49"></a>
## CC-49 · Only the super admin deletes a corrective request, with a reason

**Changed** 31 Dec 2026 (A9 in `docs/WORK-SPLIT.md`, asked for by Arafa, decided by Moez on 28 Dec). 🟢

**Before.** The server deleted a request for any role that held `corrective_requests.delete`, without asking why, and no page had the button.

**Now.**

- **A "Delete" button** on the page of a corrective request, for the super admin only. The server refuses everyone else, whatever their role was given, and the Roles screen no longer offers the permission.
- **For trial and duplicate requests.** Real work is closed, not deleted, or the reports and the time figures change.
- **A reason is asked for.** The activity log keeps who, when and why.
- **The request leaves the lists and the reports** and stays in the database, so it can be brought back by a developer.
- **Refused** while spare parts issued on it have not been returned. A part fitted without being issued doesn't stop it.

PPM work orders are not part of this.

**Data.** Nothing changes. Roles keep the permission; it does nothing.

**Going back.** Revert the commit.

**Where.** `CorrectiveWorkOrderController::destroy`, `DeleteCorrectiveWorkOrderRequest`, `CorrectiveWorkOrderService::remove`; the web `DeleteRequest.tsx`. Tests: `DeleteCorrectiveRequestTest`, `DeleteRequest.test.tsx`.

<a id="cc-50"></a>
## CC-50 · One person can have more than their role

**Changed** 31 Dec 2026 (step 5.4, M7 in `docs/WORK-SPLIT.md`, decided by Moez on 26 Dec). 🟡

**Before.** What a person may do came from their role alone. To let one supervisor delete PPM work orders, every supervisor had to be able to.

**Now.**

- **"Extra permissions"** on a user's page opens the same list as the Roles screen. What the role gives is ticked and can't be changed there; anything else can be added for this person alone.
- **It only adds.** To take something away, change the role.
- **The super admin alone** sees it and saves it, with a reason. The server refuses everyone else. A super admin's own page has no button: they have everything.
- **It works on the web and in the app**, on every site the person has. The app picks it up the next time it is opened.
- **It goes when the role changes.** Saving a user without changing the role keeps it.
- **The activity log keeps** who gave what to whom, and why. On the web it now writes permissions by their names, here and for roles.
- **An extra can open the app** for someone whose role doesn't, so it counts when their web and mobile boxes are saved (IC-23), and it can't be taken away while it is their only way in.

**What stays by role.** Which records a person sees (a client's own requests, a supervisor's departments), whom they may manage, and which home page and tabs the app opens. An extra adds actions; it doesn't turn one role into another.

**Data.** Nothing changes. The table was there and empty.

**Going back.** Revert the commit. Extras already given would stay in `model_has_permissions` and keep working: empty it as well.

**Where.** `UserPermissionsController`, `App\Support\ExtraPermissions`, `GET` and `PUT /users/{user}/permissions`; the web `ExtraPermissionsPage.tsx`. Tests: `ExtraPermissionsTest`, `ExtraPermissionsPage.test.tsx`.

<a id="cc-51"></a>
## CC-51 · An import is for one site, chosen first

**Changed** 31 Dec 2026 (A8 in `docs/WORK-SPLIT.md`, asked for by Arafa on 28 Dec). 🟡

**Before.** The templates differed: some listed every site the user has, some the site they work on, some no site at all. Nothing on a filled file said which site it was for, so it could be imported into another one.

**Now.**

- **The site comes first** in every import window: assets, PPM plans, checklists, their tasks, work permits and incidents. The template can't be downloaded before it is chosen. Buildings, floors and units already take the site of the page they are on.
- **The template holds that site's lists only.** The PPM plan template also got a list of the site's departments.
- **A file made for another site is refused** before anything is imported, and the message says which site it was made for. If the person may not see that site, its name is left out.
- **Tasks** are taken only for a checklist offered at the chosen site, or a work permit of it. A checklist shared by two sites is fine for either.
- **Asset numbers** in the template start after the last one given at the site; before, a second file repeated the first one's. A row with only its ready-made number is skipped, not reported as an error.
- The "required fields" in the windows now match what the server asks for.

**What stays.** Importing sites themselves. A file filled before this change still works: it has no site on it, so its rows are checked against the chosen site.

**Data.** Nothing changes.

**Going back.** Revert the commit. Files made since then keep an extra sheet at the end, which the old import ignores.

**Where.** `App\Support\TemplateSite` (the last sheet's name, `Site <id>`), `HandlesSiteScoping::siteIdForImport`, `QueuedImportService`; the web `useImportSite` and `ImportSiteField.tsx`. Tests: `OneSiteImportTest`, `ImportForOneSite.test.tsx`.

<a id="cc-52"></a>
## CC-52 · The app says its version, and an old one can be asked to update

**Changed** 31 Dec 2026 (A7 in `docs/WORK-SPLIT.md`; steps C and E of `docs/v2/API-STANDARDS.md`, decision D22). 🟡

**Before.** The server could not tell an old app from a new one. A failed QR scan was answered as a success with a message in it, and its dates came in English words.

**Now.**

- **The app sends its version** with every call (`X-App-Version`).
- **The server can name the oldest app it accepts**: `LOWEST_APP_VERSION` in its `.env`. An older app, or one that sends no version, gets one screen, "Please update the app", in Arabic or English, with "Try again". Work saved on the phone while offline stays and is sent by the new version.
- **It is empty for now, so every app is accepted** and nobody sees that screen.
- **A new app gets the standard replies**: values under `data`, times with their zone, and a failed scan answered as a real error with its reason in the user's language. The screens write dates and an asset's type and status in that language too.

**What stays.** Apps already installed get exactly the replies they always got.

**Data.** Nothing changes.

**Going back.** Revert the commit. To stop asking for an update at once, empty `LOWEST_APP_VERSION`.

**Left.** Step F: when everyone has a new app, set the lowest version, then remove the old fields.

**Where.** `App\Support\MobileClient`, `App\Support\ApiTime`, `EnsureAppVersion`, `AssetController::scanQr`; in the app `app_update.dart`, `api_reply.dart`, `update_required_page.dart`. Tests: `AppVersionTest`, `app_update_test.dart`.

<a id="cc-53"></a>
## CC-53 · An asset's status and maintenance dates follow its work orders

**Changed** 31 Dec 2026 (decision P22). 🟡

**Before.** They were typed by hand and stayed as typed. An asset could read "Operational" while a technician was working on it, or show a next maintenance date long past.

**Now.**

- **Under Maintenance** while one of the asset's work orders is In progress or On hold, corrective or PPM; back to **Operational** when none is left.
- **Offline and Critical** are set by a person, and work orders never change them.
- **Last maintenance** is the day its latest PPM was completed. **Next maintenance** is the due date of its earliest open PPM, a late one included, on the asset's page and in the QR scan.
- **An asset with no PPM work order keeps its typed dates.**
- **Under Maintenance can't be chosen by hand**: it is not offered in the asset's form or its import template, and the server refuses it with the reason.
- **Another request can be raised while work goes on.** An asset Under Maintenance was refused; now only an Offline one is.

**Data.** No migration. Every night at 01:30 each asset is worked out again, so assets that were there before are put right on the first night (or at once with `php artisan assets:refresh-maintenance-state`). A status "Under Maintenance" typed by hand on an asset with no work in progress becomes Operational.

**Going back.** Revert the commit; the last values stay.

**Industrial** has had this for its machines since step S2. When this reaches it, one rule serves both kinds of asset: its own copy of the class goes, and its "facility assets keep their manual status" with it.

**Where.** `App\Services\AssetMaintenanceState`, `App\Observers\WorkOrderAssetObserver`, `RefreshAssetMaintenanceState`, `ActiveExists::asset`. Tests: `AssetMaintenanceStateTest`.
