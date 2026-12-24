# S7: QA and demo

Status: **test cases written and run on the local copy (2026-12-13); VM rehearsal waits for Moez.** The demo script itself names the plant's machines, so it is kept with the owner's plant documents, not in the repository (P5).

## How to use this page

Each case says who does it, the steps, what must happen, the automated test that already checks it (`Website/Backend/tests/Feature/Industrial/`), and the result of the last run. Before a demo, run every case on the server the demo uses; write the date and the result in the last column, and any failure in `WORKLOG.md`.

Accounts: a super admin, a supervisor or site manager of the plant site, a technician of that site, and a client user of that site. Data: the plant site loaded through the templates (S6), at least one production line, machines with units and components, machine-schedule PPM plans.

## Test cases

| ID | Step | Who | Steps | Expected | Automated | Local 2026-12-13 |
|---|---|---|---|---|---|---|
| TC-01 | S1 | Super admin | Register an asset as Industrial / Machine with line, area, position, criticality | Saved; details show the industrial card; the asset list filters by domain and by line | `IndustrialAssetTest` | Pass |
| TC-02 | S1 | Super admin | Add a unit under the machine, a component under the unit | Saved; the machine's card lists them; a unit or component shows its machine's line | `IndustrialAssetTest` | Pass |
| TC-03 | S1 | Super admin | Try: a unit without a parent; a component under a component; line fields on a unit; industrial fields on a facility asset | Each refused with a message on the field | `IndustrialAssetTest` | Pass |
| TC-04 | S1 | Super admin | Site page > Production lines: add, rename, try to delete a line with machines | Add and rename work; delete refused while machines are on it | `ProductionLineTest` | Pass |
| TC-05 | S2 | Technician / supervisor | Start a work order on a machine, put it on hold, finish it | Machine Under Maintenance while in progress or on hold, Operational after; Offline and Critical are never overwritten | `AssetMaintenanceStateTest` | Pass |
| TC-06 | S2 | Supervisor | Finish a PPM of a calendar plan | The asset's last maintenance date = that PPM; next = the earliest open PPM | `AssetMaintenanceStateTest` | Pass |
| TC-07 | S2 | Client user | New request: pick a machine | Only machines of the user's site; a unit shows its machine | `MachineOnRequestTest` | Pass |
| TC-08 | S2 | Supervisor | Request details: Change machine; check the system log | Changed until the request is closed; the change is logged | `MachineOnRequestTest` | Pass |
| TC-09 | S2 | Supervisor, client | Site Overview: switch on "Require machine scan"; a client raises a Maintenance request picking from the list; a supervisor picks with a note | Client refused without a scan; supervisor accepted with the note; details show "Picked from the list · note" | `MachineScanRuleTest` | Pass |
| TC-10 | S3 | Technician, supervisor | Corrective: request a part; approve; issue with a PO; mark used (less than requested) | Statuses in order; each step logged with who and when; quantity used shown | `WorkOrderPartsTest` | Pass |
| TC-11 | S3 | Supervisor, technician | Reject without a note; reject with a note; the requester cancels another request; try to approve a used part | No note refused; cancel only by the requester before approval; nothing goes back | `WorkOrderPartsTest` | Pass |
| TC-12 | S3 | Technician | PPM: record a part fitted without a request | Saved straight as Used; shows on the asset's maintenance log | `WorkOrderPartsTest` | Pass |
| TC-13 | S3 | Supervisor | Open PPMs: filter "with spare parts"; export | Filter finds the PPM; the export's Spare Parts sheet ends with a Status column | `OpenPpmSparePartFilterTest`, `WorkOrderPartsTest` | Pass (filter; the export test fails on this machine as in the baseline) |
| TC-14 | S3 | Any | Close a work order; try to add or move a part | Refused: a closed order's parts don't change | `WorkOrderPartsTest` | Pass |
| TC-15 | S4 | Supervisor | Plan form: trigger "Running hours or calendar", 500 h, every 1 × Monthly; machine on it | Saved; no next due on the plan; the machine's page shows the plan | `RunningHoursPpmTest` | Pass |
| TC-16 | S4 | Technician | Record readings until the counter reaches the due hours | The PPM is created at that reading ("due at … h"); one open PPM per plan and machine | `RunningHoursPpmTest` | Pass |
| TC-17 | S4 | Technician | Finish the PPM, giving the counter | The next count starts from that reading and date for that machine only | `RunningHoursPpmTest` | Pass (also on the plant's data, see rehearsal) |
| TC-18 | S4 | Technician, supervisor | A reading lower than the last; then "counter replaced" by a supervisor, with a reason | Lower refused; replaced accepted and the hours still to run are kept; a technician can't record a replacement | `RunningHoursPpmTest` | Pass |
| TC-19 | S4 | — | Daily run `ppm:generate-running-hours` after a calendar limit passes | The PPM is created by date; classic plans untouched by it, and the classic generator never picks machine plans | `RunningHoursPpmTest` | Pass |
| TC-20 | S5 | Technician | Machine page: Running hours card; record a reading | Counter, last read, average a day; plans with progress, due soon, estimated date; readings list | — (browser) | Card checked; recording from the card not yet tried in the browser (same endpoint as the round, which passed) |
| TC-21 | S5 | Supervisor | Line dashboard: totals; machines in line order; Readings round with one wrong reading | Totals and order right; the wrong row refused with its reason, the others saved | `LineStatusTest` | Pass |
| TC-22 | S5 | Supervisor | PPM plan form: switch triggers; clear the hours field; save; reopen | The field stays and asks for a number; saved values load back | — (browser) | Load and save checked; clearing the field not yet tried |
| TC-23 | S6 | Super admin | Asset template: download; fill machines, units, components in any order, one wrong row; upload | Every good row created with its parent; the wrong row reported with its row number | `IndustrialTemplatesTest` | Pass |
| TC-24 | S6 | Super admin | Upload an old asset template without the new columns | Loads as before (facility) | `IndustrialTemplatesTest` | Pass |
| TC-25 | S6 | Super admin | PPM plan template with hours, calendar every N, last done date and hours | Plan per machine; the machine's due points from the last done values | `IndustrialTemplatesTest` | Pass |
| TC-26 | S6 | Super admin | Load a whole plant: assets → checklists → tasks → PPM plans | Zero errors; the line dashboard shows each machine's next PPM; the daily run creates nothing on day one | — (local load) | Pass (all four files, zero errors) |
| TC-27 | All | Supervisor | Switch the interface to Arabic on the PPM page, the machine page and the line dashboard | Arabic labels; plan and task names in Arabic | — (browser) | Pass (PPM page) |

## Rehearsal on the local copy (2026-12-13)

On the plant's data, loaded through the templates: a readings round on the line dashboard (one reading on the filler) created its 500 h PPM and its 8 h check at once; the PPM showed its 20 tasks in English and Arabic; through the API, as the real roles: assigned to a technician, all tasks completed, a part requested, approved, issued with a PO and marked used, the counter given at finish, a photo uploaded, finished; the filler's next count started from the finishing reading (next due: that reading + 500 h, or one month). Every step passed.

Not rehearsed yet: the mobile app (the S2 and S4 mobile parts, on Moez's side since 2026-12-22, are not built yet); the corrective flow with a scanned machine on the plant's data (covered by TC-07 to TC-09 on test data).

TC-20's recording from the card and TC-22's cleared field were clicked in the browser on 2026-12-23 and passed (`WORKLOG.md`, "Web smoke test and the last small fixes"). The whole demo script was rehearsed on the web on 2026-12-24 on a throwaway copy of the plant database (`WORKLOG.md` log, 24 Dec). Checked 24 Dec 2026 on `v7-industrial` eafbe93.

## Before the January visit

1. The VM (or the demo server Moez chooses): deploy this branch, run migrations, load the plant through the four filled templates (S6), and run TC-01 to TC-27 there.
2. The demo state and the demo script: kept with the owner's plant documents.
3. Merge any `main` changes in first (BRANCHING), and run the backend tests again.
