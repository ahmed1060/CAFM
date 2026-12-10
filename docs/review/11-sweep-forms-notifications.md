# Sweep — Form rules across clients, and notifications vs visibility

## Summary

This sweep compared every create, edit and action flow across the web app (React), the mobile app (Flutter) and the backend FormRequests, controllers and services. It also traced every notification sender (`NotificationEvent`, the listeners, the daily and weekly jobs, `Mail::`, broadcasts and FCM) to its recipients, and checked whether each recipient can open the record they are told about. The reference case was used as the pattern and is not re-reported (corrective create: `department_id`/photos/sub-location rules, `priority` without `Rule::in`, and corrective-created notifications vs department scope).

**26 new findings: 2 Critical, 4 High, 14 Medium, 6 Low.** Items already in `PROJECT_REVIEW.md` / `docs/review/*` are listed at the end and are not counted.

Main themes:
1. **Mobile flows stop at the permission layer.** With the seeded role matrix, technicians cannot run any Open PPM action on mobile (FRM-01). Client users cannot load the department list that the mobile request form requires (FRM-02).
2. **Payload keys don't match.** The web "Complete order" form sends `note` where the backend reads `notes` (FRM-03). Mobile "PPM on hold" sends `on_hold_comments` where the backend requires `remarks` (FRM-04).
3. **Edit forms re-send or drop data.** Incident and asset edits duplicate every photo on each save (FRM-05). Some fields are shown but never stored: asset notes, site zone/building counts (FRM-08, FRM-09). Saving a work permit recreates all its tasks and loses their work types (FRM-12). A mobile task tick erases the task's notes (FRM-13). User edit can blank email and names (FRM-11).
4. **The site context is honoured inconsistently.** Creates silently swap the site on screen for the user's current site. Some updates let any editor move a record to another site (FRM-10).
5. **Notification audience ≠ visibility.** The site manager chosen on the site form is not a member of the site, so they can neither open it nor receive its notifications (FRM-06). Company admins of sibling sites get daily and weekly KPIs for sites they cannot open (FRM-15). PPM assignment accepts any user id (FRM-14). Pending-technician alerts go to roles that cannot activate users (FRM-18).
6. **Notifications that should exist don't.** New Open PPMs notify nobody (FRM-16). No step of the work-order lifecycle after assignment sends a notification, and requesters are never told anything (FRM-17). The "SLA breach alerts" toggle has no sender behind it (FRM-19).

## Comparison tables (most important forms)

### T1 — Corrective request create (web `CreateWorkOrder` ↔ mobile `AddRequestPage` ↔ `StoreCorrectiveWorkOrderRequest`). Rows beyond the reference case are marked ★.

| Field / precondition | Web | Mobile | Backend | Gap |
|---|---|---|---|---|
| ★ Department list loadable | `GET departments` (dropdown is optional) | `GET departments` (selection required) | `departments.view_list`: not granted to `client_user` | Client cannot submit on mobile (FRM-02) |
| department_id | optional (rule commented out) | required | nullable | reference |
| site_id | hidden = current site / picker for super admin | `currentSiteId ?? 0` | requiredIf super admin; replaced with current site for others | — |
| building/floor/unit | optional | building/floor optional, no unit | nullable + hierarchy check | mobile never sends `unit_id` (Low) |
| sub_location | optional | required, no max length | nullable, max 255 | ★ mobile >255 chars → 422 only (FRM-25) |
| priority | required, 1–4 | required, 1–4 | `required|integer`, no `Rule::in` | reference |
| photos | optional | required | nullable | reference |
| asset_id | maintenance only | never sent | nullable | — |

### T2 — Work-order execution actions

| Action | Web sends | Mobile sends | Backend rule / permission | Result |
|---|---|---|---|---|
| Complete corrective | `{note, photos}` (note required) | `{notes, photos}` | `notes` nullable; ≥1 photo after start | web note dropped (FRM-03) |
| Complete Open PPM | — | `POST open-ppms/{id}/complete` | `work_orders.edit` (technician lacks it) | 403 for technicians (FRM-01) |
| Hold corrective | `{reason, remarks}` | `{reason, remarks}`, both unvalidated | both required | mobile empty fields → 422 (FRM-04 note) |
| Hold Open PPM | — | `{reason, on_hold_comments}` | `remarks` required, plus `work_orders.edit` | always 422 / 403 (FRM-01, FRM-04) |
| Tick PPM task | `POST tasks/complete` `{tasks[], notes ≤?}` | `PUT tasks/{id}` (no body) | `work_orders.edit`; PUT rules empty → notes = null | 403 for technicians; notes wiped (FRM-01, FRM-13) |
| Assign PPM | picker (site-scoped) | picker | `exists:users,id` only | any user can be assigned and notified (FRM-14) |

### T3 — Account forms

| Field | Mobile sign-up | Mobile change password | Web change password | Web user create / edit | Backend |
|---|---|---|---|---|---|
| password | min 6 | min 6 | min 8 + upper + digit + special | min 8 / optional | min 8 (+`confirmed` on register/change) |
| email | regex with TLD ≤4 chars (MOB-32) | — | — | regex / **no rule on edit** | `email`; **nullable on update**, DB NOT NULL |
| first/last name | "2+ words, letters only", split at the first space | — | — | required / **no rule on edit** | required / **nullable on update** |
| phone | optional, no max length | — | — | **required** / none | nullable, max 20 |
| department | not collected | — | — | optional for every role | needed for corrective visibility and assignment (FRM-24) |
| role | technician or client only | — | — | required | any role incl. `super_admin` (SEC-06) |

### T4 — Edit forms vs update rules

| Edit form | Sends | Backend does | Finding |
|---|---|---|---|
| Incident edit (web) | all existing media URLs + new tmp paths | creates a new media row per URL; never deletes | FRM-05 |
| Asset edit (web) | `media[]` with existing URLs, `notes` | appends every media item again; `notes` dropped | FRM-05, FRM-08 |
| Site Settings | `zones`, `building` counts | not in `UpdateSiteRequest` → dropped | FRM-09 |
| Work permit edit | `tasks[]` without `id` / `work_type` | soft-deletes all tasks, recreates them with `work_type=null` | FRM-12 |
| User edit | empty strings for blank fields | `email`/names nullable → null (email NOT NULL → 500) | FRM-11 |
| PPM plan / checklist / incident edit | `site_id` picker | stored as-is for any editor | FRM-10 |
| Mobile task tick | no body | `notes` overwritten to null | FRM-13 |

