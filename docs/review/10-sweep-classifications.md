# Sweep — Duplicated classifications, reference data and client enum copies

Scope: the same business concept stored in two or more unlinked places (Class A); hand-copied enums and maps in the clients that are dead, have drifted or are wrong (Class I); endpoints a role needs but isn't permitted to call (Class D). The reference case (service type vs department on correctives, and `client_user` lacking `departments.view_list`) is not repeated here. Neither is anything already in `wo-type-department.md` (WO-01…WO-10). Paths are relative to the repo root. "Seeded matrix" means `PermissionEnum::for*Role()` as synced by `Website/Backend/database/seeders/RolePermissionSeeder.php:45-50`.

## Summary

| Severity | Count | Findings |
|---|---|---|
| Critical | 1 | CLS-01 |
| High | 1 | CLS-02 |
| Medium | 7 | CLS-03 … CLS-09 |
| Low | 4 | CLS-10 … CLS-13 |

What stands out:
- **The work-order lifecycle is split across two permission families** (`corrective_requests.*` and `work_orders.*`), and the role matrix grants them inconsistently. Under the seeded matrix, technicians can see their PPMs but can't tick a checklist item or complete, hold or resume one, on web or mobile. Supervisors and site managers can assign correctives but not PPMs, so the mobile supervisor assign flow returns 403 even for PPMs (CLS-01).
- **PPM work orders get classifications made up by the generator**: service type is always "Maintenance", category, department and priority are fixed, and building/floor are simply the site's first ones. The plan's only real classification (Soft/Hard `service_class`) is linked to none of these. Dashboards, analytics, the technician picker and exports therefore disagree about what a PPM is (CLS-02, CLS-03, CLS-08).
- **The same pattern repeats in incidents** (type vs classification), **PPM plans** (plan frequency vs checklist frequency, plan assets vs checklist categories), **work permits** (safety category vs asset category vs per-task work type), **assets** (stored status and maintenance dates vs work-order state) and **spare parts** (requested vs used).
- **Department scope is enforced in one controller only.** Dashboards, analytics, the supervisor mobile API and open PPMs ignore it, so counts and lists contradict each other (CLS-04).
- **Client copies:** reference-data endpoints exist (`/service-types`, `/company-industries`), but both clients hard-code the lists. The web has three copies of the service-type list. Several maps are dead. Labels show raw i18n keys or English in the Arabic UI. Mobile renders an unknown service type as "null" (CLS-11 … CLS-13).

## Classification map

| Concept | Where it lives | What uses it | Linked to |
|---|---|---|---|
| Service type | `ServiceTypeEnum` (6 values, hard-coded); `work_orders.service_type`; `site_service_slas.service_type`. Copies: web `requests.constants.ts:29-36,66-73`, `sites.constants.ts:40-47`; mobile `enums.dart:510-553` plus `request_bloc.dart:126-163`. `GET /service-types` exists but neither client uses it | SLA targets (site + type + priority); analytics "service type performance"; exports. PPM WOs are always `MAINTENANCE` (`GeneratePpmWorkOrders.php:218`) | Nothing: not department, not service class, not asset category |
| Maintenance category | `MaintenanceCategoryEnum` (7); `work_orders.maintenance_category`. Copies: web `requests.constants.ts:38-46`, dead `user.constants.ts:17-25`; mobile `enums.dart:555-602` | Required when type = Maintenance; export column. Not shown on web detail, no routing, no SLA, no skill | Nothing (overlaps asset categories "Mechanical", "Plumbing", "Fire Safety") |
| Department | `departments` table (global, admin-managed); `users.department_id` plus `department_user`; `work_orders.department_id` | Corrective list/detail/assign scope, technician picker, analytics filter | Nothing. Ignored by dashboards, supervisor mobile and open PPMs (CLS-04) |
| Service class (Soft/Hard) | `ServiceClassEnum`; `ppm_plans.service_class` **and** `assets.service_class` (both nullable) | Home dashboard Soft/Hard PPM cards; open-PPM filter and export | Not to service type; plan and asset not linked to each other (CLS-03) |
| Asset category tree | `asset_categories` (global, 3 levels). Mobile hard-codes `parent_id=1` (`remote_gateway.dart:224`) | Asset classification; which checklist applies to which asset (PPM tasks); work-permit asset linking | Not to maintenance category, department or service type |
| Work-order type | `WorkOrderTypeEnum` (PPM/Corrective) | Two separate permission families and controllers | Permissions inconsistent across roles (CLS-01) |
| Priority | `WorkOrderPriorityEnum` (1–4); dead `site_sla_configs.priority_level` ("P1".."P3") and dead web `sites.constants.ts:49-53` | SLA lookup | PPM always MEDIUM |
| Frequency | `FrequencyEnum` on `ppm_plans.frequency` **and** `ppm_checklists.frequency` | Generator uses the plan's value only; three copies of the interval `match` | Checklist value ignored (CLS-06) |
| Incident type / classification | `incidents.type` (free text; `IncidentTypeEnum` enforced only on import) **and** `incidents.classification` (`IncidentClassificationEnum`) | Filters, stats | Not linked to each other or to any asset or work order (CLS-05) |
| Work-permit classification | `work_permits.category` (`SafetyCategoryEnum`); `work_permits.asset_category_id`; `work_permit_tasks.work_type` (`WorkPermitWorkTypeEnum`, Hot Work…) | Asset links derived from the asset category; `work_type` only via Excel import | Three unlinked axes (CLS-07) |
| Location | `work_orders.building_id/floor_id/unit_id`; `zones` (site and building; unused by WOs and assets); `assets.location_details` (free text); `incidents.specific_location` (free text) | WO search, export, open-PPM location filter (on asset free text) | PPM WO location made up (CLS-08) |
| Asset condition | `assets.status`, `last_maintenance_date`, `next_maintenance_date` (manual) | Asset list, filters, dashboards | Not synced with WOs; only QR scan derives from WOs (CLS-09) |
| Spare parts | `work_order_spare_parts_requests` (corrective) **and** `work_order_spare_parts` (used; PPM UI) | "With/without spare parts" open-PPM filter uses only the second | Not linked (CLS-10) |
| Technician skill | none (department name shown as "specialty"; mobile profile hard-codes "HVAC Specialist", `technician_profile_page.dart:388`) | — | Maintenance category never matched to a technician |
| Open-PPM status | `OpenPpmStatusEnum` (dead; 3=In progress, 4=Completed) vs `WorkOrderStatusEnum` (3=Responding, 4=In progress) used for the same rows | — | Conflicting ids (CLS-13) |
| Site type, company type/industry, contract type, working hours | Backend enums; web and mobile copies | Descriptive only | Drift already in API-13; label bugs in CLS-11 |

