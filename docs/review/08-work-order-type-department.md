# Work-Order Type & Department — Investigation

## How it works today (verified)

When a corrective request is created, the user picks:

| Field | What it is | Where it lives | What it drives |
|---|---|---|---|
| `service_type` (the "type" in the UI) | Hard-coded enum: Maintenance, Cleaning, Pest Control, Landscape, Security, Transportation | `Website/Backend/app/Enums/ServiceTypeEnum.php:7-12` | **SLA targets** (site + service_type + priority, `CorrectiveWorkOrderService.php:754-759`), reports, labels |
| `maintenance_category` (only when type = Maintenance) | Hard-coded enum: Civil, Electrical, Mechanical, Plumbing, Fire Fighting, Fire Alarm, HVAC | `Website/Backend/app/Enums/MaintenanceCategoryEnum.php:7-13` | Display only. Not used for SLA, routing or assignment |
| `department_id` | Row in the admin-managed, **global** `departments` table (seeded: Maintenance, Cleaning, Security, IT Support, Facilities Management) | `Website/Backend/database/seeders/DepartmentSeeder.php:17-65` | **Who can see the request** (company admins and supervisors only see their departments, `CorrectiveWorkOrderDepartmentScope.php:17-61`), **who can be assigned** (`CorrectiveAssignableTechnicians.php`, `AssignCorrectiveWorkOrderRequest.php:62-73`) |
| `work_order_type` | PPM (1) or Corrective (2) | `Website/Backend/app/Enums/WorkOrderTypeEnum.php` | Set by the server on create (`CorrectiveWorkOrderController.php:144`), which is correct. The client never chooses it. |

**Root cause:** "what kind of work is this" is stored twice, as an enum (service type and category) and as a table (department), and the two aren't linked. Each one drives different behaviour, so a request can have an SLA from one classification and visibility and assignment from the other.

## Findings

### WO-01 Service type and department are two unlinked classifications of the same thing
- **Severity:** High
- **Location:** `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/StoreCorrectiveWorkOrderRequest.php:37,42`; `Website/Backend/app/Enums/ServiceTypeEnum.php:7-12`; `Website/Backend/database/seeders/DepartmentSeeder.php:17-65`; `Website/Backend/app/Services/CorrectiveWorkOrderService.php:754-759`; `Website/Backend/app/Support/CorrectiveWorkOrderDepartmentScope.php:17-61`
- **Problem:** The two names overlap (Maintenance, Cleaning and Security exist in both), but any combination is accepted, for example service type *Cleaning* with department *Security*. The SLA comes from the service type; visibility and the technician list come from the department. Maintenance category (HVAC, Plumbing, …) doesn't influence routing at all.
- **Scenario:** A requester picks "Maintenance → HVAC" and, by mistake, department "Cleaning". The request gets the Maintenance SLA, is visible only to the Cleaning supervisor, and only Cleaning technicians can be assigned. The HVAC team never sees it, and the SLA is breached.
- **Fix:** Pick one source of truth. Recommended: keep the department table as the routing unit and add a `department_service_types` mapping (department ↔ service type, optionally ↔ maintenance category) per company. Then either derive `department_id` from service type and category on create, or validate that the chosen department serves the chosen type. Long term, move service types into a table so new clients (factories) can add types without code changes.
- **Effort:** M (validation and mapping) / L (types moved into a table)

### WO-02 `department_id` is optional, but a NULL department hides the request from admins and supervisors
- **Severity:** High
- **Location:** backend `StoreCorrectiveWorkOrderRequest.php:37` (nullable) ↔ `CorrectiveWorkOrderDepartmentScope.php:17-61` (NULL never matches) ↔ web `Website/Frontend/src/dashboard/requests/components/CreateWorkOrder/DetailInputs.tsx:249` (`required` rule commented out) ↔ mobile `Mobile App/tameer_client/lib/features/requests/add/add_request_page.dart:344` (required)
- **Problem:** Three different rules for one field: required on mobile, optional on web, nullable on the backend. A request without a department fails `whereIn('department_id', …)` and `canAccess()` returns `false`, so every company admin and supervisor loses it. Only site managers and the super admin can still see it. On assignment, a NULL department skips the department check entirely (`AssignCorrectiveWorkOrderRequest.php:62`), so the rule flips from "nobody" to "anybody".
- **Scenario:** A web user creates a request without choosing a department. Supervisors are notified (see WO-07) but get 403 when they open it, it never appears in their lists, and it stays unassigned until a site manager notices.
- **Fix:** Make `department_id` required on the backend (or derived, per WO-01), and restore the web `required` rule. Add a one-off data fix that lists existing correctives with a NULL department.
- **Effort:** S

