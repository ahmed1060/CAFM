# Sweep — Backend data integrity (optional, unscoped and stale fields)

## Summary

I swept every FormRequest (86), every controller, service, support helper, listener, scheduled job and console command in `Website/Backend` for four bug classes, leaving out the corrective work-order findings already reported (WO-02/04/09, SEC-02/03/08). The classes are optional fields that later drive behaviour (B), foreign IDs that aren't checked (E), updates that don't re-derive dependent data (F), and global data editable by tenants (H).

I left out items another review already covers and point to them instead: SEC-06 (self-chosen role at registration), SEC-12 (company admins edit their own quotas), SEC-03 (global catalogues have no permission middleware), BE-05 (PPM generator `created_by`, no event, lost work orders), DB-04 (site soft-delete doesn't propagate) and DB-09 (`syncRelations([])` is a no-op on PPM plans).

**Counts:** Critical 1 · High 8 · Medium 11 · Low 5 (25 findings).

**Main themes:**
1. **Empty scope fails open.** A company admin with no site memberships (reachable by normal onboarding) gets *no* filter in 12 list endpoints, so they see every tenant's data (INT-01).
2. **NULL silently means "nobody".** Each of these quietly drops a record out of view or out of the workflow:
   - Incidents with no site are invisible and nobody is notified (INT-04).
   - An Active PPM plan with no `next_due` never runs (INT-05).
   - A user with no department sees nothing (INT-08).
   - A work order with no SLA row counts as "on time" (INT-10).
   - An uncategorised asset gets PPM work orders with zero tasks (INT-16).
3. **Cross-references are never checked against each other.** No request checks that a referenced row belongs to the same site or tenant, isn't soft-deleted, or is active. Examples: PPM plan → assets and checklists, Open PPM → assignee, zone → building, work-order task → work order. About 130 `exists:` rules on 14 tables, none with a `deleted_at`, `active` or `status` condition (INT-02, INT-06, INT-13, INT-14, INT-17).
4. **Updates never re-derive.** None of these changes propagates to the data that depends on it:
   - Plan frequency/start date, or plan site (INT-11)
   - Asset site or category (INT-12)
   - Building site (INT-13)
   - Site status (INT-07)
   - Site company (INT-19)
   - User role or site removal (INT-09)

   Site deactivation in particular is a stored flag that nothing reads (INT-07).
5. **The global category tree has no integrity checks.** A parent cycle, which any authenticated user can create, crashes the nightly PPM generator for all tenants (INT-03).

## Findings

### INT-01 Company admin with no site membership gets unscoped, all-tenant lists; admins never gain new sites
- **Class:** B (user level)
- **Severity:** Critical
- **Location:**
  - `Website/Backend/app/Traits/HandlesSiteScoping.php:38-48` (fail-open branch)
  - `Website/Backend/app/Services/UserService.php:66-72,111-113` (admin created for a company with no sites gets no memberships)
  - `Website/Backend/app/Services/SiteService.php:30-47` + `Website/Backend/app/Http/Controllers/Dashboard/Sites/SiteController.php:406-408` (new sites never attach the company's admins)
  - `Website/Backend/app/Http/Middleware/EnsureCurrentSiteSet.php:27-29` and `Website/Backend/app/Services/AuthService.php:67-68` (admins skip site checks)
  - Affected lists: `getSiteScopeCallback`/`mergeWithSiteScopeCallback` in 12 controllers (Assets, Buildings, Checklists, Incidents, OpenPpms, PpmPlans, SiteServiceSla, Units, CorrectiveWorkOrders, WorkOrders, WorkPermits, Zones)
  - Also `Website/Backend/app/Http/Controllers/Dashboard/PpmPlans/PpmPlanController.php:447-450`: `ppm-plans/stats` is *never* company-scoped for company admins.
- **Problem:** For company admins the site scope filters by `getAllowedSiteIds()` (memberships plus `current_site_id`). When that list is empty *and* `current_site_id` is NULL, neither branch applies and the query runs with no filter. That state is the normal result of creating an admin for a company that has no sites yet. Sites created later, including ones the admin creates, are never added to any admin's memberships, so the admin stays at zero sites. Other scopes (users index, `HomeDashboardScope`, mobile) handle `[]` by returning empty. Only this trait fails open.
- **Scenario:**
  1. A super admin onboards "Company C" and creates its admin (role `admin`, `company_id=C`). C has no sites yet, so no memberships are written and `current_site_id` stays NULL.
  2. The admin logs in. The login site check is skipped for admins.
  3. `GET /assets`, `/incidents`, `/ppm-plans`, `/work-permits`, `/buildings`, `/checklists`, `/open-ppms` and so on return every company's records.
  4. The admin then creates C's first site. It is not added to their memberships, so they get 403 on it while still seeing everyone else's data.
- **Evidence:**
  ```php
  if ($user->isCompanyAdmin()) {
      $allowedSiteIds = $user->getAllowedSiteIds();
      if (is_array($allowedSiteIds) && $allowedSiteIds !== []) { $query->whereIn('site_id', $allowedSiteIds); }
      elseif ($user->current_site_id !== null) { $query->where('site_id', $user->current_site_id); }
      return;            // [] + NULL current site => no filter at all
  }
  // UserService::createUser: if ($roleName === ADMIN && $companyId) { $siteIds = Site::where('company_id',$companyId)->pluck('id') } // [] for a new company
  ```
- **Fix:**
  - Fail closed: when the list is `[]` and there is no current site, apply `whereRaw('0=1')`.
  - Store `users.company_id` for admins and scope admins by `sites.company_id` rather than memberships. Alternatively, in `SiteService::create`, attach every admin of `company_id` to the new site.
  - Scope `ppm-plans/stats` like the index.
  - Add a regression test: an admin with zero sites lists nothing.
- **Effort:** S (fail-closed) / M (company-based admin scoping)

### INT-02 PPM plans accept assets and checklists from any site or company; the scheduler then creates work orders in the asset's site
- **Class:** E
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/PpmPlans/StorePpmPlanRequest.php:43-48`
  - `Website/Backend/app/Http/Requests/Dashboard/PpmPlans/UpdatePpmPlanRequest.php:51-56`
  - `Website/Backend/app/Http/Controllers/Dashboard/PpmPlans/PpmPlanController.php:173-192,252-276`
  - `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:201,215` (WO `site_id` = asset's site)
  - `Website/Backend/app/Support/AssetCategoryHierarchy.php:73-77,88-90` (no site filter when the plan's `site_id` is NULL)
  - `Website/Backend/app/Imports/PpmPlanTemplateImport.php:112-130` (checklist IDs not site-filtered)
- **Problem:**
  - `asset_ids.*` and `checklist_ids.*` are bare `exists:` rules. Nothing compares `asset.site_id` or `checklist.site_id` with `plan.site_id` (work permits do have this check: `WorkPermitController::assertAssetsBelongToWorkPermitSite`).
  - The generator takes the work order's site from the asset, not the plan.
  - A plan with NULL `site_id` is allowed for super admins (and for INT-01 admins). Deriving its assets from checklist categories then matches every tenant's assets in that category.
- **Scenario:**
  - A site manager of company A creates a plan with `asset_ids:[<B's chiller ids>]`. At 01:00 the scheduler opens PPM work orders inside company B's site, titled with A's plan, and B's technicians see them in Open PPMs.
  - Plan details (`show`) also load B's assets with their site and A's checklists with their tasks.
  - A super admin who forgets `site_id` on a plan whose checklist is "HVAC" attaches every HVAC asset on the platform. Every company then gets nightly PPM work orders.
- **Evidence:**
  ```php
  'asset_ids.*' => ['integer', 'exists:assets,id'],          // StorePpmPlanRequest:46
  'checklist_ids.*' => ['integer', 'exists:ppm_checklists,id'],
  $this->ppmPlanService->syncRelations($plan, 'assets', $assetIds);   // PpmPlanController:186, no site check
  'site_id' => $location['site_id'],   // GeneratePpmWorkOrders:215, from $asset->site_id
  ```
- **Fix:**
  - Make `site_id` required for every role.
  - Validate with `Rule::exists('assets','id')->where('site_id',$planSiteId)->whereNull('deleted_at')`, and the same for `ppm_checklists`, allowing NULL-site global checklists if intended.
  - In the generator, skip (and log) any asset where `asset.site_id !== plan.site_id`.
- **Effort:** S

### INT-03 Asset-category tree: a parent cycle crashes the nightly PPM run for all tenants; deletes have no usage check
- **Class:** E / F (H consequence; the missing permission is SEC-03)
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/AssetCategories/UpdateAssetCategoryRequest.php:27-28`
  - `Website/Backend/app/Support/AssetCategoryHierarchy.php:17-30`
  - `Website/Backend/app/Services/AssetCategoryService.php:26-33`
  - `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:179-192`
  - `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:182,259,412-414`
  - `Website/Backend/app/Services/WorkPermitService.php:122`
- **Problem:**
  - `parent_id` may be set to the category itself or to one of its descendants, and `level` can change independently of the parent.
  - `categoryIdsWithDescendants()` (and the delete recursion) has no visited set. A cycle therefore recurses until PHP runs out of memory, which is a fatal error that `catch (Throwable)` around each asset does not catch. The scheduled `ppm:generate-work-orders` command dies, and every plan after the first one touching that category is skipped, for every tenant, every night.
  - Deleting a category has no usage check. The recursive soft-delete leaves `assets.category_id`/`checklists.category_id` pointing at trashed rows. `categoryIdsWithDescendants` ignores trashed children, so other tenants' checklists stop matching their assets: PPM work orders get no tasks and work-permit asset sets shrink on the next edit.
- **Scenario:** Any user (no middleware, SEC-03) sends `PUT /asset-categories/5 {"parent_id":5}` on the "HVAC" top category. The following happen:
  - The next night's PPM generation crashes on the first plan whose checklist targets HVAC. Later plans are never processed and their `next_due` never advances.
  - Creating or editing an HVAC work permit returns a 500.
  - Filtering assets by HVAC returns a 500.
- **Evidence:**
  ```php
  'parent_id' => ['nullable', 'integer', 'exists:asset_categories,id'],   // Update: may equal own id
  public static function categoryIdsWithDescendants(int $categoryId): array {
      $ids = [$categoryId];
      $children = AssetCategory::query()->where('parent_id', $categoryId)->pluck('id');
      foreach ($children as $childId) { $ids = array_merge($ids, self::categoryIdsWithDescendants((int) $childId)); }
  ```
- **Fix:**
  - Reject `parent_id` equal to the category itself or any of its descendants, and require `level = parent.level + 1`.
  - Add a visited set or depth cap to both recursions. Better, add a `path`/closure column.
  - Block deleting a category that is still referenced by assets, checklists or work permits, or reassign those references.
- **Effort:** S

### INT-04 Incidents with no site are invisible to everyone but super admins, and nobody is notified
- **Class:** B
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Http/Controllers/Dashboard/Incidents/IncidentController.php:104-125` (store: `site_id` optional, never defaulted), `:139-165` (storeMobile: `current_site_id`, which is NULL for admins who skip `current.site`), `:280-296` (import passes `site_id` = null)
  - `Website/Backend/app/Imports/IncidentTemplateImport.php:66`
  - `Website/Backend/app/Http/Requests/Dashboard/Incidents/UpdateIncidentRequest.php:44` (an update can set the site to NULL)
  - `Website/Backend/app/Services/IncidentService.php:74-78`
  - Frontend `Website/Frontend/src/dashboard/safety/components/ImportIncidentsModal.tsx:86-90` (sends `site_id` only if one is selected)
- **Problem:** `site_id` is nullable on store, update and import, and only the web form requires it. A NULL site does two things:
  - `notifySiteSupervisors()` returns early, so no supervisor or site manager is notified.
  - Every site-scoped list, stats and export filters by `site_id IN (...)`, so the incident disappears for all roles except super admin.

  The cross-tenant `site_id` trust is SEC-08; this finding is about the NULL case.
- **Scenario:** A site manager imports 40 safety incidents from the Incidents page without picking a site in the modal. The import reports "40 created", but the list is empty, the "critical" counter doesn't move and no supervisor gets an alert. A critical incident created through the API by an integration with no `site_id` likewise reaches nobody.
- **Evidence:**
  ```php
  'site_id' => ['nullable', 'integer', 'exists:sites,id'],            // Store/Update/ImportIncidentsRequest
  $data['site_id'] = $data['site_id'] ?? $options['site_id'] ?? null;   // IncidentTemplateImport:66
  private function notifySiteSupervisors(Incident $incident): void {
      $siteId = $incident->site_id; if (! $siteId) { return; }          // IncidentService:74-78
  ```
- **Fix:**
  - Make `site_id` required. Resolve it with `setSiteIdForCreate()` and the import's `current_site_id` fallback, as other imports do.
  - Forbid NULL on update.
  - Backfill or flag existing incidents with a NULL site.
- **Effort:** S

### INT-05 An Active PPM plan with no `next_due` is never scheduled and never shows as overdue
- **Class:** B
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Imports/PpmPlanTemplateImport.php:240,246-251,432-433`
  - `Website/Backend/app/Http/Requests/Dashboard/PpmPlans/StorePpmPlanRequest.php:34-36`
  - `Website/Backend/app/Services/PpmPlanService.php:68-87`
  - `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:61-64`
  - `Website/Backend/app/Http/Controllers/Dashboard/PpmPlans/PpmPlanController.php:470-478`
- **Problem:** `start_date` and `next_due` are both optional while `status` may be ACTIVE. With both empty, or an unparsable "Start Date" cell in the import (`parseDate` returns null), the plan is stored ACTIVE with `next_due = NULL`. The generator only selects `whereNotNull('next_due')`, and the overdue and due-this-week counters compare `next_due`. The plan therefore looks active but never produces a work order and never appears overdue. The web form requires the date; the import and the API don't.
- **Scenario:** A facility manager bulk-imports 300 plans. A few rows have the date typed as text ("1st March"). Those plans show "Active" and nothing ever gets maintained. Nothing in the UI reveals it.
- **Evidence:**
  ```php
  $nextDue = $startDate;                                   // null when the cell is blank/unparsable
  if ($startDate !== null && $frequency !== null) { $nextDue = ...calculateNextDueFromStartDate(...); }
  'start_date' => ['nullable', 'date'], 'next_due' => ['nullable', 'date'],   // import rules
  ->where('status', PpmPlanStatusEnum::ACTIVE)->whereNotNull('next_due')   // generator
  ```
- **Fix:**
  - Require `start_date` (or `next_due`) whenever `status = ACTIVE`, in the request rules and import rules (`required_if:status,1`).
  - In the import, report unparsable dates as row errors.
  - Add a health check that lists ACTIVE plans with a NULL `next_due`.
- **Effort:** S

### INT-06 Open PPM assignment accepts any user ID (any role, status, site or company); corrective assignment doesn't check site membership
- **Class:** E
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/AssignPpmWorkOrderRequest.php:25`
  - `Website/Backend/app/Http/Requests/Dashboard/OpenPpms/BulkOpenPpmRequest.php:24-29`
  - `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:399-426`
  - `Website/Backend/app/Services/WorkOrderService.php:110-163,722-764`
  - Compare: `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/AssignCorrectiveWorkOrderRequest.php:45-74` (checks status, role and department, but not site)
- **Problem:** Single and bulk Open PPM assignment validate only `exists:users,id`. A soft-deleted user passes too, because `exists` ignores `deleted_at`. `assign()` writes `assigned_to` and status ASSIGNED, then notifies via `User::find()`, which returns null for a trashed user, so nobody is notified. Corrective assignment checks role, status and department, but departments are global (WO-06), so a technician from another company in the same department is accepted.
- **Scenario:**
  - A supervisor bulk-assigns 80 Open PPMs and picks the wrong ID: a client user, a suspended technician, or a technician of another company. The work orders become ASSIGNED and drop off the unassigned queue, but nobody who can work them is notified or sees them in "my assigned" (that list is site-scoped). They then expire.
  - Assigning to a deleted user's ID silently "succeeds".
- **Evidence:**
  ```php
  'assigned_to' => ['required', 'integer', 'exists:users,id'],         // AssignPpmWorkOrderRequest:25
  $this->assign($workOrder, (int) $assignedTo, $actorId);               // WorkOrderService:764, no eligibility check
  $receiver = User::find($assignedToUserId);                            // :145 null for trashed -> silent
  ```
- **Fix:** Add one shared `AssignableTechnicianRule`:
  - an ACTIVE, non-deleted technician
  - a member of `work_order.site_id`
  - in the work order's department when it has one

  Use it for corrective assign, PPM assign and bulk assign, and reuse `CorrectiveAssignableTechnicians::query()` as the source of truth.
- **Effort:** S

### INT-07 Site deactivation (`INACTIVE`) is stored but nothing enforces it
- **Class:** E (state flag ignored) / F
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Http/Controllers/Dashboard/Sites/SiteController.php:494` (sets INACTIVE)
  - `Website/Backend/app/Http/Middleware/EnsureCurrentSiteSet.php:39-46` and `Website/Backend/app/Services/AuthService.php:78-85` (block only PENDING_ONBOARDING)
  - `Website/Backend/app/Http/Requests/Website/Auth/UpdateCurrentSiteRequest.php:31`
  - `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:61-65,305-324`
  - `Website/Backend/app/Jobs/SendDailySummaryNotifications.php:30-33`
  - About 40 `exists:sites,id` rules
  - Deleted sites are covered by DB-04/BE-20.
- **Problem:** `PATCH sites/{id}/deactivate` only flips `status`. No query anywhere filters out `SiteStatusEnum::INACTIVE`:
  - Users of the site can still log in and pass `current.site`. The 403 message even reads "assigned site is currently inactive", but it fires only for PENDING_ONBOARDING.
  - Users can switch to the site and create assets, work orders and incidents there.
  - The scheduler keeps generating PPM work orders for it.
  - Daily and weekly summaries keep going out.
- **Scenario:** A company ends a contract and deactivates "Mall East". Staff keep raising requests there, the nightly job keeps creating PPM work orders, and the site still appears in analytics and in summary emails.
- **Evidence:**
  ```php
  $site->update(['status' => SiteStatusEnum::INACTIVE]);                       // deactivate
  $pendingOnboarding = $site && (int) $site->status === SiteStatusEnum::PENDING_ONBOARDING;
  if (! $site || ($pendingOnboarding && ! $siteManager)) { return 403 'currently inactive' }  // INACTIVE passes
  ```
- **Fix:**
  - Define what INACTIVE means and enforce it in one place: an `operational()` scope on `Site` used by the middleware, login, current-site switching, `setSiteIdForCreate` and the generator (`whereHas('site', active)`).
  - Validate site references with `Rule::exists('sites','id')->whereNull('deleted_at')->where('status', ACTIVE)` where writes happen.
- **Effort:** M

### INT-08 Users can be created with no department, leaving admins and supervisors blind and technicians unassignable; clearing departments doesn't clear them
- **Class:** B (user level) / F
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/Users/StoreUserRequest.php:32-34,64-93` (no department rule for any role)
  - `Website/Backend/app/Support/CorrectiveWorkOrderDepartmentScope.php:23-27`
  - `Website/Backend/app/Support/CorrectiveAssignableTechnicians.php:51-56,60-72`
  - `Website/Backend/app/Services/UserService.php:379-392` with `Website/Backend/app/Repositories/BaseRepository.php:415-417`
  - `Website/Backend/app/Http/Requests/Dashboard/Users/UpdateUserRequest.php:36-38`
- **Problem:**
  - Company admins and supervisors are department-scoped. With zero departments they see no correctives and no technicians, for corrective work orders and for Open PPM assignment alike (`0 = 1`).
  - A technician with zero departments never appears in an admin's or supervisor's technician list, so only site managers can assign them.
  - Creation allows all of these states.
  - `PUT /users/{id} {"department_ids":[]}` nulls the legacy `users.department_id`, but `syncRelations([])` is a no-op, so the `department_user` rows stay. The user keeps the departments the UI shows as removed (a new instance of the DB-09 pattern).
  - Soft-deleting a department drops it from `assignedDepartments`, which can leave a user with zero departments without any edit to that user.
- **Scenario:**
  - HR creates a new supervisor without picking a department, because the field isn't required. The supervisor's corrective list and assign dialog are permanently empty, with no message explaining why.
  - An admin "removes all departments" from a technician who has moved to another role. The technician still matches the old department in every assignment list and scope.
- **Evidence:**
  ```php
  'department_id' => ['nullable', ...], 'department_ids' => ['sometimes','nullable','array'],   // StoreUserRequest
  $departmentIds = $user->getAssignedDepartmentIds(); if ($departmentIds === []) { $query->whereRaw('0 = 1'); }
  if ($mustScopeByDepartment && $assignerDepartmentIds === []) { $query->whereRaw('0 = 1'); }
  if (is_array($ids) && count($ids) > 0) { $model->$relation()->sync($ids); }   // [] never detaches
  ```
- **Fix:**
  - Require at least one active department for the `admin`, `supervisor` and `technician` roles, on store and when the role changes.
  - Make `assignDepartments` call `sync($ids)` unconditionally.
  - Show an explicit "no department assigned" state in place of an empty list.
  - Block deleting a department that still has users or work orders.
- **Effort:** S

### INT-09 User lifecycle changes don't revalidate dependent state; removing a site can lock a multi-site user out
- **Class:** F
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Services/UserService.php:423-432` (`removeSite`), `:249-281` (role and site sync)
  - `Website/Backend/app/Services/AuthService.php:69-75`
  - `Website/Backend/app/Http/Requests/Dashboard/Users/UpdateUserRequest.php:76-78`
  - `Website/Backend/app/Http/Requests/Dashboard/Users/AssignSitesRequest.php` (rules)
  - `Website/Backend/app/Http/Controllers/Dashboard/Users/UserController.php:287-298,608-619` (delete, status)
- **Problem:**
  - `removeSite` sets `current_site_id = NULL` whenever the removed site was the current one, even if the user still has other memberships. `assignSites` deliberately avoids this ("left with null, which broke current.site middleware").
  - Login then returns `site_not_set` and the user can't sign in to pick another site.
  - Role changes are validated against `site_ids` only when both are sent. A supervisor with 3 sites switched to technician keeps all 3, and `assign-sites` has no per-role count rule at all.
  - Changing the role away from technician, suspending, deleting or removing a user from a site leaves their open work orders assigned to them. Nothing unassigns or flags those work orders.
- **Scenario:**
  - An admin removes "Site A" from a supervisor who also covers B and C. A was the supervisor's current site, so the next morning they can't log in.
  - A suspended technician still holds 25 ASSIGNED Open PPMs, which expire unworked because nobody else can see them as unassigned.
- **Evidence:**
  ```php
  $user->assignedSites()->detach($siteId);
  if ($user->current_site_id === $siteId) { $user->current_site_id = null; $user->save(); }   // other memberships ignored
  if ($user->current_site_id === null) { return [... 'login_reason' => 'site_not_set']; }       // AuthService:70-74
  if ($role === null || $siteIds === null) { return; }                                          // UpdateUserRequest:76
  ```
- **Fix:**
  - In `removeSite`, fall back to the first remaining membership, as `assignSites` does.
  - Validate per-role site and department rules against the *effective* role and sites after the merge, including in `assign-sites`.
  - On suspend, delete, a role change away from technician, or site removal, unassign that user's open work orders at the affected site (set them back to SUBMITTED with a history row) or block the change until they are reassigned.
- **Effort:** M

### INT-10 A missing SLA counts as "on time" in every report; `require_sla_configuration` is never enforced; a deleted SLA can't be recreated
- **Class:** B
- **Severity:** Medium (extends WO-05, which says such work orders "drop out of SLA reports"; they are in fact counted as compliant)
- **Location:**
  - Null targets: `Website/Backend/app/Services/WorkOrderService.php:681-690`, `Website/Backend/app/Services/CorrectiveWorkOrderService.php:754-763`
  - Reports treating NULL as OK:
    - `Website/Backend/app/Jobs/SendDailySummaryNotifications.php:141-146`
    - `Website/Backend/app/Http/Controllers/Mobile/Reports/MobileReportsController.php:260,402`
    - `Website/Backend/app/Http/Controllers/Mobile/Dashboard/MobileDashboardController.php:112`
    - `Website/Backend/app/Http/Controllers/Dashboard/Supervisor/SupervisorHomeController.php:421,558`
    - `Website/Backend/app/Http/Controllers/Dashboard/Reports/AnalyticsController.php:587`
  - Never overdue: `Website/Backend/app/Models/WorkOrder.php:220-224`
  - Flag only exported: `Website/Backend/app/Exports/CompanyExport.php:104`
  - Recreate failure: `Website/Backend/database/migrations/2026_02_12_090000_create_site_service_slas_table.php:27` + soft deletes, `Website/Backend/app/Http/Controllers/Dashboard/Sites/SiteServiceSlaController.php:45-53`
- **Problem:**
  - SLA rows are optional per (site, service_type, priority). When one is missing, targets stay NULL.
  - Seven KPI queries use `target_resolution_at IS NULL OR completed_at <= target`, so these work orders count as compliant and on time.
  - The company flag `require_sla_configuration` is stored but never read.
  - A deleted SLA row stays in the unique index. The duplicate pre-check ignores trashed rows, so recreating the same combination fails with a database error (500), which keeps the gap open.
- **Scenario:** A site has SLAs for Emergency and High only. Every Medium and Low request completes with "100% SLA compliance" in daily summaries, the mobile dashboard and analytics, even when it took 3 weeks. An admin who deletes and re-adds the Medium SLA to fix a typo gets a server error.
- **Evidence:**
  ```php
  $sla = SiteServiceSla::where(...)->first(); if (! $sla) { return; }          // targets stay NULL
  ->where(fn ($q) => $q->whereNull('target_resolution_at')->orWhereColumn('completed_at','<=','target_resolution_at'))  // counted compliant
  $table->unique(['site_id', 'service_type', 'priority'], 'site_service_slas_unique');   // includes trashed rows
  ```
- **Fix:**
  - Exclude NULL-target work orders from compliance denominators and show them as a separate "No SLA" bucket.
  - Enforce `require_sla_configuration` at work-order creation, or fall back to a company default SLA.
  - Restore or force-delete trashed SLA rows on re-create, or build the unique key over a `deleted_at`-aware generated column.
- **Effort:** S

### INT-11 Updating a PPM plan doesn't re-derive its schedule or asset scope
- **Class:** F
- **Severity:** Medium (the empty-array part is DB-09)
- **Location:**
  - `Website/Backend/app/Services/PpmPlanService.php:34-36` (`normalizeScheduleDates` runs only on create; there is no `update` override)
  - `Website/Backend/app/Http/Controllers/Dashboard/PpmPlans/PpmPlanController.php:252,258-276`
  - `Website/Backend/app/Http/Requests/Dashboard/PpmPlans/UpdatePpmPlanRequest.php:41,43-44,51`
- **Problem:**
  - Changing `frequency` or `start_date` leaves `next_due` alone, so the old cadence runs once more.
  - Admins can change `site_id`, or set it to NULL; the old site's assets and checklists stay linked. With NULL the plan disappears from every scoped list, and `getTechnicians` returns 400.
  - Assets derived from checklist categories are a one-time snapshot. Assets registered later in that category at that site never join the plan unless someone re-saves it with `asset_ids: []`.
- **Scenario:**
  - A planner changes a plan from Monthly to Weekly on the 2nd. The next work order still opens on the 1st of next month.
  - A new AHU registered under "HVAC" is never maintained by the "All HVAC – Quarterly" plan.
- **Evidence:**
  ```php
  public function create($data) { $data = $this->normalizeScheduleDates($data); ... }   // no update counterpart
  'site_id' => ['sometimes', 'nullable', 'integer', 'exists:sites,id'],                // UpdatePpmPlanRequest:51
  ```
- **Fix:**
  - Override `update()` to recompute `next_due` when `frequency` or `start_date` changes (unless the caller sends `next_due` explicitly).
  - Forbid a NULL `site_id`. On a site change, re-validate or re-derive assets and checklists.
  - Either re-derive category-based asset sets when assets are created or updated, or store the rule (category) rather than a snapshot.
- **Effort:** M

### INT-12 Moving an asset or changing its category doesn't propagate; editing a work permit wipes manually attached assets
- **Class:** F
- **Severity:** Medium
- **Location:**
  - `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:348-372`
  - `Website/Backend/app/Services/AssetService.php:74-91`
  - `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:215,412-414`
  - `Website/Backend/app/Services/WorkPermitService.php:94-107,116-130`
- **Problem:**
  - A company admin can change `asset.site_id`. Plan links (`asset_ppm_plan`), work-permit links and open work orders keep pointing at the old site context, and the plan in site A now generates work orders in site B (see INT-02).
  - A category change silently changes which checklists apply, so open PPM work orders keep the old tasks and new ones get different or no tasks.
  - Any work-permit update that carries `asset_category_id` (the edit form sends it) re-syncs assets from the category and drops assets added through `attach-assets`.
- **Scenario:**
  - An asset is relocated from Tower 1 to Tower 2 (a different site). Tower 1's plan keeps generating its PPMs, which land in Tower 2's queue under Tower 1's plan.
  - A safety officer attaches 3 extra assets to a hot-work permit, then fixes a typo in its name. The 3 assets disappear.
- **Evidence:**
  ```php
  $shouldResyncAssets = array_key_exists('asset_category_id', $data) || array_key_exists('site_id', $data);
  $workPermit->assets()->sync($query->pluck('id')->all());     // replaces manual attachments
  ```
- **Fix:**
  - On an asset site change, detach the asset from plans and permits of other sites (or block the change while links exist) and re-home or close its open work orders.
  - Re-sync permits only when the category or site value actually changes, and use `syncWithoutDetaching` for manual attachments, or store manual links separately.
- **Effort:** M

### INT-13 Location hierarchy isn't kept consistent: zones and units can point across sites, and a building move leaves stale copies
- **Class:** E / F
- **Severity:** Medium (WO-09 covers the corrective-request side only)
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/Zones/StoreZoneRequest.php:27-31` + `Website/Backend/app/Http/Controllers/Dashboard/Zones/ZoneController.php:40-52,75-95`
  - `Website/Backend/app/Support/LocationHierarchy.php:99-115` (site checked only via the floor)
  - `Website/Backend/app/Http/Controllers/Dashboard/Units/UnitController.php:155-185`
  - `Website/Backend/app/Http/Controllers/Dashboard/Buildings/BuildingController.php:171-193`
  - `Website/Backend/database/migrations/2026_05_17_100000_create_units_table.php:15-17` (denormalised `site_id`)
- **Problem:**
  - Creating a zone takes `site_id` from the current site and `building_id` from any site or company, with no check that they match. A zone update can change either independently.
  - A unit update by an admin may change only `site_id`; `validateUnitPlacement` compares site with building only when the unit has a floor.
  - Moving a building to another site doesn't update the `site_id` of its units and zones.
- **Scenario:**
  - Moving "Block C" to the new site leaves its 60 units listed (and used for work-order location filters) under the old site.
  - A zone created in site A against building 88 of company B shows B's building name in A's UI.
- **Evidence:**
  ```php
  'building_id' => ['required', 'integer', 'exists:buildings,id'],   // StoreZoneRequest: no site match
  if ($floorId) { ... if ($siteId) { /* site vs building */ } }       // LocationHierarchy: skipped when no floor
  ```
- **Fix:**
  - Derive `site_id` from the building for zones and units, and drop the client-supplied value.
  - On a building site change, update dependent units and zones in a transaction, or block the move while units or zones exist.
- **Effort:** S

### INT-14 Work-order task endpoints attach any maintenance task and edit closed work orders
- **Class:** E / F
- **Severity:** Medium
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/WorkOrders/CompleteWorkOrderTasksRequest.php:21`
  - `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:268-278` (`sync($syncData, false)`), `:330-335` (attach when missing), `:360-385` (uncomplete)
- **Problem:**
  - `maintenance_task_id` is validated only by `exists`. `completeTasks` and `updateTask` attach any task from any checklist (any tenant) to the work order, rather than rejecting tasks the work order doesn't already have.
  - No endpoint checks the work order's status. Tasks on a CLOSED PPM can be un-completed, leaving a closed work order with incomplete mandatory tasks in compliance views.
- **Scenario:** A mobile client bug sends task IDs from the wrong checklist. The work order now lists tasks from an unrelated (possibly foreign) checklist, and Open PPM completion requires finishing them too. Separately, a supervisor clicks "uncomplete" on a closed PPM, which corrupts the inspection record.
- **Evidence:**
  ```php
  'tasks.*.maintenance_task_id' => ['required', 'integer', 'exists:maintenance_tasks,id'],
  $workOrder->maintenanceTasks()->sync($syncData, false);   // attaches unknown tasks
  if ($updated === 0) { $workOrder->maintenanceTasks()->attach($taskId, $pivotData); }
  ```
- **Fix:**
  - Only update existing pivot rows; reject IDs not already attached to the work order (`whereIn` against the pivot).
  - Reject edits when the work order is CLOSED or PENDING_REVIEW.
- **Effort:** S

### INT-15 Checklist scope fields go stale on update, and checklists with no site are invisible
- **Class:** F / B / E
- **Severity:** Medium
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/Checklists/UpdateChecklistRequest.php:83-91` (exclusivity checked on input only; no "at least one" rule)
  - `Website/Backend/app/Http/Controllers/Dashboard/Checklists/ChecklistController.php:284-297,333-345`
  - `Website/Backend/app/Services/ChecklistService.php:26-48`
  - `Website/Backend/app/Support/AssetCategoryHierarchy.php:35-48`
  - `Website/Backend/app/Http/Controllers/Dashboard/Checklists/ChecklistController.php:125-135` (index scope)
- **Problem:**
  - Store sets `site_id` from the current site but accepts `asset_id` from any site, so `checklist.site_id` and `asset.site_id` can disagree.
  - On update, switching from asset to category without sending `asset_id: null` leaves the old `asset_id`. `checklistAppliesToAsset` then short-circuits on `asset_id` while `assetIdsForChecklists` adds the whole category. Plans derive the category's assets, but those work orders get no tasks.
  - An update can also clear both `category_id` and `asset_id`.
  - `applySiteId` never re-derives the site when the asset changes.
  - Checklists with a NULL `site_id` (created by a super admin with a category only) are filtered out for everyone else.
- **Scenario:** A planner retargets the checklist "Pump weekly" from pump P-1 to the category "Pumps". The plan picks up 12 pumps, but 11 of the generated work orders have zero tasks and can be closed with one photo (INT-16).
- **Fix:**
  - Treat `asset_id` and `category_id` as one discriminated field. On update, clear the other one server-side and require exactly one after merging with stored values.
  - Validate `asset.site_id = checklist.site_id`.
  - Define and implement the meaning of global (NULL-site) checklists, or require a site.
- **Effort:** S

### INT-16 PPM work orders for uncategorised assets have zero tasks and can be closed with one photo; derived location is arbitrary
- **Class:** B
- **Severity:** Medium (BE-05 covers `created_by`, the missing event and the lost work orders)
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/Assets/StoreAssetRequest.php:32-35` (category optional)
  - `Website/Backend/app/Support/AssetCategoryHierarchy.php:41-43`
  - `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:182,201,216-217,305-324`
  - `Website/Backend/app/Services/WorkOrderService.php:528-548`
- **Problem:**
  - An asset with no category, or whose category none of the plan's checklists cover, still gets a PPM work order with no tasks. The generator only warns on the console.
  - The completion check enforces tasks only `if ($tasks->isNotEmpty())`, so one photo closes the work order and updates `ppm_plan.last_completed`.
  - The work order's `building_id`/`floor_id` are the *first* building and floor of the site, not the asset's location, and `department_id` is always NULL.
- **Scenario:** A plan with explicit `asset_ids` includes 5 assets imported without a category. Every cycle produces 5 "PPM" work orders that technicians close with a photo. Compliance reports show 100% while no checklist was ever performed. Building-level reports attribute all of them to "Building 1".
- **Fix:**
  - Refuse to attach assets that no checklist of the plan covers, at plan save time.
  - In the generator, skip and log such assets, or require at least one task to complete.
  - Leave building and floor NULL rather than guessing, or add location fields to assets.
- **Effort:** S

### INT-17 About 130 `exists:` rules accept soft-deleted rows and ignore `active`/`status`
- **Class:** E
- **Severity:** Medium
- **Location:**
  - Counts by table:

    | Table | `exists:` rules |
    |---|---|
    | sites | 40 |
    | asset_categories | 20 |
    | users | 13 |
    | assets | 11 |
    | buildings | 10 |
    | departments | 7 |
    | companies | 6 |
    | ppm_checklists | 5 |
    | floors | 5 |
    | checklist_task_groups | 5 |
    | work_permits | 3 |
    | units | 2 |
    | maintenance_tasks | 2 |
    | work_permit_tasks | 1 |

    Every one of these tables uses SoftDeletes; only one rule in the codebase (permissions) uses `Rule::exists()->where(...)`.
  - Examples:
    - `Website/Backend/app/Http/Requests/Dashboard/Sites/AssignSiteManagerRequest.php:25-29` and `StoreSiteRequest.php:56`: `site_manager_id` may be any user (wrong role, suspended, another company, deleted). No membership is created, and the comment admits the role check is missing.
    - `Website/Backend/app/Http/Requests/Dashboard/Users/StoreUserRequest.php:32-34`: departments may be trashed or `active=false`. The legacy `users.department_id` then keeps a trashed department in `getAssignedDepartmentIds()` (`Website/Backend/app/Models/User.php:380-382`).
    - `Website/Backend/app/Http/Requests/Dashboard/Incidents/StoreIncidentRequest.php:36`: `reported_by_id` is any user.
    - `Website/Backend/app/Http/Requests/Dashboard/Assets/StoreAssetRequest.php:32-35`: a trashed category gives serial "UNKNOWN-…" (`Website/Backend/app/Services/AssetService.php:239-246`).
    - `Website/Backend/app/Http/Requests/Website/Auth/RegisterRequest.php:26`: any site, including INACTIVE, PENDING or trashed, although `GET auth/sites` offers only ACTIVE ones.
    - `Website/Backend/app/Http/Requests/Dashboard/Companies/UpdateCompanyRequest.php:26`: `admin_id` is any user.
- **Problem:** `exists:table,id` is a plain query with no `deleted_at IS NULL` condition, and no rule checks `departments.active`, `users.status`, `sites.status` or the user's role. Deleted and disabled rows are accepted and then render as NULL relations, because Eloquent hides trashed rows.
- **Scenario:** An admin assigns "Ahmed" as site manager from a stale list; he was suspended last week. The site shows no manager, and no one with the site-manager role is attached to it.
- **Fix:** Add a small rule factory, for example `ActiveExists::site()`, `::technician($siteId)`, `::department()`. It should apply `whereNull('deleted_at')` plus the state column and, where relevant, the tenant column (`site_id`/`company_id`). Replace the bare `exists:` rules incrementally, write paths first.
- **Effort:** M

### INT-18 Site notifications go to suspended and inactive users
- **Class:** E (state flag)
- **Severity:** Medium (SEC-07 covers tokens of suspended users, not notifications)
- **Location:**
  - `Website/Backend/app/Support/SiteNotificationRecipients.php:26-53`
  - Callers:
    - `Website/Backend/app/Listeners/SendCorrectiveWorkOrderCreatedNotifications.php:26`
    - `Website/Backend/app/Jobs/SendDailySummaryNotifications.php:43`
    - `Website/Backend/app/Jobs/SendWeeklyReportNotifications.php:43`
    - `Website/Backend/app/Listeners/SendWorkOrderCreatedSiteNotifications.php:28`
  - Compare `Website/Backend/app/Services/IncidentService.php:93`, which filters on ACTIVE.
- **Problem:** The recipient query filters by role and site but not by `users.status`. Inactive (pending) and suspended accounts receive work-order emails, push notifications and the daily and weekly KPI summaries with site data. The incident and registration notifiers do filter.
- **Scenario:** A supervisor is suspended pending investigation and keeps getting daily KPI emails and every new-request notification for the site.
- **Fix:** Add `->where('users.status', UserStatusEnum::ACTIVE)` (and `whereNull('deleted_at')`) inside `queryForSite`.
- **Effort:** S

### INT-19 Changing a site's `company_id` doesn't re-derive quotas, memberships or notification settings
- **Class:** F (SEC-08 covers `company_id` on *create* and import)
- **Severity:** Medium
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/Sites/UpdateSiteRequest.php:33`
  - `Website/Backend/app/Http/Controllers/Dashboard/Sites/SiteController.php:461-480`
  - `Website/Backend/app/Services/SiteService.php` (no `update` override; compare `create` at :30-47)
- **Problem:** A holder of `sites.edit` (admin, site manager) can set `company_id` to any company. Nothing checks the target company's `max_sites`, re-syncs the site's `notification_settings` from the new company, removes the old company's admins' memberships or adds the new company's admins. The site's assets also escape the old company's `max_assets`.
- **Scenario:** A company admin moves a site with 900 assets to another company ID. The other tenant's dashboards now count it, while the original admins keep full access to it through their memberships.
- **Fix:** Make `company_id` immutable except for super admins, through a dedicated "transfer site" use case. That use case should check quotas and the target company and re-sync memberships and settings in a transaction.
- **Effort:** S

### INT-20 Inventory of global (cross-tenant) tables: no ownership, and imports create shared rows
- **Class:** H (the permission side is SEC-03 and WO-06)
- **Severity:** Medium
- **Location:**
  - `asset_categories`: `Website/Backend/database/migrations/2026_02_11_000000_drop_site_id_from_asset_categories_table.php`; writers `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetCategoryController.php` (no middleware; `authorize()` returns true)
  - `checklist_task_groups`: `Website/Backend/database/migrations/2026_09_14_120000_make_checklist_task_groups_checklist_id_nullable.php:13` ("global (shared across checklists)"); writers `Website/Backend/app/Http/Controllers/Dashboard/ChecklistTaskGroups/ChecklistTaskGroupController.php` and `Website/Backend/app/Services/ChecklistTaskGroupService.php:19-41` (`findOrCreateByName` from imports)
  - `departments`: already reported (WO-06)
  - `roles`/`permissions`: only `super_admin` (`roles.assign_permissions` is in no role list); this table is fine
- **Problem:** These tables have no `company_id` and no per-tenant overlay, so any edit is global:
  - Any authenticated role (technician and client user included) can rename, reorder or delete asset categories and task groups.
  - Task-group soft-deletes leave `maintenance_tasks.task_group_id` pointing at trashed rows, so every tenant's tasks show as ungrouped.
  - Checklist and maintenance-task imports call `findOrCreateByName`, so one tenant's typo ("Electircal") becomes a global group offered to everyone.
  - Category deletes cascade as described in INT-03.
- **Scenario:** Company B's technician deletes the task group "Safety checks". Every company's checklists lose their grouping in work-order task lists, with no audit trail and no restore UI.
- **Fix:**
  - Restrict writes to super admins (SEC-03).
  - Alternatively, add a nullable `company_id` (NULL = platform default, company rows visible only to that company) and scope lookups, including `findOrCreateByName`, by the actor's company.
  - Block deletes of rows still in use.
- **Effort:** M

### INT-21 The work-permit update request reads the wrong route parameter, so its unique-ignore and task-ownership checks never run
- **Class:** F
- **Severity:** Low
- **Location:** `Website/Backend/app/Http/Requests/Dashboard/WorkPermits/UpdateWorkPermitRequest.php:26,58`; route `Website/Backend/routes/api/v1/api.php:281` (`apiResource('work-permits')` produces `{work_permit}`)
- **Problem:** The request calls `$this->route('work-permit') ?? $this->route('id')`. Both are null, so:
  - `Rule::unique(...)->ignore(null)` rejects the permit's own unchanged `checklist_number` ("already taken").
  - The "tasks belong to this permit" validator returns early.

  The service ignores foreign task IDs, so such tasks are silently dropped rather than rejected.
- **Scenario:** An API client re-sends the full permit, including its own `checklist_number`, and gets a 422 "checklist number has already been taken".
- **Fix:** Use `$this->route('work_permit')`. Add a test that updates a permit with its own `checklist_number`.
- **Effort:** S

### INT-22 Deleting a PPM plan leaves its open PPM work orders actionable
- **Class:** F
- **Severity:** Low
- **Location:**
  - `Website/Backend/app/Http/Controllers/Dashboard/PpmPlans/PpmPlanController.php:288-302`
  - `Website/Backend/app/Services/PpmPlanService.php` (no `delete` override)
  - `Website/Backend/app/Models/WorkOrder.php:204-214` (`openPpmWorkOrders` only needs `ppm_plan_id` NOT NULL)
  - `Website/Backend/app/Services/WorkOrderService.php:337-339,386-388`
- **Problem:** Soft-deleting a plan doesn't close or cancel its open work orders. They stay in Open PPMs with a null plan relation and can be assigned and completed. Completion runs `PpmPlan::where('id', …)->update(['last_completed'])`, which is a no-op on the trashed plan.
- **Scenario:** A planner deletes a duplicate plan. Its 30 open PPMs remain in technicians' queues with no plan name and keep affecting overdue KPIs.
- **Fix:** On plan delete, cancel (or soft-delete) its non-completed work orders in the same transaction, or block deletion while any are open.
- **Effort:** S

### INT-23 Spare-part `asset_id` is a snapshot that goes stale when the work order's asset changes
- **Class:** F
- **Severity:** Low
- **Location:** `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderSparePartController.php:68,94`
- **Problem:** `asset_id` is copied from the work order when a part is created or edited. If the work order's asset is later corrected, existing parts keep the old asset until each one is edited.
- **Scenario:** A request is re-pointed from AHU-1 to AHU-2. Its parts still show under AHU-1 in the part listings.
- **Fix:** Drop the column and read `workOrder.asset_id`, or re-sync parts when the work order's `asset_id` changes.
- **Effort:** S

### INT-24 Self-registration without a role creates a role-less account, and site leaders aren't told about it
- **Class:** B (choosing *any* role is SEC-06)
- **Severity:** Low
- **Location:** `Website/Backend/app/Http/Requests/Website/Auth/RegisterRequest.php:33`, `Website/Backend/app/Services/AuthService.php:350-356`; mobile `Mobile App/tameer_client/lib/features/auth/sign_up/site_page.dart:119` (`role: role?.id`)
- **Problem:** `role` is `sometimes`. If it is omitted, the user gets no role. Site leaders are notified only when the role is technician, so a role-less pending account sits unnoticed. If activated, it has no permissions and gets 403 everywhere.
- **Fix:** Require `role` and restrict it to self-service roles (see SEC-06). Notify site leaders for every pending registration.
- **Effort:** S

### INT-25 Asset and checklist category inputs aren't checked for hierarchy or level
- **Class:** E
- **Severity:** Low
- **Location:**
  - `Website/Backend/app/Http/Requests/Dashboard/Assets/StoreAssetRequest.php:32-35`, `UpdateAssetRequest.php:34-37`
  - `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:198-207`
  - `Website/Backend/app/Http/Requests/Dashboard/Checklists/StoreChecklistRequest.php:35-59`
  - `Website/Backend/app/Http/Requests/Dashboard/AssetCategories/StoreAssetCategoryRequest.php:27-28`
- **Problem:** `category_id`, `sub_category_id` and `type_id` are each validated only by `exists`. The controller keeps the leaf and discards the others, without checking that the type sits under the sub-category, which sits under the category, or that each ID has the right `level`. Category create accepts a level that doesn't match its parent.
- **Scenario:** A UI bug sends category "Electrical" with type "Chiller". The asset is stored as a Chiller, so Electrical checklists never apply to it.
- **Fix:** Validate the chain (`type.parent = sub`, `sub.parent = category`) and the levels in an `after` hook.
- **Effort:** S

## Needs confirmation
- **INT-01 reachability in the UI:** I confirmed from code that creating an admin for a company with zero sites leaves them with no memberships and no current site, and that sites created later don't attach them. I didn't check whether the web onboarding wizard always creates a site before the admin, or later re-saves the admin with `company_id` (which re-derives memberships at `UserService.php:259-270`).
- **`removeSite` strict comparison** (`UserService.php:429`): `$user->current_site_id === $siteId` relies on PDO returning integers. If the driver returns strings (native prepares off), the comparison is never true. The removed site would then stay as `current_site_id`, and `getAssignedSiteIdsForListing()` keeps access through it, so the removal wouldn't take effect.
- **INT-03 crash mode:** on PHP 8 the infinite recursion ends in memory exhaustion (fatal, uncatchable) or a segfault. Either way the command dies; the exact symptom depends on `memory_limit` and the stack size.
- **INT-15:** whether the web checklist form always sends `asset_id: null` when switching to category scope. If it does, the stale `asset_id` happens only through the API or mobile.
- **Out of class but noticed:** technicians lack `work_orders.edit` (`PermissionEnum::forTechnicianRole`), which `work-orders/{id}/tasks/*` and `open-ppms/{id}/complete` require (`WorkOrderController.php:37`, `OpenPpmController.php:45`). Confirm how technicians are meant to complete PPM checklists.
- **Asset `status` (OFFLINE/CRITICAL)** is not considered by the PPM generator. It's unclear whether OFFLINE means "decommissioned"; if so, it is another ignored state flag.
