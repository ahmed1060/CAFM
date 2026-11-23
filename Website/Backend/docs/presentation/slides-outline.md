# Tameer Backend – Slides Outline

Use this outline to build slides. Each `##` section = one slide. Bullets and optional speaker notes are below each title.

---

## Slide 1: Tameer Backend – Modules & Workflows

**Title:** Tameer Backend – Modules & Workflows  

**Subtitle:** Backend modules, relations, corrective work orders, PPM & Open PPM  

*Speaker notes (optional):* Overview of the Laravel backend: main modules, how entities relate, corrective work order lifecycle and SLA, and how PPM plans become "Open PPM" work orders.

---

## Slide 2: Main backend modules

**Title:** Main backend modules  

**Bullets:**

- **Users & organization** – User, Department; site membership (multi-site)
- **Companies & sites** – Company → Site; Site manager, zones, SLA config
- **Location hierarchy** – Site → Building → Floor; Zone (site/building)
- **Assets** – Asset, AssetCategory; link to Site, PPM plans, work orders, work permits
- **Work orders** – Single `WorkOrder` model for both PPM and corrective; type by `work_order_type`
- **PPM (preventive)** – PpmPlan, Checklist, MaintenanceTask; linked to Assets and WorkOrder
- **Corrective work orders** – Same WorkOrder with type "corrective"; API: CorrectiveWorkOrderController + CorrectiveWorkOrderService
- **Open PPM** – Work orders with `ppm_plan_id` set (PPM type); API: OpenPpmController (list/show)
- **Incidents** – Incident, IncidentMedia; Site, reporter
- **Work permits** – WorkPermit, WorkPermitTask; many-to-many with Asset
- **Reference data** – Service types, maintenance categories (for dropdowns/SLA)

*Speaker notes (optional):* All work orders share one table; corrective vs PPM is distinguished by `work_order_type`. Open PPM is the "list of PPM work orders" view in the API.

---

## Slide 3: Entity relationship overview

**Title:** Entity relationship overview  

**Bullets:**

- See diagram on this slide (insert exported image from `diagrams/01-entity-relations.mmd`)
- Core: Site → WorkOrder, Asset, PpmPlan, Incident; PpmPlan → Checklist → MaintenanceTask; WorkOrder → Asset, PpmPlan, User; WorkOrder → StatusHistory, Assignment

*Speaker notes (optional):* Diagram shows main models and relations. Site is the central scope; work orders and assets are scoped by site; PPM plans generate work orders and share checklists/tasks.

---

## Slide 4: Corrective work order lifecycle

**Title:** Corrective work order lifecycle  

**Bullets:**

- **Definition:** Corrective work order = `WorkOrder` with `work_order_type = corrective`
- **Status flow:** Submitted → Assigned → Responding → In Progress → (optional: On Hold ↔ resume) → Pending Review → Closed
- Reassigned is another status; On Hold can be set from several states; resume returns to Responding or In Progress
- See diagram on this slide (insert exported image from `diagrams/02-corrective-wo-workflow.mmd`)

*Speaker notes (optional):* Single model for all work orders; corrective flow is driven by status and CorrectiveWorkOrderService. On Hold freezes SLA; resuming extends target dates.

---

## Slide 5: SLA (response & resolution)

**Title:** SLA (response & resolution)  

**Bullets:**

- **SLA =** response deadline (`target_response_at`) + resolution deadline (`target_resolution_at`)
- **Rules:** Site Service SLA table – per site + service type + priority; four time windows: response/resolution "during" vs "after" working hours
- **At creation:** Set `target_response_at` and `target_resolution_at` = creation time + configured minutes (choice of during/after based on site working hours)
- **On Hold:** SLA clock frozen; on **resume:** extend both targets by time spent on hold (`sla_frozen_minutes`, `on_hold_started_at`)
- **Usage:** Reporting (responded_at vs target_response_at; completed_at/closed_at vs target_resolution_at); "overdue" when now > target_resolution_at and WO still open

*Speaker notes (optional):* SLA is set once at creation and optionally extended when resuming from hold. No automatic escalation in the current description; dashboards and filters use these fields.

---

## Slide 6: Corrective WO – main fields and related data

**Title:** Corrective WO: main fields and related data  

**Bullets:**

- **Identity:** wo_number, work_order_type
- **Location:** site_id, building_id, floor_id, sub_location
- **What/urgency:** service_type, maintenance_category, priority, description
- **SLA:** target_response_at, target_resolution_at; responded_at, started_at, completed_at, closed_at; on_hold_*, sla_frozen_minutes
- **People:** created_by, reported_by, assigned_to; assignment record (WorkOrderAssignment)
- **Related:** WorkOrderMedia, WorkOrderStatusHistory, WorkOrderSparePartsRequest; optional asset_id, external_request_id

*Speaker notes (optional):* Same work_orders table for corrective and PPM; corrective typically has ppm_plan_id null. Related data in separate tables for history and media.

---

## Slide 7: PPM (preventive) model

**Title:** PPM (preventive) model  

**Bullets:**

- **PpmPlan:** plan_number, name, frequency, status, next_due, last_completed, site_id
- **Relations:** belongs to Site; belongsToMany Asset (asset_ppm_plan); hasMany Checklist; hasMany WorkOrder
- **Checklist** → belongs to PpmPlan, AssetCategory; hasMany MaintenanceTask
- **MaintenanceTask** → belongs to Checklist; belongsToMany WorkOrder (pivot: completed, completed_at, completed_by, notes)

*Speaker notes (optional):* Plan is site-scoped; many assets can be linked to one plan. Checklists and tasks define what gets done when a PPM work order is executed.

---

## Slide 8: How PPM becomes "Open PPM" (work order generation)

**Title:** How PPM becomes "Open PPM" (work order generation)  

**Bullets:**

- **Open PPM** = work order with `work_order_type = PPM` and `ppm_plan_id` not null
- **Generation:** Scheduled command `ppm:generate-work-orders` – finds PpmPlans that are ACTIVE with `next_due <= today`, creates one WorkOrder per plan–asset pair (idempotent); new WOs start in SUBMITTED
- **Flow:** PpmPlan (next_due) → command runs → WorkOrder(s) created (PPM, ppm_plan_id set) → appear as "Open PPMs" in the API
- See diagram on this slide (insert exported image from `diagrams/03-ppm-open-ppm-flow.mmd`)

*Speaker notes (optional):* Open PPM is a view over work orders, not a separate table. The scheduler creates WOs when plans are due; the Open PPM API lists and shows those WOs with plan/checklist/task details.

---

## Slide 9: Open PPM API and presentation

**Title:** Open PPM API and presentation  

**Bullets:**

- **Controller:** OpenPpmController
- **List:** "Open PPMs" = work orders that are PPM type and (in practice) not completed; filters: status, site_id, frequency (via ppm_plan), search_key (wo_number, description, plan_number)
- **Show one:** By work order id; returns work order with ppmPlan, checklists, maintenanceTasks, asset, site, assignedTo – full checklist/task structure for the UI
- **Stats:** Dashboard counts (e.g. pending, in progress, completed) for open PPM work orders

*Speaker notes (optional):* Two endpoints: index for list with filters, show for single open PPM with full nested structure. Stats support dashboard cards.