### WO-03 Client users can't load departments, so the mobile request form can never be submitted
- **Severity:** Critical (core client feature broken), unless production role permissions were customised
- **Location:** `Website/Backend/app/Enums/PermissionEnum.php:488-516` (`forClientUserRole()` has `CORRECTIVE_CREATE` but not `DEPARTMENTS_VIEW_LIST`) ↔ `Website/Backend/app/Http/Controllers/Dashboard/Departments/DepartmentController.php:22` ↔ mobile `Mobile App/tameer_client/lib/features/requests/bloc/request_bloc.dart:225-238`, `.../add/add_request_page.dart:344-349` ↔ web `Website/Frontend/src/dashboard/requests/components/CreateWorkOrder/DetailInputs.tsx:41` (fetch not permission-guarded)
- **Problem:** The add-request flow is reached only from the client role's home screen (`features/Roles/client/home/components/add_request_card.dart:21`). It calls `GET /departments`, which returns 403 for `client_user`. The bloc emits a failure, the department list stays empty, and the submit button refuses to continue without a department. On the web, the same 403 shows an error toast and the form submits **without** a department, which leads to WO-02.
- **Scenario:** A tenant's client user opens the app, taps "Add request", fills everything in, and is told to select a department from an empty list.
- **Fix:** Add a lightweight, read-only `GET /departments/options` (id + name, active only) available to every role that can create requests, or grant `departments.view_list` to `client_user`. Better still, derive the department from the service type (WO-01) so clients don't pick one at all.
- **Effort:** S

### WO-04 Editing type, priority or department doesn't recompute the SLA or recheck the assignee; conditional rule differs between create and update
- **Severity:** Medium
- **Location:** `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/UpdateCorrectiveWorkOrderRequest.php:27,32-33,38-39`; `Website/Backend/app/Services/CorrectiveWorkOrderService.php:844-860` (update), `:754` (`setSlaTargets`, only called from `create`); `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:204-226`
- **Problem:**
  - (a) Changing `service_type` or `priority` keeps the old SLA targets.
  - (b) Changing `department_id` doesn't re-check that the assigned technician belongs to the new department, and doesn't stop a department-scoped user from moving the request to a department they can't see. They then lose access to it.
  - (c) Switching away from Maintenance leaves a stale `maintenance_category`.
  - (d) `requiredIf` uses `==` on create but `===` on update, so a string `"1"` (multipart or form input) doesn't trigger the rule on update.
  - (e) On create, `priority` is only `integer` with no `Rule::in` (update has it). An out-of-range priority matches no SLA row, so the request has no targets.
- **Fix:** In `update()`, recompute SLA targets when type or priority changes, clear `maintenance_category` when the type isn't Maintenance, re-validate or unassign the technician when the department changes, and restrict the new department to the actor's departments. Use the same rule objects on create and update.
- **Effort:** M

### WO-05 Missing SLA rows are silent
- **Severity:** Medium
- **Location:** `Website/Backend/app/Services/CorrectiveWorkOrderService.php:756-763`
- **Problem:** If no `SiteServiceSla` row exists for (site, service_type, priority), `setSlaTargets` returns without setting targets or logging anything. The SLA dimension (service type) also isn't the dimension the work is routed by (department).
- **Scenario:** A new site is set up without SLA rows. Every request there has no response or resolution target, never shows as overdue, and drops out of SLA reports.
- **Fix:** Fall back to a company or default SLA, log a warning, and show "No SLA configured" in the UI. Add an SLA-coverage check to site setup.
- **Effort:** S