## Findings

### CLS-01 One work-order lifecycle, two permission families: technicians can't execute PPMs; supervisors and site managers can't assign them
- **Class:** A (one concept, two permission sets) + D
- **Severity:** Critical (core technician workflow blocked under the seeded matrix)
- **Location:** `Website/Backend/app/Enums/PermissionEnum.php:523-556` (technician: `WORK_ORDERS_VIEW` only, `:544`); `:563-615` (supervisor: `CORRECTIVE_ASSIGN` `:587`, no `WORK_ORDERS_ASSIGN`); `:417-479` (site manager: same gap). Backend: `Website/Backend/app/Http/Controllers/Dashboard/OpenPpms/OpenPpmController.php:45-46`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:37-38`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderSparePartController.php:23`. Corrective counterparts: `CorrectiveWorkOrderController.php:49-51`. Mobile: `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:149-152,166-176,184-187,214`, `lib/features/Roles/technician/orders/bloc/orders_bloc.dart:165-170,219-225,239-246,268-275`. Web: `Website/Frontend/src/dashboard/ppms/routes/ppms_route.tsx:135-142` (route needs `work_orders.view`), `ppms/hooks/ppmsQueries.ts:48-53` (calls an endpoint that needs `work_orders.edit`)
- **Problem:** Corrective actions are gated by `corrective_requests.change_status` / `.assign`; the same actions on PPMs are gated by `work_orders.edit` / `.assign`. The role matrix gives technicians the corrective set but not `work_orders.edit`. Supervisors and site managers get `corrective_requests.assign` but not `work_orders.assign`. The permission middleware runs before the action, so these calls return 403:
  - Technician, mobile and web: `PUT work-orders/{id}/tasks/{task}`, `GET work-orders/{id}/tasks`, `POST open-ppms/{id}/complete|set-on-hold|set-on-progress`, `POST work-orders/{id}/spare-parts`.
  - Supervisor, mobile: `POST work-orders/{id}/assign`, which returns 403 **before** the PPM-only type check that API-01 describes. PPM assignment fails for supervisors too.
  - Site manager and supervisor, web: the PPM assign pages are hidden (`work_orders.assign`), so only admins can dispatch PPMs.
- **Scenario:** A technician opens "My orders" on mobile, sees today's chiller PPM (listing needs only `work_orders.view`), ticks the first checklist item and gets an error. They can't put the job on hold or complete it. On the web, "Complete tasks" opens and the task list fails to load. A supervisor who can dispatch every corrective can't dispatch a single PPM.
- **Evidence:**
  ```php
  // OpenPpmController.php:45-46
  $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EDIT)->only(['complete', 'setOnHold', 'setOnProgress']);
  $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_ASSIGN)->only(['technicians', 'techniciansForWorkOrder']);
  // PermissionEnum::forTechnicianRole(): ... self::WORK_ORDERS_VIEW, (no WORK_ORDERS_EDIT)
  ```
  ```dart
  @PUT("${AppConstants.prefix}/work-orders/{orderId}/tasks/{id}")  // markCheckList (technician)
  @POST("${AppConstants.prefix}/open-ppms/{id}/complete")          // completePpmOrder (technician)
  ```
- **Fix:** Gate by action, not by work-order type. Introduce `work_orders.execute` (start, hold, resume, complete, tick tasks, log parts) and `work_orders.assign` used by **both** corrective and PPM controllers. For execution, add a policy that allows the assigned technician. Grant `assign` to site manager and supervisor. Add one feature test per role per mobile endpoint, asserting not 403.
- **Effort:** M