## Findings

### FRM-01 Technicians cannot complete, hold, resume or tick tasks on Open PPMs from mobile (missing `work_orders.edit`)
- **Class:** C
- **Severity:** Critical
- **Location:** mobile `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:149,166,172,184` ↔ backend `Website/Backend/app/Http/Controllers/Dashboard/OpenPpms/OpenPpmController.php:45`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:37`, `Website/Backend/app/Enums/PermissionEnum.php:523-561` (technician list), `Website/Backend/database/seeders/RolePermissionSeeder.php:49`
- **Problem:** Each technician PPM action on mobile calls an endpoint guarded by `permission:work_orders.edit`: `PUT work-orders/{id}/tasks/{taskId}`, `POST open-ppms/{id}/complete`, `/set-on-hold` and `/set-on-progress`. The technician role is seeded with only `work_orders.view`. The backend does have a path technicians can use, because `corrective-work-orders/{id}/complete` (`corrective_requests.change_status`) delegates to `OpenPpmController::complete` for PPMs. Mobile does not use it, and there is no equivalent for tasks, hold or progress.
- **Scenario:** A technician opens an assigned Open PPM, ticks the first checklist item and gets 403. They cannot tick tasks or complete the PPM. The PPM stays open until a supervisor completes it on the web, and its SLA is breached.
- **Evidence:**
  ```php
  $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EDIT)->only(['complete', 'setOnHold', 'setOnProgress']); // OpenPpmController:45
  $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EDIT)->only(['getTasks', 'completeTasks', 'updateTask', 'uncompleteTask']); // WorkOrderController:37
  // forTechnicianRole(): ... self::WORK_ORDERS_VIEW, (no WORK_ORDERS_EDIT)   PermissionEnum:544
  ```
- **Fix:** Add a technician-level permission such as `work_orders.execute`, and let these routes accept either permission. Also check `assigned_to === auth()->id()` for technicians so they can act only on their own work orders. Add a feature test per mobile endpoint and role.
- **Effort:** S

### FRM-02 Client users cannot create corrective requests on mobile: the required department list is forbidden to them
- **Class:** C
- **Severity:** Critical
- **Location:** mobile `Mobile App/tameer_client/lib/features/requests/add/add_request_page.dart:50-53,343-348,422-438`, `.../remote_gateway.dart:110` ↔ backend `Website/Backend/app/Http/Controllers/Dashboard/Departments/DepartmentController.php:22`, `Website/Backend/app/Enums/PermissionEnum.php:488-520`
- **Problem:** `AddRequestPage` loads `GET /departments` on open and blocks submit until a department is chosen. `DepartmentController@index` requires `departments.view_list`, which `forClientUserRole()` does not grant. The request fails with 403, the bloc never emits `DepartmentsLoaded`, the department picker renders as `SizedBox.shrink()`, and every submit stops at "select department". The client home screen (`AddRequestCard`) is the main entry point to this page.
- **Scenario:** A tenant reports a leak in the mobile app. They fill every field and tap Submit, and the app keeps asking them to select a department that isn't on screen. No client can raise a request on mobile. On web the same 403 leaves the optional department empty, which feeds the NULL-department problem in the reference case.
- **Evidence:**
  ```dart
  requestBloc.add(const GetDepartmentsEvent());            // :53
  if (selectedDepartment == null) { showWarningDialog(select_department_message); return; } // :343-347
  if (state is DepartmentsLoaded) {...} else { return const SizedBox.shrink(); }            // :427-436
  ```
- **Fix:** Grant `departments.view_list` to `client_user`, or expose a lightweight lookup endpoint for active departments. Decide in one place whether `department_id` is required, and apply that on web, mobile and backend together with the reference case.
- **Effort:** S

### FRM-03 Web "Complete order" sends `note`; backend reads `notes`, so the mandatory completion note is silently discarded
- **Class:** C
- **Severity:** High
- **Location:** web `Website/Frontend/src/dashboard/requests/components/CompeleteCorrective.tsx:12-15,87`, `Website/Frontend/src/dashboard/requests/api/requests.api.ts:74-76` ↔ backend `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/CompleteCorrectiveWorkOrderRequest.php:22`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:359`
- **Problem:** The web form requires a note ("Note is required") and posts `{note, photos}`. `rules()` only knows `notes`, so `validated()` drops `note` and `complete()` receives `null`. Mobile sends `notes` correctly.
- **Scenario:** A supervisor completes a request on the web with the note "Replaced breaker, panel B". They get a success toast, but the "Completion notes" section of the request is empty. The reviewer and the audit trail never see it.
- **Evidence:**
  ```ts
  interface Inputs { note: string; photos: string[]; }           // CompeleteCorrective.tsx:12-15
  {...register("note", { required: "Note is required" })}          // :87
  ```
  ```php
  'notes' => ['nullable', 'string', 'max:65535'],                 // request :22
  $notes = isset($data['notes']) ? $data['notes'] : null;          // controller :359
  ```
- **Fix:** Rename the field to `notes` on the web. Consider rejecting unknown keys in tests (assert on what is persisted) so renames cannot fail silently.
- **Effort:** S

### FRM-04 Mobile "Put PPM on hold" sends `on_hold_comments`; backend requires `remarks`
- **Class:** C
- **Severity:** High
- **Location:** mobile `Mobile App/tameer_client/lib/domain/respositories/request_repo.dart:257-266`, `Mobile App/tameer_client/lib/features/Roles/technician/orders/details/order_details_page.dart:330-385` ↔ backend `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/SetOnHoldOpenPpmWorkOrderRequest.php:19-23`, `Website/Backend/app/Http/Controllers/Dashboard/OpenPpms/OpenPpmController.php:446-466`
- **Problem:** The corrective hold sends `{reason, remarks}`. The PPM hold sends `{reason, on_hold_comments}`, but `SetOnHoldOpenPpmWorkOrderRequest` requires `remarks`, so it always returns 422. Neither mobile dialog validates its two free-text fields, which the backend requires on both flows. Today this sits behind FRM-01's 403, and it becomes the next blocker once FRM-01 is fixed.
- **Scenario:** A technician waiting for a part taps "Hold" on a PPM, fills in reason and remark, and gets an error (shown as "unauthorized" per MOB-03). The SLA keeps running. If the action was queued offline, it keeps failing on every sync.
- **Evidence:**
  ```dart
  return await _remoteGateway.holdPpmOrder(id, { "reason": reason, "on_hold_comments": remark, })   // :262-265
  ```
  ```php
  'remarks' => ['required', 'string'],   // SetOnHoldOpenPpmWorkOrderRequest:22
  ```