### WO-06 Departments are global, editable by any company admin, and their state isn't checked
- **Severity:** High
- **Location:** `Website/Backend/database/migrations/2026_02_09_132649_create_departments_table.php:13-19` (no `company_id`); `Website/Backend/app/Enums/PermissionEnum.php:288,290` (admin role has `DEPARTMENTS_CREATE`/`EDIT`/`DELETE`); `StoreCorrectiveWorkOrderRequest.php:37` (`exists:departments,id`); `Website/Backend/app/Http/Controllers/Dashboard/Departments/DepartmentController.php:32-41` (lists inactive departments too)
- **Problem:** One company's admin can rename or delete departments that every other company uses. `exists:departments,id` accepts soft-deleted and inactive departments, and the dropdown lists inactive ones.
- **Scenario:** Company A's admin renames "Cleaning" to "Housekeeping A" or deletes it. Company B's requests, filters and technician lists change or break.
- **Fix:** Scope departments to a company (`company_id`, with a migration for existing rows), restrict create, edit and delete to that company's admins, validate with `Rule::exists('departments','id')->where('company_id', …)->whereNull('deleted_at')->where('active', true)`, and filter the dropdown to active departments.
- **Effort:** M

### WO-07 `assignDepartments` has no permission check, so anyone can widen their own visibility
- **Severity:** High (security; instance of SEC-03 with a concrete escalation)
- **Location:** `Website/Backend/app/Http/Controllers/Dashboard/Users/UserController.php:40-47` (no middleware for `assignDepartments`), `:245-261`; route `Website/Backend/routes/api/v1/api.php:187`
- **Problem:** Any authenticated user can call `POST users/{id}/assign-departments` for any user, themselves included. Departments decide which correctives admins and supervisors can see and which technicians they can assign.
- **Scenario:** A supervisor assigns themselves every department and sees all correctives on the site. A technician adds departments to become assignable everywhere.
- **Fix:** Add `permission:users.assign_departments` (or reuse `USERS_EDIT`), check that the actor can manage the target user (tenant and role hierarchy, per SEC-01), and only allow departments of the same company.
- **Effort:** S

### WO-08 The creation notification ignores department scope
- **Severity:** Medium
- **Location:** `Website/Backend/app/Listeners/SendCorrectiveWorkOrderCreatedNotifications.php:25-31`
- **Problem:** Every supervisor and site manager of the site gets an email and push. Supervisors can only open correctives in their departments, and company admins (also department-scoped) get nothing.
- **Scenario:** A site with Cleaning, Security and Maintenance supervisors gets three emails per request. Two of them lead to a 403, and the right team can't tell which requests are theirs.
- **Fix:** Notify site managers, plus supervisors and admins whose departments include `work_order.department_id`, and fall back to site managers when the department is NULL.
- **Effort:** S

### WO-09 Location and asset aren't checked against the request's site for non-admin creators
- **Severity:** High (data integrity across sites and tenants; same family as SEC-08)
- **Location:** `Website/Backend/app/Support/LocationHierarchy.php:44-80` (site check only when `site_id` is in the input); `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:140-147` (`site_id` set after validation); `StoreCorrectiveWorkOrderRequest.php` (`asset_id` only `exists:assets,id`)
- **Problem:** Non-admins don't send `site_id`. It's filled from `current_site_id` *after* validation, so a building, floor, unit or asset from another site, or another company, is accepted.
- **Fix:** Resolve `site_id` before validation (`prepareForValidation`), then validate the location chain and `asset.site_id` against it.
- **Effort:** S

### WO-10 Leftovers that show the confusion
- **Severity:** Low
- **Location:** `Website/Frontend/src/dashboard/users/utils/user.constants.ts:47-54` (dead `usersDepartmentMap` mapping department ids 1–6 to service-type names); `Website/Backend/app/Http/Controllers/Dashboard/Supervisor/SupervisorHomeController.php:445` (technician "specialty" = legacy single `users.department_id`, ignoring `department_user`)
- **Fix:** Delete the dead map. Show all assigned departments, or a real skill/specialty field, as the technician's specialty.
- **Effort:** S

## Connected, already reported
- **API-01:** the mobile supervisor assigns corrective work orders through the PPM-only endpoint, which rejects anything whose `work_order_type` isn't PPM.
- **SEC-03:** controllers without permission checks. WO-07 is a concrete case.
- **SEC-08:** user-supplied `site_id`/`company_id`. WO-09 is a concrete case.
