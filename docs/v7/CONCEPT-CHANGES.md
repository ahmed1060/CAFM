# V7 / Industrial: concept changes

What each existing concept was, what it is on `v7-industrial`, and how to go back. The rule, the shape of an entry and the general "Going back" steps are in `docs/CONCEPT-CHANGES.md`, which holds the changes made in V2 (CC-1 and on). This file holds only what V7 adds or changes for **Industrial** assets.

**The one rule behind all of them:** an industrial rule applies only to Industrial assets. **Facility assets, plans and requests work as in V2** (owner, 22 Dec 2026). So "going back" for a facility site is always the same: keep its **Site domain** on Facility, and none of this is seen there.

🟢 easy · 🟡 with care · 🔴 needs the old backup. The migrations are listed one by one, each with its rollback, in `docs/v7/DATABASE.md`.

## The industrial cycle

```
Site (Industrial or Both)
  └─ Production line ─ Machine ─ Unit ─ Component        each with an Asset ID; the machine has a running-hours counter
                          │
                          ├─ PPM plan: every N running hours, or every N days / weeks / months / years, whichever comes first
                          │     reading (or the nightly run) reaches the due point ─> one work order for that machine
                          │     finished, with the reading ─> the next count starts from there
                          │
                          ├─ Request: machine scanned or picked ─> work order
                          │
                          └─ Parts list (catalog) ─> part on a work order: requested ─> approved ─> issued ─> used
                                                                              └─> rejected / cancelled
A work order In progress or On hold ─> the machine shows Under maintenance ─> the last one closes ─> Operational
```

## Index

