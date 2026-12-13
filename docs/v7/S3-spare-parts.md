# S3: One spare-parts model: design for review

Status: **done 2026-12-13.** Moez approved Q1–Q4 as recommended (2026-12-13); built as designed (see `WORKLOG.md`). Fix plan 2.D (CLS-10). Phase 1 does not touch spare parts (`docs/v2/PHASE-1.md`, "Not in Phase 1"), so there is no overlap with `v2-phase1`.

## Goal and how we check it

One record per part on a work order, for correctives and PPMs alike, that follows the part from the request to the fitting: **requested → approved → issued → used** (or rejected / cancelled). This is the base the warehouse module (Phase 3) builds on: catalogue item, stock, reservation and issue will link to these rows.

Done when, with tests:

- A part can be requested on a corrective **and** on a PPM, approved or rejected, issued and recorded as used; a part fitted from stock on hand can be recorded straight as used, as today.
- Only the allowed role moves each step, and a step can't be skipped or reversed (a used part can't go back to requested).
- Every existing row of the two old tables is copied once into the new table; nothing is deleted.
- The current web screens and the PPM "with / without spare parts" filter, the PPM export's spare-parts sheet and the asset's maintenance log show the same thing as before, read from the new table.
- No existing test gets worse.

## What the code has today (read 2026-12-13)

| Table | Used by | Gate | Holds |
|---|---|---|---|
| `work_order_spare_parts_requests` | Correctives: `POST/GET corrective-work-orders/{id}/spare-parts-requests` | `corrective_requests.upload_attachment` | Requested parts: name, quantity, reason, estimated delivery, who, when |
| `work_order_spare_parts` | PPMs: `work-orders/{id}/spare-parts` (CRUD) | `work_orders.edit` | Used parts: name, quantity, PO number, asset |

A request never becomes a used part; correctives can only request, PPMs can only record use; both store a free-text name. Readers of the old tables: `OpenPpmController` (filter), `OpenPpmDataExport` / `OpenPpmExportQuery` (sheet), `AssetController` and `AssetMaintenanceLogWorkOrderResource` (maintenance log), `CorrectiveWorkOrderService` / `CorrectiveWorkOrderResource`, `MobileReportsController` (a fixed 0 cost). **The mobile app calls none of these endpoints.**

## Proposed model (additive)

New table `work_order_parts`:

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | |
| `work_order_id` | FK `work_orders`, cascade | Corrective or PPM |
| `asset_id` | FK `assets`, nullable, set null | Defaults to the work order's machine; may be one of its units or components (needed later for "real life against rated life") |
| `part_number` | varchar(100), nullable | The maker's number when known (V7's Krones parts have one) |
| `description` | varchar(255) | What the part is |
| `quantity` | decimal(10,2) | Requested (or used, for a direct use) |
| `unit` | varchar(20), default `pcs` | pcs, m, l, kg… |
| `quantity_used` | decimal(10,2), nullable | Filled at "used"; may be less than issued |
| `status` | tinyint | 1 requested, 2 approved, 3 issued, 4 used, 5 rejected, 6 cancelled (`WorkOrderPartStatusEnum`) |
| `reason` | text, nullable | Why it's needed (today's request reason) |
| `po_number` | varchar(255), nullable | As today |
| `estimated_delivery` | varchar(255), nullable | As today |
| `decision_note` | varchar(255), nullable | Rejection reason |
| `requested_by` / `approved_by` / `issued_by` / `used_by` | FK `users`, nullable, set null | Who did each step |
| `requested_at` / `approved_at` / `issued_at` / `used_at` | timestamp, nullable | When |
| `legacy_source`, `legacy_id` | nullable | Which old row it was copied from (one-time copy, so a re-run never copies twice) |
| timestamps, soft deletes | | |

Every status change is written to the system log.

**Endpoints:** `GET/POST /work-orders/{id}/parts`, `POST /work-order-parts/{id}/approve | reject | issue | use | cancel`. The old endpoints keep their paths and responses, and read and write the new table underneath, so today's screens keep working until the new screen replaces them.

**Web:** one "Spare parts" panel on the corrective details and the PPM details: the list with each part's status, and the buttons each role may press.

## Questions for Moez (answered: all as recommended)

| # | Question | Recommendation |
|---|---|---|
| **Q1** | **Who moves each step?** | **Request:** whoever works on the order (the assigned technician) and staff. **Approve / reject:** supervisor, site manager, admin (super admin too). **Issue:** the same roles **for now**: there is no store-keeper role yet, and "who the warehouse keeper is" is an open decision in `DECISIONS.md` (Deferred); marked V7-TEMP until the warehouse module. **Used:** the technician who fitted it, or staff. **Cancel:** the requester, before approval. Approving and issuing get a new permission `work_order_parts.approve`, added by migration to those roles, so it can be changed on the Roles screen |
| **Q2** | **Existing data and old endpoints** | Copy every row of both old tables once (requests as *requested*, used parts as *used*); **keep the old tables, don't delete them** (dropped only at the V2 release); the old endpoints keep their paths and answers but work on the new table, so nothing visible changes on day one |
| **Q3** | **Part identity** | Part number (optional) + description + quantity + unit. **No catalogue and no stock yet**: they belong to the warehouse module (Phase 3), which will link catalogue items to these rows |
| **Q4** | **A part fitted without a request** (from the technician's own stock, as PPMs do today) | Allowed: recorded straight as *used*, by the technician or staff |

## As built (2026-12-13)

- A rejection is stored in `approved_by` / `approved_at` with its `decision_note`; an approval may carry a note too.
- "Use" takes `quantity_used` (default: the whole quantity), more than 0 and not more than the quantity issued.
- The parts on an order that "count" (PPM filter "with spare parts", the export's Spare Parts sheet, the asset's maintenance log) are every part except rejected and cancelled ones; the export sheet ends with a Status column.
- A closed work order's parts can't change (422).
- Not built yet: choosing a unit or component in the web form (the API takes `asset_id`; the web uses the machine); a parts screen in the mobile app.