- **Fix:** Send `remarks` from mobile. Add non-empty validation to both dialog fields.
- **Effort:** S

### FRM-05 Incident and asset edit forms re-send existing photos; each save duplicates every photo and removed photos are never deleted
- **Class:** C (edit)
- **Severity:** High
- **Location:** web `Website/Frontend/src/dashboard/safety/components/reportIncident/IncidentForm.tsx:207-211,247`, `Website/Frontend/src/dashboard/assets/pages/EditAsset.tsx:89,155-158` ↔ backend `Website/Backend/app/Http/Controllers/Dashboard/Incidents/IncidentController.php:221-228,371-378`, `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:359-377`, `Website/Backend/app/Services/AssetMediaService.php:71-78`, `Website/Backend/app/Services/MediaService.php:125-139`
- **Problem:** Both edit forms load the existing media as full public URLs and send the whole list back in `media`. The update endpoints treat `media` as "append": the incident path stores each `https://…` URL as a new row, and the asset path normalises the URL back to a storage path and creates a new `AssetMedia` row. Photos the user removes in the UI are simply left out of the payload, and nothing deletes them.
- **Scenario:** A safety officer fixes a typo in an incident that has 3 photos. After saving it has 6, and after the next save 9 (the form's `maxFiles={3}` is meaningless). They remove a graphic photo, and it reappears after the reload. Asset galleries grow the same way.
- **Evidence:**
  ```ts
  media: incident.media.map((m: any) => typeof m === "string" ? m : m.path || m.file_url || m)  // IncidentForm:207-210
  media: asset.media?.map((m) => ({ file_url: m.file_url })) || [],                           // EditAsset:89
  ```
  ```php
  if (preg_match('#^https?://#i', $raw)) { $incident->media()->create(['file_url' => $raw, ...]); continue; } // IncidentController:372-378
  foreach ($mediaItems as $item) { ... $this->assetMediaService->create($payload); }                         // AssetController:369-376
  ```
- **Fix:** On edit, send only new tmp paths plus a `removed_media_ids[]` array, or make the update a sync: keep existing IDs, delete those missing, attach new ones. Have the backend ignore URLs that are already attached.
- **Effort:** M

### FRM-06 The "Site manager" chosen on a site is not a member of that site, so they cannot open it and receive none of its notifications
- **Class:** G (+C)
- **Severity:** High
- **Location:** web `Website/Frontend/src/dashboard/sites/components/createSite/AddSiteForm.tsx:58-66,396`, `Website/Frontend/src/dashboard/sites/pages/siteDetails/SiteSettings.tsx:109,137-138` ↔ backend `Website/Backend/app/Services/SiteService.php:67-73`, `Website/Backend/app/Http/Requests/Dashboard/Sites/AssignSiteManagerRequest.php:25-30`, `Website/Backend/app/Http/Requests/Dashboard/Sites/StoreSiteRequest.php:56`, `Website/Backend/app/Support/SiteNotificationRecipients.php:28-33`, `Website/Backend/app/Models/User.php:307-333`
- **Problem:** The web site forms make a site manager mandatory, chosen from all users with role `site_manager`. The backend stores only `sites.site_manager_id`. Nothing adds a `site_memberships` row, and `AssignSiteManagerRequest` doesn't even check the role. Site access (`hasAccessToSite`) and every site notification (`SiteNotificationRecipients`, incidents, pending technicians) use memberships, not `site_manager_id`.
- **Scenario:** An admin onboards a new site and picks an existing site manager. That manager gets 403 on the site's page and receives no corrective, incident or daily-summary notifications for it, even though the site shows them as its manager. Through `assign-manager`, a technician or client user can also be made "site manager".
- **Evidence:**
  ```php
  $site->update(['site_manager_id' => $siteManagerId]);   // SiteService:70 — no membership sync
  ->whereHas('assignedSites', fn ($s) => $s->where('sites.id', $siteId));   // SiteNotificationRecipients:33
  'site_manager_id' => ['required','integer','exists:users,id', /* optionally check role */ ] // AssignSiteManagerRequest:25-30
  ```
- **Fix:** When `site_manager_id` is set (store, update, `assign-manager`, import), validate that the user has role `site_manager` in the same company, and `syncWithoutDetaching` a membership. Otherwise, include `sites.site_manager_id` in access checks and recipient queries.
- **Effort:** S

### FRM-07 Password rules differ: mobile 6, backend 8, web change-password adds complexity
- **Class:** C
- **Severity:** Medium
- **Location:** mobile `Mobile App/tameer_client/lib/features/auth/login/password_widget.dart:72`, `Mobile App/tameer_client/lib/features/auth/change_password/change_password_page.dart:111` ↔ web `Website/Frontend/src/dashboard/settings/components/ChangePassword.tsx:75-92`, `Website/Frontend/src/dashboard/users/components/AccountSettings.tsx:49-60` ↔ backend `Website/Backend/app/Http/Requests/Website/Auth/RegisterRequest.php:32`, `.../ChangePasswordRequest.php:18`, `Website/Backend/app/Http/Requests/Dashboard/Users/StoreUserRequest.php:40`
- **Problem:** Mobile sign-up and change-password accept 6–7 character passwords, which the backend rejects (`min:8`). The web change-password form demands an uppercase letter, a digit and a special character that no other path enforces. Admin-created, mobile and reset passwords can be "weaker" than the web settings page allows.
- **Scenario:** A technician signs up with `abc123`. The app accepts it and the server answers 422, which mobile shows as "unauthorized" (MOB-03). Another user's mobile-set password `password1` is later rejected by the web settings page when they try to change it on the web.
- **Evidence:**
  ```dart
  if (value.length < 6) { return ...password_error_msg; }   // password_widget.dart:72
  ```
  ```php
  'password' => ['required', 'string', 'min:8', 'confirmed'],   // RegisterRequest:32
  ```
- **Fix:** Define one policy as a shared `Password::defaults()` rule on the backend (register, change, reset, user store/update). Mirror it in both clients and show the backend's 422 message.
- **Effort:** S

### FRM-08 Asset "Notes" field is collected on register and edit but never stored
- **Class:** C
- **Severity:** Medium
- **Location:** web `Website/Frontend/src/dashboard/assets/components/registerNewAsset/RegisterNewAssetModal.tsx:32,84,111`, `.../registerNewAsset/StepTwo.tsx:39-40`, `Website/Frontend/src/dashboard/assets/pages/EditAsset.tsx:38,88` ↔ backend `Website/Backend/app/Http/Requests/Dashboard/Assets/StoreAssetRequest.php` / `UpdateAssetRequest.php` (no `notes` rule); there is no `notes` column in any `assets` migration
- **Problem:** The form shows a Notes textarea and sends `notes`. The key is absent from `rules()`, so `validated()` drops it, and the column does not exist.
- **Scenario:** A facility manager registers a chiller with the note "Under vendor warranty, call before servicing". The note is gone on the asset page and in exports.
- **Evidence:** `notes: z.string().optional()` (RegisterNewAssetModal:32) and `<Textarea ... {...register("notes")} />` (StepTwo:40). `grep notes` over the asset migrations returns nothing.
- **Fix:** Either add a `notes` column with a rule and return it in the resource, or remove the field from the UI.
- **Effort:** S

### FRM-09 Site Settings lets users edit "Zones" and "Buildings" counts that the backend drops
- **Class:** C (edit)
- **Severity:** Medium
- **Location:** web `Website/Frontend/src/dashboard/sites/pages/siteDetails/SiteSettings.tsx:71-72,86-87,398-412,137-138` ↔ backend `Website/Backend/app/Http/Requests/Dashboard/Sites/UpdateSiteRequest.php` (no `zones`/`building` rules)
- **Problem:** The settings form shows editable number inputs prefilled from `zones_count` and `building_count`, and submits them as `zones` and `building`. These are derived counts, and `UpdateSiteRequest` silently drops both keys.
- **Scenario:** A site manager changes "Buildings" from 2 to 5 and saves. The success toast appears, the page reloads, and the field reads 2 again.
- **Evidence:** `zones: site.zones_count || 0, building: site.building_count || 0` (:86-87) and `{...register("building", { valueAsNumber: true })}` (:411).
- **Fix:** Render the counts read-only with links to the Buildings and Zones tabs, and exclude them from the payload.
- **Effort:** S

### FRM-10 The site shown on screen is ignored on create for non-admins and honoured inconsistently on update
- **Class:** C (create + edit)
- **Severity:** Medium
- **Location:** web `Website/Frontend/src/dashboard/sites/components/Buildings_Floors/AddBuildungs.tsx:12,33`, `.../AddUnits.tsx:25,85`, `Website/Frontend/src/dashboard/sites/components/overview/SLAModal.tsx:106-110`, `Website/Frontend/src/dashboard/ppms/components/createPlan/PPMPlanForm.tsx:413-428` ↔ backend `Website/Backend/app/Traits/HandlesSiteScoping.php:64-84`, `Website/Backend/app/Http/Controllers/Dashboard/Units/UnitController.php:117,126-130`, `.../PpmPlans/PpmPlanController.php:173,235-250`, `.../Incidents/IncidentController.php:212-224`, `.../Checklists/ChecklistController.php:333-341`
- **Problem:** On create, the web sends the `site_id` of the page or picker. For every role except super admin and company admin, `setSiteIdForCreate()` replaces it with `current_site_id`, so buildings, zones, SLAs, PPM plans, work permits and assets are created at the user's current site. For units this produces a 422 ("Site does not match the selected building"). On update, corrective, asset, work-permit, building, unit, zone and SLA updates strip `site_id` for non-admins. PPM-plan, checklist and incident updates (and `company_id` on sites) store whatever the picker sends. The security side is covered by SEC-08.
- **Scenario:**
  - A site manager assigned to sites A and B, with A as current, opens site B's "Buildings & Floors" tab and adds "Tower 3". The building appears under site A.
  - Adding a unit to an existing B building fails with a confusing 422.
  - In the PPM plan form the manager picks site B and B's assets. The plan is saved at site A, linked to B's assets, and generates B work orders from an A plan.
- **Evidence:**
  ```php
  if (! $user->isCompanyAdmin()) { $data['site_id'] = $user->current_site_id; }   // HandlesSiteScoping:81-83
  ```
  ```ts
  mutate({ site_id: Number(site_id), ... })   // AddBuildungs.tsx:33 (site from URL)
  ```
- **Fix:** For creates, accept the requested `site_id` when `Gate::allows('access-site', $id)` and fall back to the current site only when none is sent. Strip or authorize `site_id`/`company_id` consistently in every update. In the UI, hide the site picker when it will be ignored.
- **Effort:** M

### FRM-11 User edit allows blanking email, first and last name
- **Class:** C (edit)
- **Severity:** Medium
- **Location:** web `Website/Frontend/src/dashboard/users/components/PersonalInformation.tsx:20,38,75,100-104`, `Website/Frontend/src/dashboard/users/pages/EditUser.tsx:50-64` ↔ backend `Website/Backend/app/Http/Requests/Dashboard/Users/UpdateUserRequest.php:39-42`, `Website/Backend/database/migrations/2014_10_12_000000_create_users_table.php:15`
- **Problem:** In edit mode every personal-info field gets `r = {}` (no rules), and the backend declares `first_name`, `last_name` and `email` as `sometimes|nullable`. A cleared email reaches the DB as NULL: `users.email` is NOT NULL, so the save fails with a 500. Cleared names are saved as NULL.
- **Scenario:** An admin clears a mistyped email intending to re-enter it and saves. They get a generic server error. If they clear the last name, the user appears nameless in technician pickers and notification e-mails.
- **Evidence:**
  ```ts
  const r = isEditMode ? {} : undefined;   // PersonalInformation.tsx:20
  ```
  ```php
  'email' => ['sometimes', 'nullable', 'email', Rule::unique('users')->ignore($userId)],   // :42
  ```
- **Fix:** Use `sometimes|required` for email, first_name and last_name on update, and keep the required rules in edit mode on the web.
- **Effort:** S

### FRM-12 Saving a work permit recreates all its tasks and wipes their work types
- **Class:** C (edit)
- **Severity:** Medium
- **Location:** web `Website/Frontend/src/dashboard/safety/components/createWorkPermit/WorkPermitForm.tsx:112-118,122-130,132-137` ↔ backend `Website/Backend/app/Services/WorkPermitService.php:140-183`, `Website/Backend/app/Http/Requests/Dashboard/WorkPermits/UpdateWorkPermitRequest.php` (`tasks.*.id`, `tasks.*.work_type`), `Website/Backend/app/Imports/WorkPermitTaskTemplateImport.php:129`
- **Problem:** The edit form's task list omits `id` and `work_type`. `syncTasksReplace` then soft-deletes every existing task and creates new rows with `work_type = null`. Task IDs churn on each save, and work types set by import or API are lost. The form has no work-type field at all.
- **Scenario:** HSE imports permit tasks with work types ("Hot work", "Working at heights"). Someone fixes a permit description on the web, and every task loses its work type. Soft-deleted copies pile up.
- **Evidence:**
  ```ts
  tasks: workPermit?.tasks?.map((t) => ({ name: t.name, description: t.description || "", required: t.required, order: t.order })) // :112-118
  ```
  ```php
  WorkPermitTask::query()->where('work_permit_id', $workPermit->id)->when($incomingIds !== [], ...)->delete(); // :151-154
  ```
- **Fix:** Carry `id` and `work_type` through the form, and add a work-type select. Make `tasks.*.work_type` use `Rule::in(WorkPermitWorkTypeEnum::all())` as the standalone task request already does.
- **Effort:** S

### FRM-13 Ticking a PPM task on mobile erases the task's notes
- **Class:** C (edit)
- **Severity:** Medium
- **Location:** mobile `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:149-153` ↔ web `Website/Frontend/src/dashboard/ppms/pages/CompletePPMTasks.tsx:75-84` ↔ backend `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/UpdateWorkOrderTaskRequest.php:17-23`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:322-336`
- **Problem:** `UpdateWorkOrderTaskRequest::rules()` has every rule commented out, so `validated()` is always empty. `updateTask` writes `'notes' => $data['notes'] ?? null` with `updateExistingPivot`, which overwrites any notes saved through the web `tasks/complete` form. Mobile can never add notes.
- **Scenario:** A supervisor notes on the web "Bearing noise — order part". The technician ticks the task on mobile, and the note disappears from the PPM.
- **Evidence:**
  ```php
  return [ // 'completed' => [...], // 'notes' => [...] ];                       // request :17-23
  'notes' => $data['notes'] ?? null, ... ->updateExistingPivot($taskId, $pivotData); // :327,332
  ```
- **Fix:** Restore `notes` as `nullable|string|max:1000`, and update `notes` only when the key is present.
- **Effort:** S

### FRM-14 PPM assignment accepts any user id, and corrective assignment doesn't check the site; the assignee is notified about a work order they can't open
- **Class:** G (+C)
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/AssignPpmWorkOrderRequest.php:22-27`, `Website/Backend/app/Http/Requests/Dashboard/OpenPpms/BulkOpenPpmRequest.php` (`assigned_to` = `exists:users,id`), `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/AssignCorrectiveWorkOrderRequest.php:29-74`, `Website/Backend/app/Services/WorkOrderService.php:146-157`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:51-56` ↔ web/mobile pickers (site-scoped `open-ppms/{id}/technicians`, mobile `remote_gateway.dart:214`)
- **Problem:** The PPM assign (single and bulk) validates only `exists:users,id`. There is no role, active-status, site or company check, unlike the corrective rule, which checks role, status and department. The corrective rule still has no site check. `assign()` always sends "Work order assigned" (push + DB). The recipient cannot see the work order: `my-assigned` is site-scoped and `show` calls `authorizeSiteAccessFor`.
- **Scenario:** A stale picker or a scripted bulk call assigns 50 PPMs to a suspended technician, or to a technician at another company. They get 50 pushes naming other tenants' WO numbers, and the work orders sit "Assigned" while nobody works them.
- **Evidence:**
  ```php
  'assigned_to' => ['required', 'integer', 'exists:users,id'],  // AssignPpmWorkOrderRequest
  event(new NotificationEvent(receiver: $receiver, ..., title: 'Work order assigned', ...)); // WorkOrderService:149
  ```
- **Fix:** Share one `AssignableTechnician` rule for every assign path (active, technician role, `hasAccessToSite($wo->site_id)`, department where relevant), and reuse it in the pickers' query.
- **Effort:** S

### FRM-15 Company admins receive daily and weekly KPI summaries for sibling sites they can't access
- **Class:** G
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Support/SiteNotificationRecipients.php:36-44`, `Website/Backend/app/Jobs/SendDailySummaryNotifications.php:43-49,104-113`, `Website/Backend/app/Jobs/SendWeeklyReportNotifications.php:43-49` ↔ visibility `Website/Backend/app/Support/HomeDashboardScope.php:43-80`, `Website/Backend/app/Models/User.php:307-333`
- **Problem:** Recipients include any ADMIN who is a member of any site in the same company. A company admin can see only their membership and current sites (dashboard scope, `access-site`). Supervisors also get site-wide KPIs across all departments, although their corrective visibility is department-scoped, and supervisors are locked to their current site on the dashboard.
- **Scenario:** A company admin assigned only to "Mall A" gets 6 daily e-mails and DB notifications with request counts and SLA compliance for "Hospital B", "Office C" and others. Their dashboard returns 403 for those sites, and tapping the notification fails too.
- **Evidence:**
  ```php
  $q2->where('current_site_id', $siteId)
     ->orWhereHas('assignedSites', fn ($s) => $s->where('sites.company_id', $companyId));   // :40-41
  ```
- **Fix:** Match admins with `hasAccessToSite($siteId)`: membership of that site or current site. Remove the company-wide clause. For supervisors, either scope the KPIs to their departments or leave them out of site-wide summaries.
- **Effort:** S

### FRM-16 New Open PPMs notify nobody; the `WorkOrderCreated` listener is dead and would target the wrong people if wired
- **Class:** G
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:234`, `Website/Backend/app/Services/WorkOrderService.php:39-78` (no callers of `create`), `Website/Backend/app/Providers/EventServiceProvider.php:33-35`, `Website/Backend/app/Listeners/SendWorkOrderCreatedSiteNotifications.php:28-37`
- **Problem:** Open PPMs are generated with `WorkOrder::create()`. Nothing calls `WorkOrderService::create`, the only place that fires `WorkOrderCreated`. Open PPMs have an assignment window (`assignment_expires_at`), after which assignment is refused, and nobody is told that new PPMs are waiting. If the BE-05 fix routes generation through the service, the listener would e-mail every supervisor, site manager and company-wide admin from `SiteNotificationRecipients`. That audience includes the sibling-site admins of FRM-15, ignores PPM permissions, and sends one e-mail per asset per plan.
- **Scenario:** The 01:00 cron creates 120 PPMs. Supervisors only find them on the list. Some assignment windows expire unassigned (`assignment_expired` on bulk assign).
- **Evidence:**
  ```php
  $workOrder = WorkOrder::create($data);   // GeneratePpmWorkOrders:234 — no event
  $receivers = SiteNotificationRecipients::queryForSite((int) $workOrder->site_id)->get(); // listener :28
  ```
- **Fix:** After each generator run, send one digest per site ("N PPMs need assignment before <date>") to users who hold `work_orders.assign` and can access the site. Delete or rescope `SendWorkOrderCreatedSiteNotifications`.
- **Effort:** M

### FRM-17 No notifications for any work-order step after assignment; requesters are never notified
- **Class:** G
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Services/CorrectiveWorkOrderService.php:247-310` (reassign-same), `:481-530` (complete → PENDING_REVIEW), `:562-625` (on hold), `:712-750` (close), `:807-841` (spare-parts request); `Website/Backend/app/Services/WorkOrderService.php:303-356,405-474` (PPM complete/hold) ↔ mobile `Mobile App/tameer_client/lib/features/notifications/notification_item_list.dart:103-106` (client deep link that is never used)
- **Problem:** The only work-order notifications are "created" (to supervisors and site managers) and "assigned" (to the technician). None of these are notified:
  - the supervisor when work reaches pending review;
  - the technician when work is sent back;
  - the previous technician on re-assignment (the assign endpoint overwrites `assigned_to` and notifies only the new one);
  - procurement when spare parts are requested (`companies.procurement_email` is stored but used nowhere);
  - the client who raised the request, at any point.

  Mobile has a client-specific route for `corrective_work_order` notifications that can never fire.
- **Scenario:**
  - A technician completes a job. The supervisor doesn't know until they open the list, and the SLA keeps running until close.
  - The supervisor rejects the job with remarks. The technician's phone stays silent.
  - The client who raised the leak never learns that it was put on hold or closed.
- **Evidence:** `grep NotificationEvent app/Services/CorrectiveWorkOrderService.php` → only `:161` (assign). `procurement_email` has no reads outside requests, resources, models and exports.
- **Fix:** Add events per transition. Recipients: pending review → supervisors of the WO's department and site; reassigned or rejected → the technician (old and new); on hold, closed → `created_by`/`reported_by`; spare-parts request → the procurement e-mail plus site supervisors. Reuse one recipient resolver that applies `CorrectiveWorkOrderDepartmentScope::canAccess`.
- **Effort:** M

### FRM-18 "New technician pending approval" goes to roles that can't activate users and misses the people who can
- **Class:** G
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Services/AuthService.php:353-355,386-431` ↔ `Website/Backend/app/Enums/PermissionEnum.php:417-480` (site manager: users view only), `:563-617` (supervisor: no `users.*`), `Website/Backend/app/Http/Controllers/Dashboard/Users/UserController.php:41,46-47`
- **Problem:** Recipients are active ADMIN, SITE_MANAGER and SUPERVISOR members of the site. Supervisors can't even open the user (`users.view_details`), and site managers can view the user but can't activate them (`users.activate`). Super admins are never included. Company admins are included only if they are members of that exact site, not through `current_site_id` as other recipient queries allow. Client-user sign-ups notify nobody.
- **Scenario:** A technician registers for a site whose only member leaders are a supervisor and a site manager. Both get e-mail and push "awaiting activation", but neither can activate. The company admin, who can, hears nothing, and the account waits indefinitely.
- **Evidence:**
  ```php
  $leaderRoles = [UserRoleEnum::ADMIN, UserRoleEnum::SITE_MANAGER, UserRoleEnum::SUPERVISOR];   // :403-407
  $this->middleware('permission:'.PermissionEnum::USERS_ACTIVATE)->only(['bulkActivate']);        // UserController:46
  ```
- **Fix:** Notify users who hold `users.activate` (`User::permission(...)`) and can access the site, for both technician and client sign-ups. Optionally send a courtesy notice to supervisors without the e-mail.
- **Effort:** S

### FRM-19 "SLA breach alerts" setting is offered but nothing sends SLA breach notifications
- **Class:** G
- **Severity:** Medium
- **Location:** web `Website/Frontend/src/dashboard/settings/components/NotificationSettings.tsx:14,100` ↔ backend `Website/Backend/app/Support/NotificationSettings.php:7`, `Website/Backend/app/Listeners/NotificationListener.php:80-85`, `Website/Backend/app/Console/Kernel.php:15-21`
- **Problem:** `KIND_SLA_BREACH` is only read in the listener's kind switch. No job, command or service ever dispatches a `NotificationEvent` with that kind or about SLA breaches. The scheduler runs only PPM generation and the daily and weekly summaries.
- **Scenario:** An admin enables "SLA breach alerts" expecting to hear when an emergency request passes its response target. No alert ever arrives, and breaches show up only as dashboard counts.
- **Evidence:** `grep -rn "KIND_SLA_BREACH\|sla_breach" app` → only `NotificationSettings.php`, `NotificationListener.php:81` and validation rules.
- **Fix:** Add a scheduled job, every 5–15 minutes, that finds work orders crossing `target_response_at` or `target_resolution_at`. Notify the assignee and the department supervisors with `kind: KIND_SLA_BREACH`, and record that each alert was sent so it isn't repeated. Until then, hide the toggle.
- **Effort:** M

### FRM-20 Activating users: bulk activation silently replaces the password the user chose; single activation keeps it
- **Class:** G
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Services/UserService.php:460-499` (bulk), `:287-305` (single via `updateStatus` → `updateUser`), `Website/Backend/app/Http/Controllers/Dashboard/Users/UserController.php:608-631`, `Website/Backend/app/Services/AuthService.php:363-374` (register welcome: "you will be notified once activated")
- **Problem:** The same "activate" outcome sends two different messages:
  - **Single activation** (`PATCH users/{id}/status`) sends "Your account status was activated" and keeps the password the user registered with.
  - **Bulk activation** generates a random password, overwrites the self-chosen one, and e-mails the plaintext (SEC-17). It sends no `NotificationEvent`, so nothing appears in-app.
- **Scenario:** Ten technicians register on mobile and an admin bulk-activates them. Each tries their own password and fails. The new password is in an e-mail some of them never open, so support gets the calls.
- **Evidence:**
  ```php
  $user->forceFill(['password' => Hash::make($plainPassword), 'status' => UserStatusEnum::ACTIVE])->save(); // :492-495
  Mail::to($user->email)->queue(new AccountActivatedMail($user, $plainPassword, $loginUrl));              // :499
  ```
- **Fix:** Rotate the password only for accounts created without one (admin-created, never logged in). For self-registered users, send the same "account activated" notification as the single path.
- **Effort:** S

### FRM-21 Every web import accepts `.csv`; every backend import accepts only xlsx/xls
- **Class:** C
- **Severity:** Low
- **Location:** web `Website/Frontend/src/core/components/ui/import/BaseImportDialog.tsx:74` (default `.xlsx,.xls,.csv`, used by buildings/floors/units `Buildings_Floors/ImportAndExportButtons.tsx`, `ppms/components/ImportMaintenanceTasksModal.tsx`, `ppms/components/ImportPpmChecklistsModal.tsx`), `Website/Frontend/src/dashboard/sites/components/ImportSitesModal.tsx:166`, `.../assets/components/ImportAssetsModal.tsx:173`, `.../ppms/components/ImportPpmPlansModal.tsx:173` ↔ backend `Website/Backend/app/Http/Requests/Dashboard/*/Import*Request.php:20` (all 11 use `mimes:xlsx,xls`)
- **Problem:** The given example (work permits, incidents) applies to all imports: sites, buildings, floors, units, assets, PPM plans, checklists and maintenance tasks too.
- **Scenario:** A user exports a CSV from another CAFM, uploads it as assets, and gets "The file must be an Excel file" only after upload.
- **Evidence:** `accept = ".xlsx,.xls,.csv",` (BaseImportDialog:74) vs `'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240']`.
- **Fix:** Change the default `accept` to `.xlsx,.xls`, or add `csv` to the backend after checking that PhpSpreadsheet reads the CSV template.
- **Effort:** S

### FRM-22 Incident notifications: imports send one push per row, and taps lead nowhere
- **Class:** G
- **Severity:** Low
- **Location:** backend `Website/Backend/app/Imports/IncidentTemplateImport.php:81`, `Website/Backend/app/Services/IncidentService.php:53,72-131`, `Website/Backend/app/Listeners/NotificationListener.php:274-279` ↔ mobile `Mobile App/tameer_client/lib/features/notifications/notification_item_list.dart:101-115`
- **Problem:**
  - Each imported row calls `IncidentService::create`, so a 300-row historical import sends 300 "New incident reported" pushes to every supervisor and site manager.
  - The reference kind for `Incident` falls through to `other`, so no client can open the incident from the notification.
  - Company admins, who have `incidents.view_details` and are the HSE escalation point, are never included.
- **Scenario:** HSE back-loads last year's incident log, and every supervisor's phone buzzes 300 times with old incidents they can't tap into.
- **Evidence:** `$incident = $this->incidentService->create($validator->validated());` (import :81). `default => NotificationReferenceKindEnum::OTHER` (listener :278).
- **Fix:** Add `notify: false` for imports, and send one summary at batch completion. Add an `incident` reference kind and a route to it on both clients. Include admins who can access the site.
- **Effort:** S

### FRM-23 Mobile notification taps route Open PPM notifications to the QR scanner and drop every other kind
- **Class:** G
- **Severity:** Low
- **Location:** mobile `Mobile App/tameer_client/lib/features/notifications/notification_item_list.dart:101-115` ↔ backend `Website/Backend/app/Listeners/NotificationListener.php:258-279`
- **Problem:** `open_ppm_work_order` matches `contains("work_order")` and pushes `ScanSplashRoute`; the detail route is commented out. `asset`, `site`, `user` and `other` (incidents, pending technicians, summaries) do nothing. MOB-09 covers system-tray push taps; this is the in-app list.
- **Scenario:** A technician taps "Work order assigned" for a PPM and the camera opens instead of the PPM's checklist.
- **Evidence:** `// context.router.push( OrderDetailsRoute(orderId: ..., workType: 1)); context.router.push( const ScanSplashRoute());`
- **Fix:** Route `open_ppm_work_order` to `OrderDetailsRoute(workType: 1)`, and add routes for incident and user kinds, or mark them as non-navigable.
- **Effort:** S

### FRM-24 Fields required on one client but not the other or the backend
- **Class:** C
- **Severity:** Low
- **Location (examples):**
  - Department: web `Website/Frontend/src/dashboard/users/components/CompanyAndSiteAssignment.tsx:273-345` (optional for every role), mobile `Mobile App/tameer_client/lib/domain/entities/auth/signup_dto.dart:6-28` (not collected) ↔ backend `Website/Backend/app/Support/CorrectiveWorkOrderDepartmentScope.php:23-28`, `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/AssignCorrectiveWorkOrderRequest.php:69`.
  - User phone: web `Website/Frontend/src/dashboard/users/components/PersonalInformation.tsx:125` (required) ↔ mobile sign-up (optional) ↔ backend nullable.
  - Site address, city, country, manager and working hours: web `AddSiteForm.tsx:37-66`, `EditSite.tsx:41-68` (required) ↔ `StoreSiteRequest`/`UpdateSiteRequest` (nullable; sites created by import may lack them).
  - Asset manufacturer and location: web `EditAsset.tsx:33-35` (required) ↔ `StoreAssetRequest.php:36-44` (nullable).
  - Incident `occurred_at`: web `IncidentForm.tsx:507-531` (date and time required) ↔ mobile never sends it (`create_incident_page.dart:396-400`) ↔ backend nullable. Incident `location`: mobile required ↔ backend nullable.
- **Problem:** Records created through the laxer path (mobile, import or API) can't be re-saved on the web without filling the stricter fields. Technicians and supervisors created or registered without a department are invisible to corrective workflows: a supervisor with no department sees zero correctives, and a technician with no department can't be assigned any departmental request.
- **Scenario:** A technician registers on mobile and is activated. They never appear in the "Assign technician" list, because nothing ever asked for their department. An incident reported on mobile can't be edited on the web until someone invents an occurrence date and time.
- **Fix:** For each field, decide the rule in the backend FormRequest and mirror it on both clients. Require a department for supervisor and technician roles on user create, on activation, or both.
- **Effort:** M

### FRM-25 Minor length and range mismatches
- **Class:** C
- **Severity:** Low
- **Location / problem:**
  - Site `qr_scan_radius_meters`: web `min(0)` (`EditSite.tsx:47`, `SiteSettings.tsx:70`) ↔ backend `min:1` (`UpdateSiteRequest.php:53`). Entering 0 → 422.
  - Mobile has no `maxLength` on request `sub_location`, incident `location` or sign-up `phone` (`add_request_page.dart:173-205`, `create_incident_page.dart`, `signup_page.dart:190-192`) ↔ backend max 255 / 500 / 20.
  - Web PPM task notes have no max ↔ `tasks.*.notes` max 1000 (`CompleteWorkOrderTasksRequest`).
  - Mobile incident severity 2 is labelled "Major" (`lib/core/utils/enums.dart:121`) ↔ backend "Moderate" (`IncidentSeverityEnum.php:36`).
  - Nested `tasks.*.work_type` in `StoreWorkPermitRequest`/`UpdateWorkPermitRequest` is any integer ↔ the standalone task request uses `Rule::in(WorkPermitWorkTypeEnum::all())`.
  - Web incident create falls back to `reported_by_id: userData?.id || 1` (`IncidentForm.tsx:249-251`). If the profile isn't loaded, the incident is attributed to user #1.
- **Scenario:** A user pastes a 30-character phone number with extension on mobile sign-up, and registration fails with an opaque error.
- **Fix:** Mirror backend limits on the clients. Derive `reported_by_id` on the server.
- **Effort:** S

### FRM-26 `corrective_requests.change_priority` is never enforced; client users can change priority via update
- **Class:** C (edit)
- **Severity:** Low
- **Location:** backend `Website/Backend/app/Enums/PermissionEnum.php:90` (defined; granted to admin, site manager and supervisor only), `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/UpdateCorrectiveWorkOrderRequest.php` (`priority` sometimes), `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:46,203-228`
- **Problem:** No code checks `CORRECTIVE_CHANGE_PRIORITY`. `client_user` holds `corrective_requests.edit` and can PUT `priority: 1` (Emergency) before assignment, which re-tiers the SLA. No client has an edit form today, so this is API-only. Store also accepts any integer priority (reference case), while update uses `Rule::in`.
- **Scenario:** A client escalates every request they raise to Emergency through the API, pushing others down the queue.
- **Fix:** In `update`, drop `priority` (or return 403) unless the user `can(CORRECTIVE_CHANGE_PRIORITY)`. Recompute SLA targets when priority changes.
- **Effort:** S

## Needs confirmation

- **Seeded vs live role permissions (FRM-01, FRM-02, FRM-18).** Severity assumes `RolePermissionSeeder` reflects production. If ops granted `work_orders.edit` to technicians or `departments.view_list` to clients by hand, FRM-01/02 drop to Medium. DB-10 notes that re-running the seeder would remove such grants again.
- **Web client-user department dropdown.** A 403 from `GET departments` probably fires the global error toast on the web create page as well. The interceptor path was not traced.
- **Supervisor flows on mobile for corrective assign** go through the PPM-only endpoint (API-01), so corrective assignments from mobile never reach `AssignCorrectiveWorkOrderRequest` or its notification. Not re-reported.
- **Notifications aren't re-checked after visibility changes.** A supervisor moved to another department, or removed from a site, keeps their old notifications, which then 403 on tap. `NotificationService::listForUser` (`app/Services/NotificationService.php:25-50`) filters only by user. Probably acceptable; confirm the intended product behaviour.
- **Super admins can subscribe to any user's private notification channel** (`Website/Backend/routes/channels.php:28-30`). Confirm this is intended (support or debugging) rather than an oversight.
- **Company `admin_id`** (`StoreCompanyRequest`/`UpdateCompanyRequest`): `exists:users,id` only. It is unclear whether this designates a notification recipient or grants anything; no consumer was found.

## Already reported elsewhere (not counted above)

| Topic | Existing ID |
|---|---|
| Public `/auth/register` accepts any role incl. `super_admin` (mobile offers only technician/client) | SEC-06, API-20 |
| Mobile delete-account uses POST; route is DELETE | MOB-04, API-03 |
| Mobile supervisors assign correctives through the PPM-only endpoint | API-01 |
| Mobile incident "type" sends a classification id | API-04 |
| Mobile e-mail regex rejects TLDs longer than 4 characters (same regex in sign-up, `signup_page.dart:297-305`) | MOB-32 |
| Unauthenticated `GET /api/v1/test-notification-mail` e-mails and pushes `User::first()` | SEC-16, BE-02, API-21 |
| Notification text hard-coded in English (`en` copied into `ar`, push and e-mail always `en`); daily/weekly HTML flattened into the generic e-mail | BE-19 |
| PPM generator bypasses `WorkOrderService` (no history, log or event) | BE-05 (FRM-16 adds the recipient-scope problem) |
| Cross-tenant `site_id`/`company_id` on create, update and import | SEC-08 (FRM-10 covers the same-tenant data-integrity side) |
| Server 422 messages not mapped to fields (web); 422 shown as "unauthorized" (mobile) | FE-09, MOB-03 |
| `ImportCompaniesModal` targets non-existent `companies/import` and `companies/template` | API-22 |