### CLS-02 PPM work orders carry made-up classifications; the plan's own classification is linked to none of them
- **Class:** A
- **Severity:** High
- **Location:** `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:211-231` (service type `:218`, category `:219`, priority `:220`, no `department_id`); `Website/Backend/app/Models/PpmPlan.php:36-49` (no service type, category or department); `Website/Backend/app/Http/Controllers/Dashboard/Reports/AnalyticsController.php:198-209,494-570`; `Website/Backend/app/Services/DashboardCardService.php:70-76,205-219`; `Website/Backend/app/Support/CorrectiveAssignableTechnicians.php:51-56,133-140`; `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/AssignPpmWorkOrderRequest.php:22-27`; `Website/Backend/app/Http/Requests/Dashboard/OpenPpms/BulkOpenPpmRequest.php` (`assigned_to` only `exists:users,id`); `Website/Backend/app/Services/WorkOrderService.php:110-160,722-780`
- **Problem:** A PPM plan is classified only by `service_class` (Soft/Hard, optional). Every generated work order is stamped `service_type = MAINTENANCE`, `maintenance_category = null`, `priority = MEDIUM` and `department_id = null`. Each consumer then reads a different field:
  - The home dashboard splits PPMs by plan Soft/Hard.
  - Analytics groups them under the "Maintenance" service type.
  - The analytics department filter (`whereIn('department_id', …)`) drops every PPM.
  - The technician picker has no work-order department, so it falls back to the **assigner's** departments.
  - The PPM assign APIs (single and bulk) accept any user id. There is no technician, site or department check, unlike `AssignCorrectiveWorkOrderRequest`.
- **Scenario:** A site runs a monthly "Lobby deep-clean" plan marked Soft. The home dashboard counts it as Soft-service PPM. Analytics reports it as a Maintenance job and inflates Maintenance volume and SLA numbers. With the analytics filter set to "Cleaning", the job disappears. A Maintenance-department admin opens the assign screen and only sees HVAC technicians. A crafted call to `POST open-ppms/bulk` can assign it to a client user.
- **Evidence:**
  ```php
  'service_type' => ServiceTypeEnum::MAINTENANCE,   // GeneratePpmWorkOrders.php:218
  'maintenance_category' => null,
  'priority' => WorkOrderPriorityEnum::MEDIUM,
  // AssignPpmWorkOrderRequest: 'assigned_to' => ['required','integer','exists:users,id']
  ```
- **Fix:** Give PPM plans the same classification as correctives: service type (or a service-type table row), optional category, and department. Copy them onto generated work orders. Derive Soft/Hard from the service type instead of storing it separately (CLS-03). Validate PPM assignees with the same rule object as corrective assignment (technician, site, department).
- **Effort:** M

### CLS-03 Soft/Hard service class is stored on both plan and asset, is optional, and isn't derived from service type
- **Class:** A
- **Severity:** Medium
- **Location:** `Website/Backend/database/migrations/2026_05_10_000100_add_service_class_to_ppm_plans_and_assets.php`; `Website/Backend/app/Http/Requests/Dashboard/PpmPlans/StorePpmPlanRequest.php:44`; `Website/Backend/app/Http/Requests/Dashboard/Assets/StoreAssetRequest.php:33`; `Website/Frontend/src/dashboard/ppms/components/createPlan/PPMPlanForm.tsx:291-294` (offers "none"); `Website/Backend/app/Services/DashboardCardService.php:70-76,205-219`
- **Problem:** Soft/Hard is a third classification next to service type and department, and it is stored twice. `assets.service_class` is set only by import, is never shown in the web asset form, and isn't compared with the plan's value. A plan with no class (the form default) matches neither dashboard card.
- **Scenario:** An admin creates a PPM plan and leaves "Service class" empty. Its open work orders appear under neither "Soft services PPM" nor "Hard services PPM" on the home dashboard, so the two cards add up to less than the open-PPM total. A chiller asset tagged Hard can sit in a Soft plan without warning.
- **Evidence:** `->whereHas('ppmPlan', fn (Builder $q) => $q->where('service_class', $serviceClass));` (`DashboardCardService.php:218`); PPM form option `{ label: t("form.service_classes.none"), value: "" }`.
- **Fix:** Make Soft/Hard an attribute of the service type (Cleaning, Pest Control, Landscape, Security = Soft; Maintenance = Hard) and derive it. Drop `assets.service_class`, or validate it against the plan. At minimum, add an "Unclassified" card or make the field required.
- **Effort:** S (required field) / M (derive)