| # | Concept | Changed | Going back |
|---|---|---|---|
| [IC-1](#ic-1) | What an asset is | 9 Dec 2026 | 🟡 |
| [IC-2](#ic-2) | What a site may hold | 22 Dec 2026 | 🟢 |
| [IC-3](#ic-3) | When a PPM falls due | 13 Dec 2026 | 🟡 |
| [IC-4](#ic-4) | When a machine's PPM is overdue | 24 Dec 2026 | 🟢 |
| [IC-5](#ic-5) | A machine's status and maintenance dates | 13 Dec 2026 | 🟢 |
| [IC-6](#ic-6) | The machine on a request | 13–22 Dec 2026 | 🟢 |
| [IC-7](#ic-7) | Spare parts on a work order | 13–22 Dec 2026 | 🟡 |
| [IC-8](#ic-8) | Where a part's name comes from | 23 Dec 2026 | 🟡 |
| [IC-9](#ic-9) | The machine's ID | 23 Dec 2026 | 🟢 |
| [IC-10](#ic-10) | Who may use the mobile app | 22 Dec 2026 | 🟢 |
| [IC-11](#ic-11) | Which machines a client may put on a request | 24 Dec 2026 | 🟢 |
| [IC-12](#ic-12) | An incident's type, classification and place (whole system, Facility too) | 25 Dec 2026 | 🟢 |
| [IC-13](#ic-13) | How often a checklist runs (whole system, Facility too) | 25 Dec 2026 | 🟢 |
| [IC-14](#ic-14) | The type of a work permit (whole system, Facility too) | 25 Dec 2026 | 🟢 |
| [IC-15](#ic-15) | Where the names of statuses and types come from | 25 Dec 2026 | 🟢 |
| [IC-16](#ic-16) | Importing a file twice | 25 Dec 2026 | 🟢 |
| [IC-17](#ic-17) | The stock of a spare part | 26 Dec 2026 | 🟡 |
| [IC-18](#ic-18) | Who hands out a spare part | 26 Dec 2026 | 🟢 |
| [IC-19](#ic-19) | When a spare part must be ordered again | 26 Dec 2026 | 🟢 |
| [IC-20](#ic-20) | Permissions that opened more than their name says | 26 Dec 2026 | 🟢 |
| [IC-21](#ic-21) | Who can report an incident | 27 Dec 2026 | 🟢 |
| [IC-22](#ic-22) | Who can raise a request from the app | 28 Dec 2026 | 🟢 |
| [IC-23](#ic-23) | Where a user may work: web, mobile or both | 28 Dec 2026 | 🟢 |

---

<a id="ic-1"></a>
## IC-1 · What an asset is

**Changed** 9 Dec 2026 (S1, decision A1). 🟡

**Before.** One flat list. Every asset was the same kind, with a category and a site, and nothing said that one was part of another.

**Now.** Every asset has an **Asset Domain**: Facility (as before) or Industrial. An Industrial asset also has a **level**, Machine → Unit → Component, a parent (none for a machine), a production line, its place on the line, and a criticality A, B or C. A unit or component takes its line from its machine.

**Why.** A plant looks after machines made of units, and the work and the parts belong to one of them.

**Data.** Every asset that existed became Facility.

**Where.** `AssetDomainEnum`, `IndustrialLevelEnum`, table `production_lines`, design in `S1-asset-type.md`.

**Going back.** Leave assets on Facility. Removing the columns loses the machine trees: export them first.

<a id="ic-2"></a>
## IC-2 · What a site may hold

**Changed** 22 Dec 2026 (owner). 🟢

**Before.** A site had a business type (Mall, Hospital, Industrial…), for information only.

**Now.** It also has a **Site domain**: Facility, Industrial or Both. A Facility site refuses an Industrial asset. On a Both site, a request with no machine asks which of the two it is for.

**Data.** Existing sites became Facility; a site that already held an Industrial asset became Both.

**Where.** `sites.site_domain`, `work_orders.request_domain`, `SiteDomainEnum`.

**Going back.** Set the site to Both: nothing is refused by domain.

<a id="ic-3"></a>
## IC-3 · When a PPM falls due

**Changed** 13 Dec 2026 (S4). 🟡

**Before, and still so for a classic plan.** By the calendar only. One due date for the whole plan, which moves on by the frequency **whether or not the work was done**.

**Now, for a plan on machines.** Every N **running hours**, every N days, weeks, months or years, or **whichever comes first**.

| | Classic plan | Machine plan |
|---|---|---|
| Counted | Once for the plan | For each machine |
| Next one counts from | The plan's calendar | When it was **last done** on that machine |
| Open at the same time | One for each cycle | **One** for each plan and machine: no new one until it is finished |
| Made by | Nightly run, 01:00 | A reading that reaches the hours, or the nightly run at 01:15 |
| Checklist | Must cover the asset | Required on the plan, and must cover the machine |

**Flow.** Enter a reading (one machine, or a round of the line) → the due hours or date is reached → the work order is made → finish it with the current reading → the next due point is set. A reading lower than the last is refused, unless the meter was replaced.

**Why.** Makers state most maintenance in running hours. A machine that stood still doesn't need it, and one that ran double needs it sooner.

**Where.** `RunningHoursSchedule`, `asset_ppm_plan` (due hours and date), table `asset_meter_readings`, design in `S4-running-hours-ppm.md`.

**Going back.** Clear the hours and the calendar limit on a plan and it is a classic plan again; set its start date. The readings stay.

<a id="ic-4"></a>
## IC-4 · When a machine's PPM is overdue

**Changed** 24 Dec 2026, with CC-1. 🟢

**Before.** As in CC-1: a plan with no number of days made its work order overdue at 12:01 AM of its own due day. For running hours that means the day the reading was entered, so the PPM was **overdue the moment it was made**.

**Now.** The same rule as CC-1: "Due within (days)", counting the day it falls due; empty means that day only. The largest number is the plan's **calendar limit** (every 2 months: 60 days). A plan by running hours only has no calendar cycle, so any number up to a year is accepted.

The form suggests a tenth of the shorter of the two: the calendar limit, or the hours counted as a machine that never stops (24 a day). Every 3,000 h gives 12 days, every 500 h gives 2, every 120 h gives 1. It never suggests more than 36 days, as for a yearly plan. The user can change it.

**To decide per plan.** Machine plans loaded without a number are overdue from the next day. For work that needs a planned stop, set a number.

**Where.** `PpmDueWindow`, used by `RunningHoursSchedule`; `FitsPpmCycle` for the plan's requests and import; `dueDays.ts` on the web.

**Going back.** With CC-1.

<a id="ic-5"></a>
## IC-5 · A machine's status and maintenance dates

**Changed** 13 Dec 2026 (S2), Industrial only since 22 Dec. 🟢

**Before, and still so for Facility.** Status, last and next maintenance dates were typed by hand and never followed the work.

**Now, for Industrial.** They follow the work orders:

- **Under maintenance** while any of its work orders is In progress or On hold; Operational when the last one ends.
- **Offline** and **Critical** are still set by a person, and the system never overwrites them.
- **Last** maintenance is its latest finished PPM; **next** is its earliest open PPM, even when that is overdue.

**Where.** `AssetMaintenanceState`, `WorkOrderAssetObserver`.

**Going back.** Take the `refreshAssets()` calls out of the observer, and allow the fields in the asset form again. **Don't remove the observer itself:** it also starts the next running-hours count (IC-3). The last values stay.

<a id="ic-6"></a>
## IC-6 · The machine on a request

**Changed** 13–22 Dec 2026 (S2, decisions M1 and M2). 🟢

**Before.** The machine was optional and showed for one kind of request only. A client's list was empty, and a machine of another site could be sent.

**Now.** Everyone who can raise a request can pick or **scan** a machine of that site. The machine is required on an Industrial request for a Hard department. If it already has an open order, the form says so and the user chooses. A site may turn on **Require machine scan** (off by default): the machine must then be scanned, and staff may pick it with a reason, for example a damaged sticker.

**Where.** `MachineOnRequestGuard`, `sites.require_machine_scan`, `/assets/options` and `/assets/lookup`.

**Going back.** Turn the switch off on the site: picking from the list is enough.

<a id="ic-7"></a>
## IC-7 · Spare parts on a work order

**Changed** 13–22 Dec 2026 (S3). 🟡 This one is for **both** domains.

**Before.** Two lists that never met: on a request, parts **asked for**; on a PPM, parts **used**. A part asked for never became a part used.

**Now.** One list for both kinds, and each part moves: **requested → approved → issued → used**, or rejected or cancelled. A part from the technician's own stock can be recorded straight as used. Requesting, using and cancelling need `work_orders.execute`; approving and issuing need `work_order_parts.approve`. The parts of a closed work order can't change.

**Data.** Every old row was copied once. The two old tables are still there, unread.

**Where.** Table `work_order_parts`, `WorkOrderPartService`, design in `S3-spare-parts.md`.

**Going back.** The old rows are in the old tables. Parts added since are only in the new one, and would have to be copied back.

**Who issues** changed on 26 Dec: IC-18.

<a id="ic-8"></a>
## IC-8 · Where a part's name comes from

**Changed** 23 Dec 2026 (parts catalog). 🟡

**Before, and still so for Facility.** Free text, typed each time.

**Now, for Industrial.** Picked from the **machine's own parts list**, which comes from the company's catalog. Free text is refused. Each part can have stock and min stock per site and several suppliers; **an empty stock means unknown, not zero**, and using a part doesn't take it from the stock yet.

**Who.** Everyone on the job sees the machine's list. Only `spare_parts.manage` (super admin to begin with) adds or changes parts.

**Where.** Tables `spare_parts`, `asset_spare_parts`, `spare_part_stocks`, `suppliers`; `work_order_parts.spare_part_id`.

**Going back.** Allow free text for Industrial in the parts request again. Each work order keeps the part's number and description as text, so old orders stay readable.

<a id="ic-9"></a>
## IC-9 · The machine's ID

**Changed** 23 Dec 2026. 🟢

**Before.** Files matched a machine by its **serial number**. Our own ID for the machine was written there, so there was no place for the maker's real serial number.

**Now.** An Industrial asset has its own **Asset ID**, unique in its site. Files match by it. The serial number is free for the maker's.

**Data.** Each Industrial asset's Asset ID was filled from its serial number.

**Where.** `assets.asset_code`, migration `2026_12_23_110000`.

**Going back.** The serial numbers were not changed, so the old matching still finds them until someone types a real serial number.

<a id="ic-10"></a>
## IC-10 · Who may use the mobile app

**Changed** 22 Dec 2026 (owner). 🟢 This one is for **both** domains.

**Before.** Any user could sign in, and the app chose its tabs by the role's **name**.

**Now.** Signing in on the app needs `mobile.access` (every role has it to begin with), and the tabs follow the user's **permissions**. The supervisor and site manager homes each have their own permission.

**Where.** `mobile.access`, `mobile.supervisor_home`, `mobile.site_manager_home`.

**Going back.** Tick or untick them on the Roles screen.

<a id="ic-11"></a>
## IC-11 · Which machines a client may put on a request

**Changed** 24 Dec 2026 (owner, Moez: "Industrial بس"). 🟢

**Before.** Two rules met in the trial merge of v2 into v7. On v2 the client user had no asset picker on a request (PR 101), because the client can't list assets. On v7 (IC-6, decision M1) everyone who can raise a request, the client included, could pick or scan **any** asset at the site, Facility ones too.

**Now.** A client user picks or scans **only Industrial machines**. On a Facility site the client sees no machine field, as on v2. On an Industrial or Both site the client's list and QR scan hold Industrial machines only; a Facility sticker finds nothing. The server refuses a Facility asset sent by a client on a new request, an edit or a machine correction. Every other role is unchanged and may pick any asset at the site. On a Both site with no machine, the client still chooses Facility or Industrial (decision #11).

**Why.** The owner's rule that Industrial must not change Facility: a Facility request by a client stays exactly as on v2.

**Where.** `MachineOnRequestGuard::industrialOnly` and `assertClientMayPick` (the client is the `client_user` role); `/assets/options` (its `meta.industrial_only`) and `/assets/lookup`; `CorrectiveWorkOrderController` store and update; `RequestMachineController`; the web `DetailInputs.tsx`; the app's `MachineRules.showsPicker`.

**Going back.** Make `industrialOnly()` return false: the client picks any asset again, as in IC-6.

<a id="ic-12"></a>
## IC-12 · An incident's type, classification and place

**Changed** 25 Dec 2026 (fix plan 2.B step 1, CLS-05; owner, Moez: "ابدأ بالأربعة"). 🟢 **This one is for the whole system, Facility too.** Only the machine link is Industrial.

**Before.** An incident had a **type** (11 words such as Slip or Leak) and a **classification** (7, such as Personnel or Security), picked separately, so the two could disagree (Theft filed under Personnel). The phone had no types at all: it sent a classification's name as the type, and the server guessed the classification back from the words. An incident could not say which machine it happened on, nor the building or floor, except in free text.

**Now.**
- **One list of 16 types**, the same on the web, the phone, the Excel template and the server: the 11 old ones plus Equipment Failure, Process Deviation, Property Damage, Security and Other.
- **The type sets the classification.** Nobody picks both. Only **Other** asks for a classification.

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

- **An incident may point at a building and a floor** (web), on any site, and at a **machine** (web and phone), which must be an Industrial asset of the incident's site. On a Facility site there is no machine field. All three are optional.

**What a Facility user will notice.** The classification is no longer picked by hand, except for Other; five more types; optional building and floor on the web form; the phone lists types where it listed classifications.

**Why.** Two lists that say the same thing drift apart, and the reports by classification were only as good as the second pick. The machine link is what "which machines have incidents" needs later.

**Data.** Nothing old is rewritten. An incident saved before keeps its type, even a free-text one, and its classification, even if the type now carries another; the web form shows the difference with a **Correct it** button. Changing the type sets the new classification. Old incidents have no machine, building or floor. Phones with an older build keep working: the server turns the classification they send into its type (Personnel becomes Safety Incident, Equipment Asset becomes Equipment Failure, and so on).

**Where.** `IncidentTypeEnum::classificationMap()`; the web adds a type that only the server knows from the `incident_type` list of `/meta/enums` (IC-15); `IncidentService` create and update; `IncidentLinks`; `IncidentController::storeMobile`; `/assets/options` and `/assets/lookup` with `for=incident`; `IncidentTemplateImport`; the web `IncidentForm.tsx`, `IncidentClassificationField.tsx`, `IncidentLinkFields.tsx`; the app's `IncidentTypeEnum` and `create_incident_page.dart`; migration `2026_12_25_100000_add_asset_and_location_to_incidents`.

**Going back.** Revert the branch. Rolling the migration back drops the three links, so any chosen since are lost; types and classifications stay, and an incident saved with one of the five new types shows that word as it is.

<a id="ic-13"></a>
## IC-13 · How often a checklist runs

**Changed** 25 Dec 2026 (fix plan 2.B step 2, CLS-06; owner, Moez: "ابدأ بالأربعة"). 🟢 **This one is for the whole system, Facility too.**

**Before.** A frequency was asked for twice: on the checklist and on the PPM plan. Only the plan's was used. A Monthly checklist on a Weekly plan ran weekly, and its screen still said Monthly.

**Now.** Only the **plan** has a frequency. A checklist **shows** the frequency of the plans that use it, one or several, or "Not on a plan". A machine plan shows its own interval ("500 h", "6 months"): its frequency is only the unit of its calendar limit, so the filter and the cards count it only when that limit is every 1. The filter, the cards and the exports go by the same thing, counting only plans the user may see.

**What a Facility user will notice.** No Frequency field on the checklist form or in its Excel template. The list may show another frequency than before, because it is now the one that really runs. A checklist on no plan shows none.

**Why.** Two values for one thing, one of them ignored, told people the wrong schedule.

**Data.** The old value stays in `ppm_checklists.frequency` and is no longer read; new checklists leave it empty. An older client that still sends a frequency is answered as before, and the value is ignored. An Excel file made from the old template, with its Frequency column, still imports.

**Where.** `Checklist::planFrequencies()` and `planSchedules()`; `PpmPlan::runsAtItsFrequency()`; `ChecklistResource` (`schedules`, `frequencies`, and `frequency` when there is exactly one); `ChecklistController`; the checklist template, import and exports; the web `ChecklistFrequencies.tsx`; migration `2026_12_25_110000_make_checklist_frequency_nullable`. The other half of CLS-06 (a plan's assets must match its checklists' categories) was done in Phase 1: `PpmPlanSiteLinks::assertAssetsCovered`.

**Going back.** Revert the branch and roll the migration back: a checklist saved without a frequency takes the most frequent of its plans, or Monthly when it has none.

<a id="ic-14"></a>
## IC-14 · The type of a work permit

**Changed** 25 Dec 2026 (fix plan 2.B step 3, CLS-07; owner, Moez: "ابدأ بالأربعة"). 🟢 **This one is for the whole system, Facility too.**

**Before.** The kind of work a permit covers (Hot Work, Confined Space Entry…) was kept on each of its **tasks**, and only the tasks' Excel import could set it. No screen showed it. The permit itself had a "safety category" that mixes when (Pre Work, Post Work) with what (Emergency).

**Now.** The **permit** has a type, one of eight: Hot Work, Confined Space Entry, Working at Heights, Electrical Work, Excavation, Chemical Handling, Heavy Lifting, General Maintenance. The web form asks for it on a new permit; the list, the filter, the details page, the Excel template and the exports carry it. The safety category stays as a second, separate label.

**What a Facility user will notice.** One more required field on a new permit, a Permit Type column and filter, and the type in place of the fixed "per work" badge on the details page. An old permit without a type says "Not set" and can still be edited without choosing one.

**Why.** The permit type is what a safety officer looks for first, and one permit covers one kind of work.

**Data.** An old permit says "Not set" until someone picks its type. Its tasks can't tell: on the live data their `work_type` holds an asset category's id, because the old form offered categories under the label "Work type" (found on a copy, 25 Dec). The tasks keep what they have. The API doesn't require the type, so an older client still saves; a value outside the eight is refused. An old Excel file without the column still imports.

**Where.** `work_permits.work_type` (`WorkPermitWorkTypeEnum`); the permit requests, resource, counts, template, import and exports; the names come from the `work_permit_work_type` list (IC-15); the web `WorkPermitForm.tsx`, `PermitTypeBadge.tsx`, `WorkPermitFilters.tsx`; migration `2026_12_25_120000_add_work_type_to_work_permits`. The other half of CLS-07 (assets linked by hand are checked against the site and kept on the next edit) was done in Phase 1: `WorkPermitService::resyncAssetsKeepingManual`.

**Going back.** Revert the branch and roll the migration back: the column goes, with the types chosen since. The tasks' own types are untouched.

<a id="ic-15"></a>
## IC-15 · Where the names of statuses and types come from

**Changed** 25 Dec 2026 (CLS-12, plan step 2.A.1). 🟢 This one is for **both** domains.

**Before.** The server, the web and the app each had their own copy of every fixed list (statuses, priorities, types, frequencies). A value added on the server showed on the web as a raw key, and in the app as another value's name: an unknown status read "Submitted", an unknown priority "Low". Several web copies had drifted from the server.

**Now.** The server gives every list in one answer, `GET /api/v1/meta/enums`: each value's id with its English and Arabic name. The web and the app find a name by the **id**: their own translation first, then the server's name for a value they don't know, then "—". They never show another value's name. The lists are read after sign-in; the app keeps the last copy for a start without a connection.

**Why.** Adding a value is now one change on the server, and an app already on a phone shows it with no new release.

**What a Facility user notices.** No name or rule changed, but wrong ones now read right. Web: the site filters, site contract and working hours, user, asset and PPM statuses read in Arabic too; the contract type on a client's page is the saved one; a site's third and fourth status no longer read "Inactive"; an overdue PPM shows its status. App: a PPM plan's frequency is a word, not "frequency: 4"; the request filter offers Overdue; work with no priority shows "—" where it used to say "Low".

**Data.** None. No migration.

**Where.** Server: `app/Support/EnumCatalog.php`, `EnumCatalogController`; a new enum is added to that one list. Web: `core/hooks/useEnumLabels.ts`, `core/utils/enumLabels.ts` and `enumCatalog.ts`. App: `core/utils/enum_catalog.dart`, `AuthRepository.loadEnumCatalog`. `/service-types` and `/company-industries` stay for app builds from before this.

**Going back.** Remove the call to `/meta/enums` in the web and the app: every value they know today keeps its name.

<a id="ic-16"></a>
## IC-16 · Importing a file twice

**Changed** 25 Dec 2026 (BE-14, PERF-05, step 4.2). 🟢 For **both** domains.

**Before.** Uploading a file again made its records again, unless a serial number or code stopped them. An import that stopped half way didn't say what it had saved. An error could name the wrong row. Every part of an import opened the whole workbook again.

**Now.** The system remembers each row that made a record. The same row, uploaded again to the same site, adds nothing, and the result says how many rows were already imported. So a corrected file can be uploaded whole: only its new or changed rows are added. A row whose record was deleted is imported again, and a file may hold the same row twice. An import that stops says how many it saved; uploading the file again adds the rest. Errors name the row as it is in Excel.

**A changed row is a new row.** An import adds, it doesn't edit: correcting a building's name in the file adds a second building. This is as before. The parts file is different: it updates (IC-8).

**Templates.** Serial numbers, codes, models and part numbers are text cells, so `00123` stays `00123`.

**Data.** New table `import_rows` (migration 25). Files imported before this are not known to it.

**Going back.** Revert the code and roll the migration back.

**Where.** `app/Imports/Support/SheetRows.php`, `app/Services/ImportRowLedger.php`, `ReadsImportSpreadsheet`, `ImportBatchCompletionService`. Web: `core/hooks/useImportStatus.tsx`.

<a id="ic-17"></a>
## IC-17 · The stock of a spare part

**Changed** 26 Dec 2026 (step 5.1, part 1). 🟡 Industrial only. Facility parts keep free text and have no stock.

**Before.** The stock on hand was a number typed over the old one. Nobody could see who changed it or why, and issuing a part to a work order didn't touch it.

**Now.** Every change is a line in the part's history: counted, received, issued or returned, with who, when, how many, and the work order or the purchase order. The number is the sum of those lines.

- **Approve** keeps the quantity for that work order. **Available** is what is on hand less what is kept.
- **Issue** takes it out, and is refused when there isn't enough, or when what is there is kept for a work order approved earlier.
- **Return** puts back what wasn't used, once, even after the work order is closed.
- **Count** needs a reason when it changes a known number. **Receive** needs a first count.
- An approved part can still be rejected until it is issued.
- A part never counted at a site is issued as before, and no number changes.

**Data.** New table `spare_part_movements`, with an opening line for each known stock, and four columns (migrations 26 and 27).

**Going back.** Revert the code and roll the two migrations back: the stock numbers stay, the history is lost.

**Where.** `StockService`, `WorkOrderPartService`, `SparePartMovement`; design in `WAREHOUSE-DESIGN.md`. Web: `spareParts/PartStockDialog.tsx`, `workOrderParts/WorkOrderPartsPanel.tsx`.

<a id="ic-18"></a>
## IC-18 · Who hands out a spare part

**Before.** Whoever approved a part also issued it. Whoever managed the parts catalog changed the stock.

**Now.** A new role, **Store Keeper**, tied to its site, on the web only. It has one page, **Warehouse**: what is waiting to be issued, the stock, and what may come back.

- **A site with a keeper:** the approver approves, the keeper issues and takes back. Two people, two signatures.
- **A site with no keeper:** the approver issues, as before. The same when the keeper's account is switched off.
- **The super admin** may always do both.
- **Counting** and **receiving** have their own permissions on the Roles screen, apart from managing the parts catalog.

**Why.** The person who allows a part to leave the store shouldn't be the one who takes it off the shelf (Q1 and Q2 in `WAREHOUSE-DESIGN.md`).

**Data.** One role and three permissions (migration 28). No table.

**Going back.** Switch the keeper's account off, or give them another role: the approver issues again at once. No code change.

**Where.** `StoreKeepers`, `WarehouseController`, `WorkOrderPartService::assertHandsOut()`. Web: `spareParts/WarehousePage.tsx`.

<a id="ic-19"></a>
## IC-19 · When a spare part must be ordered again

**Before.** A part showed "Below min" when what was on the shelf was under its minimum. Someone had to look.

**Now.** The Warehouse page has a **Reorder** list, and the store keeper and the site manager are told.

- On the list: what is **available** (on hand less kept for approved requests) is at or under the minimum, or more was approved than there is.
- **One notice per site**, looked for every hour, and once per part: again only after it was filled up.
- The list downloads as an Excel file with the supplier and the lead time.

**Why.** A part that is on the shelf but promised to a work order is already gone (Q5 in `WAREHOUSE-DESIGN.md`).

**Data.** One column (migration 29).

**Going back.** Take `warehouse:alert-reorder` out of `Console/Kernel.php`: no more notices; the list stays.

**Where.** `ReorderList`, `AlertReorder`, `ReorderListExport`. Web: `spareParts/WarehouseReorder.tsx`.

## IC-20 · Permissions that opened more than their name says

**Before.** Seeing a list also meant exporting it. Editing a site also meant deleting its buildings and changing its SLA. Editing an asset also meant deleting production lines.

**Now.** Each of these is a permission of its own:

| New | Came out of | Needs the old one too |
|---|---|---|
| Export PPM, clients, incidents, work permits | View list | Yes |
| Delete buildings, floors, units and zones | Edit a site | Yes |
| The site's SLA | Edit a site | No |
| Production lines | Edit an asset | No |
| Remove a part from a machine, or a supplier from a part | Manage the parts catalog | Yes |

- **No role lost or gained a right by the split.** Every role that had the old one was given the new one. Taking it away is a choice on the Roles screen.
- **The technician has no exports** (Moez): the app has none, and one of them was the list of clients. The client keeps theirs.
- **Asset categories and task groups** were the super admin's by role. They are now two permissions, which only the super admin has until someone gives them. Both are one list for every client and site, and their "?" says so.
- **Ten permissions that change nothing** are no longer on the Roles screen. The roles keep them. The list is `PermissionEnum::withoutEffect()`: a name leaves it when the code starts to ask for it.
- **The export buttons** now follow the export permission. Before, some of them followed "import", so a role that could export did not always see the button. It does now.
- `ppm.create_plan` was left as it is.

**Why.** Moez asked for permissions with more detail, 26 Dec 2026.

**Data.** Eight permissions (migration 30), two more and the technician's exports (migration 31).

**Going back.** Roll back migrations 31 and 30 with the code: the wide permissions open everything again.

**Where.** `PermissionEnum`, the `__construct` of each controller. `RolePermissionController`. Tests: `SplitPermissionsTest`, `RolesScreenTest`.

## IC-21 · Who can report an incident

**Before.** A technician could not report an incident, and neither could the store keeper. In the app the form was on the technician's page only, so a client, a supervisor, a site manager and an admin had no way to open it.

**Now.** Every role can report an incident.

- **In the app:** an "Incident report" card on the home page of the technician, the client, the supervisor and the site manager, and above the requests list for the admin.
- **On the web:** as before, from the incident list. The store keeper sees that list now, because the form is opened from it.
- It is still a permission (`incidents.create`): taking it from a role on the Roles screen hides the card.

**Why.** Whoever sees an incident must be able to report it. Moez, 27 Dec 2026. This replaces the earlier choice (R1-R7) that technicians don't report incidents.

**Data.** Permissions only (migration 32).

**Going back.** Take `incidents.create` from the role on the Roles screen.

**Where.** `PermissionEnum`, `ReportIncidentSection` in the app.

<a id="ic-22"></a>
## IC-22 · Who can raise a request from the app

**Before.** The "New Request" card was on the client's home page only. A supervisor, a site manager and an admin had the permission to create a request but could use it on the web only.

**Now.** The card goes by the permission `corrective_requests.create`, whatever the role.

- **Where:** on the home page of the client, the supervisor and the site manager, and above the requests list for an admin, whose app has no home page.
- **The technician** still doesn't have the permission, so sees no card. Giving it on the Roles screen shows the card on the technician's home page after the next sign-in.
- **An admin** isn't bound to one site, so the form asks for the site first; the departments, buildings and machines are then that site's. Everyone else's request goes to their current site, as before, and the building list now holds that site's buildings only.

**Why.** Whoever may raise a request on the web must be able to raise it on the phone too. Moez, 28 Dec 2026.

**Data.** None: no migration, and nobody's permissions change.

**Going back.** Take `corrective_requests.create` from the role on the Roles screen (this closes the web form for it too).

**Where.** `NewRequestSection`, `SiteWidget` and `AddRequestPage` in the app.

<a id="ic-23"></a>
## IC-23 · Where a user may work: web, mobile or both

**Before.** Everyone with an active account could use the web. The app went by the role only (`mobile.access`, IC-10).

**Now.** Two boxes on the user, **Web** and **Mobile app**, when a user is made and when they are edited.

- **The web** opens if the user's Web box is ticked.
- **The app** opens if the user's Mobile box is ticked **and** the role has `mobile.access`. So the role says who can have the app at all, and the box says which of them.
- **Closing a box works on the next call:** the user is signed out there and told why, in their language. Their session on the other one stays.
- **At least one must stay open.** A role without the app (the store keeper) can't be left without the web. A super admin always has both.
- **What a user may do is still the permissions**, one list for the web and the app. The boxes only say where.

Every existing user keeps both. A new user has both ticked to begin with, except a **technician** or a **client**, who starts with the app only (Moez, 28 Dec); the form can change it. App builds that don't yet say they are the app (before `X-Client`) are not checked by the boxes.

**Why.** To decide for each person where they may work. Moez, 28 Dec 2026.

**Data.** Migration 33: `users.web_access` and `users.mobile_access`, both on by default.

**Going back.** Tick both boxes for everyone, or roll back migration 33 with the code.

**Where.** `PlatformAccess`, `EnsurePlatformAccess` (was `EnsureMobileAccess`), `AuthService::login()`; `PlatformAccess.tsx` on the web. The app needed no change.
