# S2: Machines on work orders: design for review

Status: **approved by Moez on 2026-12-13** (Q1–Q4 as recommended; mobile after the web). He also asked that the parts waiting for Phase 1 be built now in a simple form and marked temporary (`V7-TEMP`, table in `WORKLOG.md`). **Parts 1–3 done on the backend and the web** (status and dates; options, QR lookup, request form, staff correction; per-site "Require machine scan"). The mobile part is built too (new request 2026-12-22, Change machine 2026-12-24), not tested on a device yet. Fix plan 2.C (CLS-09, G11); decisions M1 and M2 in `docs/v2/DECISIONS.md` are settled and not re-opened here.

## Goal and how we check it

1. A request can carry its machine: picked from a list or scanned, by every role that can create a request (the client user included), and only machines **at the user's site** can be found (M1).
2. A machine's status and maintenance dates follow its work orders instead of being typed in (CLS-09).

Done when, with tests:

- `GET /assets/options` and `GET /assets/lookup` return only active assets at the actor's site; an id from another site or company gives 404; a client user (no `assets.view_*`) can use both.
- A work order moving to *In progress* puts its machine *Under Maintenance*; closing the last one puts it back; *Offline* and *Critical* set by a person are never overwritten.
- Last and next maintenance dates are worked out from the machine's PPM work orders, the same way on the web, the mobile QR screen and the reports.
- The web request form offers the machine to every role that can create a request, in every request type.
- No existing test gets worse (`test-baseline.md`).

## What the code does today (read 2026-12-13)

- `work_orders.asset_id` exists; create and update check only `exists:assets,id`.
- The web request form (`requests/components/CreateWorkOrder/DetailInputs.tsx`) shows the machine only when the type is *Maintenance*, and fills it from `GET /assets`, which needs `assets.view_list`. **Client users don't have it** (R10), so their list is empty.
- `assets.status`, `last_maintenance_date`, `next_maintenance_date` are typed in the form or the import and never change with work orders. Only the mobile QR scan (`AssetController::scanQr`) works the dates out from work orders, and falls back to the typed ones.

## What waits for Phase 1 (`docs/v2/BRANCHING.md`)

| Item | Waits for | Why |
|---|---|---|
| Checking the machine against the request's site on create and update (WO-09) | **P1-10** | Phase 1 resolves the site before validation for every endpoint; doing it here too would be done twice |
| "Require machine scan" per site, Hard-service departments only (M2), and the signed scan token | **P1-31** | Hard/Soft comes from the merged Department |
| Showing the machine field by department instead of by type | **P1-31** | The type disappears into Department |
| Moving the status rule into the work-order state machine | **P1-25** | Built now as one small class, called from one place, so it moves in one step |

## Proposed changes (all additive)

**Backend**

| Change | Files |
|---|---|
| `GET /assets/options?search=&limit=` → id, name, serial, level, machine (for units and components), only active assets at the actor's current site (super admin: `site_id` required). Allowed for `corrective_requests.create` **or** `corrective_requests.edit` (no `assets.view_*` needed, R10 unchanged) | New `AssetOptionsController`, one route each |
| `GET /assets/lookup?id=` → the same fields for one asset, 404 if it is not an active asset at the actor's site | Same controller |
| `App\Services\Industrial\AssetMaintenanceState`: `refresh(Asset)` works out status and dates from the asset's work orders and saves them | New class |
| A `WorkOrder` observer calls `refresh` for the old and the new `asset_id` whenever a work order is created, changes status, completes, closes or changes machine | New observer, registered in `AppServiceProvider` (one line) |
| A one-time command `assets:refresh-maintenance-state` for existing data | New command |
| `scanQr` reads the stored values (now always current) instead of working them out itself | `AssetController` (small) |

No migration: the columns already exist.

**Web**

| Change | Files |
|---|---|
| The request form's machine list uses `/assets/options` (search as you type), so client users get it too | `DetailInputs.tsx` |
| The machine field shows for every request type for now (P1-31 will decide it by department) | `DetailInputs.tsx` |
| Asset form: *Under Maintenance* can no longer be picked by hand; last and next maintenance dates are shown read-only once the asset has work orders (see Q3) | `StepOne.tsx`, `StepTwo.tsx` |

**Mobile:** see Q4.

## Questions for Moez

| # | Question | Recommendation |
|---|---|---|
| **Q1** | **When is a machine "Under Maintenance"?** | When at least one of its work orders (corrective or PPM) is *In progress* or *On hold*. When none is left, it goes back to *Operational*. A PPM that is only scheduled or assigned doesn't count, or every machine would be "Under Maintenance" before its PPM is even started. *Offline* and *Critical* stay manual: if a person set one, the system leaves it alone |
| **Q2** | **What are "last" and "next" maintenance?** | **Last** = the date the latest **PPM** on the machine was completed (correctives stay in its history but aren't "maintenance done on schedule"). **Next** = the due date of its earliest **open PPM**, including an overdue one, so the date shows red instead of hiding. Same rule on the web, the mobile QR screen and the reports |
| **Q3** | **Typed dates from the templates** (the HQ data was loaded with them) | Keep them as the starting value: a machine with no PPM work order yet keeps its typed dates; once it has one, the system's date wins and the field becomes read-only on that asset |
| **Q4** | **Mobile** (client form: machine with search and *Scan QR*; supervisor: correct the machine on a request). Needs the Flutter SDK (about 2.5 GB, on D) | Do the backend and the web first and test them; then the mobile part as its own step, here with Flutter installed on D, **or** by Arafa, who builds and publishes the app. Your choice |