### CLS-04 Department scope is enforced only in `CorrectiveWorkOrderController`; dashboards, analytics, supervisor mobile and open PPMs ignore it
- **Class:** A (access decided by department in one place and by site everywhere else)
- **Severity:** Medium
- **Location:** `CorrectiveWorkOrderDepartmentScope` is referenced only in `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:110,178,213,246`. Not used in: `Website/Backend/app/Http/Controllers/Dashboard/Supervisor/SupervisorHomeController.php:30-72` (home), `:195-245` (tasks), `:296-345` (task details); `Website/Backend/app/Http/Controllers/Dashboard/Home/DashboardCardDetailsController.php` with `DashboardCardService.php:224-238` (open corrective card); `Website/Backend/app/Http/Controllers/Dashboard/Reports/AnalyticsController.php:170-209,280-295` (any department can be chosen); `Website/Backend/app/Http/Controllers/Dashboard/OpenPpms/OpenPpmController.php:60` (index)
- **Problem:** An admin or supervisor in the "Cleaning" department sees only Cleaning correctives in the corrective list and gets 403 on other correctives. Everywhere else the same user sees and counts every department's correctives: dashboard cards and their detail lists, supervisor mobile home and task lists, and analytics with a free department picker that lists all departments.
- **Scenario:** A Cleaning supervisor's mobile home shows five "unassigned tasks", three of them HVAC correctives. They open one; the technician list is empty because it's intersected with their department, so they can't assign it. On the web the same request isn't in their list, and the direct link returns 403. The admin dashboard shows "12 open correctives"; the corrective list, filtered by the same admin's departments, shows 7.
- **Evidence:**
  ```php
  // SupervisorHomeController::tasks — site only
  $query = WorkOrder::query()->where('site_id', $siteId)->with(['site','assignedTo'])...
  // AnalyticsController::availableDepartmentsPayload — all active departments, no user scope
  ```
- **Fix:** Use one visibility service, for example `WorkOrderVisibility::scope($query, $user)` covering site plus department, in every query that lists or counts work orders. That includes dashboards, analytics (restrict the department picker to the user's departments), supervisor endpoints, open PPMs once PPMs carry departments (CLS-02), and notifications (WO-08).
- **Effort:** M

### CLS-05 Incident "type" and "classification" are two unlinked vocabularies; each client interprets them differently
- **Class:** A (+ I)
- **Severity:** Medium
- **Location:** `Website/Backend/app/Enums/IncidentTypeEnum.php` (11 strings, enforced only in `Website/Backend/app/Imports/IncidentTemplateImport.php:341`); `Website/Backend/app/Enums/IncidentClassificationEnum.php` (7 ints); `Website/Backend/app/Http/Requests/Dashboard/Incidents/StoreIncidentRequest.php:32-33` (type is free text); `UpdateIncidentRequest.php:40-41`; web `Website/Frontend/src/dashboard/safety/components/reportIncident/IncidentForm.tsx:93-105` (type list), `:137-145` (classification list); backend keyword mapping `Website/Backend/app/Http/Controllers/Dashboard/Incidents/IncidentController.php:144-191`; mobile `Mobile App/tameer_client/lib/features/Roles/technician/incidents/create_incident_page.dart:27-40`; schema `Website/Backend/database/migrations/2026_02_11_135811_create_incidents_table.php` (no asset or work-order FK)
- **Problem:**
  - The web asks for both a type (Slip, Leak, Fire, Theft, Near Miss…) and a classification (Personnel, Equipment/Asset, Environment, Security, Near Miss…) and accepts any combination. "Near Miss" exists in both lists. "Theft" vs "Security" and "Environmental" vs "Environment" overlap.
  - The mobile mobile endpoint derives classification from type by keyword. The keywords (`property`, `equipment`) match no `IncidentTypeEnum` value, so Theft, Fire and Leak all become Personnel.
  - Mobile labels its classification list "incident type" (the transport bug is API-04).
  - "Equipment/Asset" incidents can't reference an asset.
  - The web API stores any free-text type, while import enforces the enum.
- **Scenario:** A guard reports a theft on the web, choosing type "Theft" and classification "Environment" by mistake; it's accepted. The same theft reported from mobile becomes "Personnel". The safety dashboard's by-classification and by-type breakdowns disagree, and no incident can be traced to the pump that leaked.
- **Evidence:**
  ```php
  'type' => ['required', 'string', 'max:100'],                       // StoreIncidentRequest.php:32
  'classification' => ['required', 'integer', Rule::in(IncidentClassificationEnum::all())],
  if (str_contains($t, 'equipment')) { return IncidentClassificationEnum::EQUIPMENT_ASSET; }  // no type contains "equipment"
  ```
- **Fix:** Keep one taxonomy: a type table or enum where each type carries its classification. Derive classification on the server and validate type with `Rule::in`. Add nullable `asset_id` and building/floor FKs to incidents. Send the same field from both clients.
- **Effort:** M

### CLS-06 PPM plan and checklist each carry their own frequency and asset scope; the checklist's values are silently ignored or mismatched
- **Class:** A
- **Severity:** Medium
- **Location:** Frequency: `Website/Backend/app/Http/Requests/Dashboard/Checklists/StoreChecklistRequest.php:64` and `Website/Backend/app/Http/Requests/Dashboard/PpmPlans/StorePpmPlanRequest.php:33` (both required); web `Website/Frontend/src/dashboard/ppms/components/checklistForm/BasicInfoSection.tsx:12,91-100` and `ppms/components/createPlan/PPMPlanForm.tsx:256,559`; generator uses only the plan, `GeneratePpmWorkOrders.php:343,386-396`. Scope: `Website/Backend/app/Http/Controllers/Dashboard/PpmPlans/PpmPlanController.php:181-193`; `Website/Backend/app/Support/AssetCategoryHierarchy.php:35-48`; `GeneratePpmWorkOrders.php:182,404-420` (WO created even when no checklist applies)
- **Problem:** Users must give a frequency for each checklist template and again for the plan; only the plan's is used. A plan's assets are either picked explicitly, never checked against the checklists' categories, or derived **once** from the checklist categories at creation. Assets that match no checklist still get PPM work orders, with zero tasks. Assets registered later are never added.
- **Scenario:** A "Monthly fire-pump inspection" checklist is attached to a plan created as Weekly. Work orders come out weekly. The plan also lists two elevators picked by hand. Each month they receive empty PPM work orders that technicians close with nothing to check, and the compliance report counts them as done. A new booster pump installed next month is never added to the plan.
- **Evidence:**
  ```php
  'frequency' => ['required', 'integer', Rule::in(FrequencyEnum::all())],   // checklist AND plan
  $this->warn("  → No matching checklists for asset {$asset->id}. Skipping task linking.");  // WO still created
  ```
- **Fix:** Drop `ppm_checklists.frequency`, or validate that it equals the plan's (and show it read-only). Validate explicit `asset_ids` against the checklists' categories and the plan's site. Skip creating, or flag, work orders with no tasks. Optionally keep category-derived plans in sync when assets are added or recategorised.
- **Effort:** M

### CLS-07 Work permits: three classification axes, and asset links that are both derived from the category and edited by hand
- **Class:** A (+ I)
- **Severity:** Medium
- **Location:** `Website/Backend/app/Http/Requests/Dashboard/WorkPermits/StoreWorkPermitRequest.php:33,37,41` (`asset_category_id`; `category` = `SafetyCategoryEnum`; `tasks.*.work_type` with no `Rule::in`, unlike `StoreWorkPermitTaskRequest.php:28`); `Website/Backend/app/Services/WorkPermitService.php:94-107,116-130`; `Website/Backend/app/Http/Controllers/Dashboard/WorkPermits/WorkPermitController.php:238-262,290-312`; web `Website/Frontend/src/dashboard/safety/components/createWorkPermit/WorkPermitForm.tsx:248-306` (safety category from a constant named `workTypeOptions`; asset category under the key `create_work_permit.tasks.work_type`, `public/locales/en/safety.json:248`); `WorkPermitWorkTypeEnum` (Hot Work, Confined Space…) reachable only via `Website/Backend/app/Imports/WorkPermitTaskTemplateImport.php:176`; consumer `OpenPpmController.php:194-195` (`asset.workPermits`)
- **Problem:** A permit has:
  - a "safety category" that mixes phases (Pre/Active/Post work) with topics (Equipment & Tools, Emergency);
  - an asset category, which the UI half-calls "work type";
  - a per-task work type (Hot Work, Confined Space…), which is the real industrial permit type but has no field in the web form or detail.

  Linked assets are synced from the asset category when the permit is created or updated, and can also be attached or synced by hand with no category check. The next edit of category or site **overwrites** the manual links. Assets registered later are never linked. Open-PPM detail shows permits through `asset.workPermits`, so new assets show no required permit.
- **Scenario:** A safety officer creates a mandatory "Pump room – Hot Work" permit for category Mechanical, then attaches a fire-alarm panel by hand. A month later a new pump is registered, and its PPM shows no permit. When the officer renames the permit's category, the panel link disappears.
- **Evidence:**
  ```php
  $shouldResyncAssets = array_key_exists('asset_category_id', $data) || array_key_exists('site_id', $data);
  ... $workPermit->assets()->sync($query->pluck('id')->all());   // WorkPermitService.php:94-129
  $workPermit->assets()->attach($assetIds);                      // WorkPermitController.php:255, no category check
  ```
- **Fix:** Make the permit type (`WorkPermitWorkTypeEnum`, or a table) a permit-level field shown in the UI. Rename or retire `SafetyCategoryEnum`, or split it into phase and topic. Either resolve covered assets dynamically from the category (no pivot), or validate manual attachments against the category and keep them on resync.
- **Effort:** M

### CLS-08 Location is modelled three ways; PPM work orders get a made-up building and floor
- **Class:** A
- **Severity:** Medium
- **Location:** `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:201,216,305-324`; `Website/Backend/app/Http/Requests/Dashboard/Assets/StoreAssetRequest.php:44` (asset location = free text `location_details`); `Website/Backend/database/migrations/2026_02_09_135054_create_zones_table.php` + `2026_02_10_000000_add_site_id_to_zones_table.php` (zones hang off building **and** site; no WO or asset uses them); `Website/Backend/app/Http/Requests/Mobile/Incidents/StoreMobileIncidentRequest.php:30` (incident location free text); consumers `Website/Backend/app/Exports/SiteScopedFullDataExport.php:753-754`, `Website/Backend/app/Support/WorkOrderLocationSearch.php:38-51`
- **Problem:** Correctives use the building → floor → unit FK chain. Assets have only free text. Incidents have free text. Zones exist but nothing points at them. Because assets have no structured location, the PPM generator assigns each PPM work order to the site's first building and first floor.
- **Scenario:** A site has towers A, B and C. Every PPM, including the chiller on the roof of tower C, is exported as "Tower A / Ground floor". Searching work orders by "Tower C" never finds a PPM, and a supervisor dispatching from the export sends technicians to the wrong building.
- **Evidence:**
  ```php
  // Assets don't store building/floor in this system. Derive them from the site when possible.
  // If a site has multiple buildings/floors, we choose the first.
  $buildingId = (int) (Building::query()->where('site_id', $siteId)->orderBy('id')->value('id') ?? 0);
  ```
- **Fix:** Add `building_id`/`floor_id`/`unit_id` (and optionally `zone_id`) to assets, with a backfill, and copy them onto PPM work orders. Leave them null when unknown rather than guessing. Give incidents the same FKs. Either use zones in the hierarchy or drop them.
- **Effort:** M

### CLS-09 Asset status and maintenance dates are manual copies of work-order state
- **Class:** A
- **Severity:** Medium
- **Location:** `Website/Backend/app/Models/Asset.php:36-52` (`status`, `last_maintenance_date`, `next_maintenance_date` fillable, set only by form or import); nothing in `Website/Backend/app/Services` writes them; QR scan derives them instead, `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:617-638`; asset filters use the stored columns, `AssetController.php:559-575`
- **Problem:** "Under Maintenance", "last maintenance" and "next maintenance" are typed in by hand and never updated when PPM or corrective work orders open or close. The mobile QR-scan screen prefers values derived from work orders, while the web list, filters, dashboards and mobile reports (`MobileReportsController.php:173-176`) use the stored columns.
- **Scenario:** A technician completes a pump's PPM today. Scanning the pump's QR shows "Last maintenance: today". The web asset list still shows last year's date, and a "last maintenance before…" filter flags the pump as overdue. A pump with an open corrective still shows "Operational" on the asset dashboard.
- **Evidence:** `// Prefer work-order derived dates; fall back to the asset's static columns.` (`AssetController.php:636`) is the only place that reconciles the two.
- **Fix:** Derive `last/next_maintenance_date` from work orders, either computed or updated on completion and generation, and make them read-only in forms. Either derive "Under Maintenance" from open work orders, or set it on start and clear it on close.
- **Effort:** S–M

### CLS-10 Spare parts are split into "requested" (correctives) and "used" (PPMs) tables that never meet
- **Class:** A
- **Severity:** Low
- **Location:** `Website/Backend/database/migrations/2026_02_17_111004_create_work_order_spare_parts_requests_table.php`; `2026_05_10_120000_create_work_order_spare_parts_table.php`; `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:54,625-650` (request, gated by `corrective_requests.upload_attachment`); `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderSparePartController.php:23,49-75` (used, gated by `work_orders.edit`; the web calls it only from PPM screens, `Website/Frontend/src/dashboard/ppms/api/ppms.api.ts:85-91`); filter `OpenPpmController.php:558-585`
- **Problem:** A part request is never converted into a used part. Correctives can only request and PPMs can only record usage. The "with/without spare parts" class counts used parts only. Both tables store free-text part names (DB-13).
- **Scenario:** A technician requests two bearings on a corrective, the store issues them, and nothing anywhere records that they were fitted. A month-end "parts consumed per asset" report has to merge two tables with different meanings and can't.
- **Fix:** One `work_order_parts` table with a status (requested → approved → issued → used) for both work-order types, with permissions from CLS-01's `work_orders.execute`.
- **Effort:** M

### CLS-11 Hand-copied labels: raw i18n keys, English text in the Arabic UI, and labels generated from code
- **Class:** I
- **Severity:** Low
- **Location:**
  - `Website/Frontend/src/dashboard/companies/pages/CompanyDetails.tsx:94-99,169-177`: `t("corporation")` and `t("manufacturing_logistics")`; the keys live under `types.*` and `industries.*` in `public/locales/{en,ar}/companies.json`, so the raw key is shown.
  - `CompanyDetails.tsx:271-305`: site type and status shown as English `label`.
  - `Website/Frontend/src/dashboard/sites/components/overview/SLAModal.tsx:140-170` (`label="Service Type"`, `"Select Priority"`) and `SLAConfiguration.tsx:63-75`: English `slaPriorityOptions` labels.
  - `Website/Frontend/src/dashboard/ppms/components/openPPMsView/PPMTopbar.tsx:28-50`: English "Pending to Assign" and "Annually" (backend label is "Yearly"); `ppms.constants.ts:23` label "Pending to ".
  - `Website/Frontend/src/dashboard/reports/analytics/components/ServiceTable.tsx:77`: backend English `label`.
  - Mobile `Mobile App/tameer_client/lib/core/utils/enums.dart:206-230`: English text is built from the code, so `underMaintenance` renders as "Undermaintenance" (`:21`, used in `lib/features/Roles/manager/assets/components/asset_card.dart:82`), and Arabic is hard-coded in the enum instead of l10n.
  - `enums.dart:122`: severity 2 is labelled "Major" (backend "Moderate"), and `create_incident_page.dart:43-48` hides "Serious".
- **Problem:** Each copy builds its own labels. Some never reach i18n, some point at keys that don't exist, and some disagree with the backend.
- **Scenario:** An Arabic-speaking admin opens a company page and sees badges "corporation" and "manufacturing_logistics". The SLA screen shows English "Service Type / Priority". A manager's asset card says "Undermaintenance". A technician reports a "Major" incident that the web shows as "Moderate".
- **Fix:** Use `t(\`types.${value}\`)` and `t(\`industries.${value}\`)`. Send all enum labels through i18n, keyed by id rather than by English label. In Dart, move labels into the ARB files.
- **Effort:** S

### CLS-12 Reference-data endpoints exist but both clients hard-code; unknown ids break the UI
- **Status:** Fixed on `v7-industrial`, 25 Dec 2026 (`claude/v7-enums-from-api`, IC-15). The `parent_id=1` part was already gone: the app lists the main asset categories and the user picks one.
- **Class:** I
- **Severity:** Low (becomes Medium once a value is added; see Extensibility)
- **Location:**
  - `Website/Backend/routes/api/v1/api.php:223-224` (`service-types` includes maintenance categories; `company-industries`); `Website/Backend/app/Http/Controllers/Dashboard/ReferenceData/MaintenanceCategoryController.php` has no route.
  - Mobile declares `service-types` (`remote_gateway.dart:82`) but the call is commented out, and the list is hard-coded (`lib/features/requests/bloc/request_bloc.dart:124-163`).
  - The web has three service-type copies: `requests.constants.ts:29-36` (`workOrderTypes`), `:66-73` (`workOrderTypesMap`), `sites.constants.ts:40-47` (`serviceTypeOptions`).
  - Translation keys are derived from English labels with a single-space replace (`DetailInputs.tsx:58,65`; `MainInfoSection.tsx:49`; `CorrectiveRequestTable.tsx:121`).
  - Unknown id on mobile → `"null"` (`lib/features/requests/components/request_card.dart:74-77`, `details/request_details_page.dart:456-460`).
  - Mobile hard-codes an admin-managed row id: `asset-categories?level=sub_category&parent_id=1` (`remote_gateway.dart:224`; already noted in api-contract notes).
- **Problem:** The server already publishes the list, but nobody consumes it. Every new value needs coordinated edits in 4–6 files and a mobile release. Until then, older apps show "null". The key derivation fails for any three-word label.
- **Scenario:** A Production service type is added on the backend. Web SLA screens can't select it, the web request table shows a raw key, and the shipped mobile app lists a Production request as "null". A tenant whose first asset category isn't the seeded "Mechanical" gets the wrong filter list on the manager's mobile asset screen.
- **Fix:** Have both clients load `/service-types` (and a `/meta/enums` covering the other enums) with caching. Key translations by id. Fall back to the server label for unknown ids. Replace `parent_id=1` with a category picker.
- **Effort:** M

### CLS-13 Dead and conflicting duplicates
- **Class:** I (+ A)
- **Severity:** Low
- **Location:**
  - Web dead maps: `usersMaintenanceMap` (`Website/Frontend/src/dashboard/users/utils/user.constants.ts:17-25`), `hrTypeOptions` (`sites.constants.ts:21-24`), `workingHoursTypeOptions` (`:34-38`, wrong values, API-13), `priorityOptions` with labels "1","2","3" (`sites.constants.ts:49-53`).
  - Dead second SLA model: `Website/Backend/app/Models/SiteSlaConfig.php`, `database/migrations/2026_02_10_000000_create_site_sla_configs_table.php` (string `priority_level` "P1".."P5"), `database/seeders/SiteSlaConfigSeeder.php` (not in `DatabaseSeeder`).
  - `Website/Backend/app/Enums/OpenPpmStatusEnum.php`: unused, and its ids conflict with `WorkOrderStatusEnum` for the same rows (3 = In progress vs Responding, 4 = Completed vs In progress); copied to `enums.dart:94-105`.
  - Unused Dart enums in `enums.dart`: CompanyType, AssetCategoryLevel, OpenPpmStatus, IncidentStatus, SafetyCategory, SiteType, SiteStatus, ContractType, WorkingHoursType, Frequency, MediaType.
  - Web constant for `SafetyCategoryEnum` named `workTypeOptions` (`saftey.constants.ts:28-35`).
- **Problem:** Leftovers from earlier models, like the reference `usersDepartmentMap`. `OpenPpmStatusEnum` in particular is a trap: filtering open PPMs with `OpenPpmStatusEnum::COMPLETED` (4) returns In-progress work orders.
- **Fix:** Delete them. If an open-PPM status vocabulary is needed, map it onto `WorkOrderStatusEnum` ids.
- **Effort:** S

## Extensibility notes

**Adding a "Production" service type for a factory client** needs code in three codebases plus data:
- Backend:
  - `Website/Backend/app/Enums/ServiceTypeEnum.php` (constant, `all()`, `labels()`). Validation, analytics, exports and `/service-types` pick it up.
  - SLA rows: one `site_service_slas` row per site × 4 priorities through the SLA screen (only the dev seeder iterates `ServiceTypeEnum::all()`, `SiteServiceSlaSeeder.php:25-66`). Without them the type gets no SLA (WO-05).
  - A matching `departments` row (nothing links it).
  - A decision on Soft/Hard (CLS-03).
  - If Production needs sub-categories, a new enum plus `requiredIf` rules: today only Maintenance has them (`StoreCorrectiveWorkOrderRequest.php:52-57`).
  - PPMs stay hard-coded to Maintenance (`GeneratePpmWorkOrders.php:218`).
- Web: `requests.constants.ts:29-36,66-73`; `sites.constants.ts:40-47`; `public/locales/{en,ar}/requests.json` → `corrective.create.types.production`. Keep the label to one or two words, because of the single `replace(" ", "_")`.
- Mobile: `enums.dart:510-535` (value, `nameAr`, `list`); `request_bloc.dart:126-163` (icon and colours); then a store release. Installed apps show "null" until users update.

**Other hard-coded enums an industrial client is likely to need to extend:**

| Enum | Likely gaps for a factory | Places to touch |
|---|---|---|
| `MaintenanceCategoryEnum` | Production line, Compressed air, Boilers/Steam, Process utilities | Backend enum; web `requests.constants.ts:38-46` (+ dead `user.constants.ts:17-25`); `requests.json` categories; mobile `enums.dart:555-602` |
| `FrequencyEnum` | Bi-weekly, semi-annual, run-hours or meter-based | Backend enum **and three separate `match` blocks that silently fall back to monthly** (`GeneratePpmWorkOrders.php:386-396`, `PpmPlanService.php:108-118`, `PpmPlanController.php:503-513`); web `ppms.constants.ts:34-40,70-76`, `PPMPlanForm.tsx:256-282`, `BasicInfoSection.tsx:12`; `ppms.json` `frequencies.*` (keyed both by name and by id). Meter-based PPM would need a new model, not just an enum value |
| `IncidentTypeEnum` / `IncidentClassificationEnum` | Chemical spill, machine entrapment, LOTO breach | Backend enums (type only enforced on import); web `IncidentForm.tsx:93-145`; mobile `enums.dart:152-190`; keyword map `IncidentController.php:172-191` |
| `WorkPermitWorkTypeEnum`, `SafetyCategoryEnum` | Lockout/Tagout, line break, radiography | Backend enums; not in the web UI at all (CLS-07) |
| `ContributingFactorEnum` | Machine guarding, fatigue | Stored as English **strings** (`ContributingFactorEnum.php`), so renaming a label orphans stored data; web `IncidentForm.tsx:147+` |
| `SiteTypeEnum`, `CompanyIndustryEnum` | Plant, warehouse, utility | Backend enums plus a separate label copy in `SiteTemplateImport.php:333+`; web `sites.constants.ts:11-19`, `company.constants.ts:12-18`; mobile `enums.dart:310-330` |
| `WorkOrderPriorityEnum` | "Production-stopping" tier | Every SLA row (site × type × priority); web `requests.constants.ts:3-28`, `sites.constants.ts:55-61`; mobile `enums.dart:420-437`, `priority_widget.dart` |
| `AssetStatusEnum`, `ServiceClassEnum` | Standby, decommissioned; Soft/Hard/Production | Backend enum, web `assets.constants.ts`, mobile `enums.dart:19-48` |

Already admin-managed (no code change): departments, asset categories, checklists and task groups. Departments and asset categories are global rather than per company (WO-06). A new client therefore edits rows that every other tenant shares.

**Recommendation:** move service type, maintenance category and their department and Soft/Hard mapping into per-company tables. Expose all remaining enums through one `/meta/enums` endpoint (ids plus en/ar labels), and generate the TS and Dart constants from it or load them at runtime.

## Needs confirmation
- **Production role permissions.** CLS-01 holds for the seeded matrix. If production roles were customised through the Roles screen (and not reset by re-running the seeder, DB-10), technicians may already hold `work_orders.edit`. Check `role_has_permissions` for `technician`, `supervisor` and `site_manager`.
- **Intended owner of PPM dispatch.** Is only the company admin meant to assign PPMs (the matrix as written), or should site managers and supervisors as well (the mobile supervisor UI implies yes)?
- **`assets.service_class`.** Nothing in the web UI sets or reads it. Is it meant to drive the plan's class (CLS-03)?
- **PPM building/floor in the UI.** Confirmed in the export and in work-order search. Whether any screen not reviewed here shows them depends on unreviewed components.
- **Work permit `work_type`.** Whether the per-task Hot Work/Confined Space type is meant to appear in the UI or is legacy (CLS-07). **Answered by the fix plan (2.B step 3):** it becomes the permit's own type (IC-14, `docs/v7/CONCEPT-CHANGES.md`).
- **Mobile severity "Major".** Whether the rename and the hidden "Serious" option are a deliberate product choice for technicians.

## Connected, already reported elsewhere (not repeated)
- API-01 (mobile supervisor assigns correctives via a PPM-only endpoint). CLS-01 adds that the call fails with 403 before that check, for PPMs too.
- API-04 (mobile sends a classification id as incident type). CLS-05 covers the underlying two-vocabulary design.
- API-11 (mobile reads `maintenance_category` from a list resource that doesn't return it).
- API-13 (contract type, working hours, mobile `super_admin` and `PENDING_ONBOARDING` drift). Note that API-13 says no enum endpoint exists, but `/service-types` and `/company-industries` do (CLS-12).
- DB-12 (`users.department_id` vs `department_user`), DB-13 (spare parts free text).
- WO-01…WO-10 (reference case, NULL department, global departments, notifications, SLA silence), SEC-03 (reference-data controllers without permission checks), and the api-contract note on `parent_id=1`.
