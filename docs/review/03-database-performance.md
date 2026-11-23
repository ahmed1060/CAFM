# Database & Backend Performance

Scope: `Website/Backend` (Laravel 10.50, MySQL, spatie/permission 6.24, Carbon 2.73, Horizon 5.45). This was a static, read-only review. No database was available. All paths are relative to the repo root.

## Summary

The schema is mostly well formed. Foreign keys are declared almost everywhere, soft deletes are applied across all business tables, and a few targeted composite and unique indexes exist (PPM cycle idempotency, `ppm_plans(status,next_due)`, `system_logs`). The most serious risks are in the data access layer:
- List endpoints return whole tables unless the client sends `?page`, and they embed each work order's full audit trail.
- The nightly PPM generator and the importers scale super-linearly.
- Sequence numbers come from an unlocked `MAX()+1`, which can silently drop PPM work orders.
- Multi-step writes rarely use transactions.
- Several hot queries can't use an index: notifications `OR is_global`, a JSON-path lookup on `system_logs`, and the work-order filters on `status`, `work_order_type` and dates.

On the schema side, the main concerns are cascades that would erase work-order history on any hard delete, soft deletes that don't propagate to children, and a migration history that has evidently been edited.

Exports are a bright spot: they stream through chunked queries into a custom XLSX writer.

- **Database: Fair**
- **Performance: Needs work**

## Strengths

- **Streaming exports.** These exporters write constant-memory XLSX through `chunkById` and a custom streaming writer: `Website/Backend/app/Exports/OpenPpmDataExport.php:104`, `Website/Backend/app/Exports/SiteScopedFullDataExport.php:187,420,742` and `Website/Backend/app/Exports/ChecklistCsvExport.php:67`. Long exports can also be queued (`Website/Backend/app/Jobs/GenerateSiteFullExportJob.php`).
- **PPM generation is idempotent.** It is backed by the unique key `uq_work_orders_ppm_asset_cycle` (`Website/Backend/database/migrations/2026_02_17_120000_fix_work_orders_ppm_unique_constraint.php:26`), plus a cache lock, a backlog cap and `chunkById` over plans (`Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:47-76`).
- **Audit logging and notifications are off the request path.** `Website/Backend/app/Services/SystemLogService.php:77-89` defers logging until after commit when inside a transaction. All three listeners are `ShouldQueue`.
- **Search SQL is safe and correctly grouped.** OR conditions are wrapped in closures, LIKE wildcards are escaped, and identifiers are whitelisted (`Website/Backend/app/Support/TranslatableSearch.php:28-52,87-107`). Several endpoints clamp `per_page` (`Website/Backend/app/Http/Controllers/Dashboard/Supervisor/SupervisorHomeController.php:273-274`, `Website/Backend/app/Http/Controllers/Dashboard/Checklists/ChecklistController.php:153`).
- **Queue timeouts are consistent.** `retry_after` is deliberately set above the longest job timeout (`Website/Backend/config/queue.php:56,85`), and number generators account for soft-deleted rows (`withTrashed`).

## Findings — Database

### DB-01 Hard-delete cascades would erase work-order history (latent)
- **Severity:** High
- **Location:** `Website/Backend/database/migrations/2026_02_12_100100_create_work_orders_table.php:15,24`. Other examples:
  - `Website/Backend/database/migrations/2026_02_12_100200_create_work_order_assignments_table.php:16-17`
  - `Website/Backend/database/migrations/2026_02_17_130514_create_work_order_status_history_table.php:17`
  - `Website/Backend/database/migrations/2026_02_13_160000_create_work_order_maintenance_tasks_table.php:13`
  - `Website/Backend/database/migrations/2026_02_11_081939_add_company_id_to_sites_table.php:14-17`
  - `Website/Backend/database/migrations/2026_02_09_140201_create_assets_table.php:20`
- **Problem:** History tables cascade-delete when master or user rows are deleted:
  - Deleting a **user** deletes every work order they created, every status-history row they authored and every assignment row.
  - Deleting a **company** cascades through sites to buildings, assets and work orders.
  - Deleting a **maintenance-task template** deletes completion records of work orders that were already executed.

  Today every model uses `SoftDeletes` and no controller passes `force_delete=true` (`Website/Backend/app/Repositories/BaseRepository.php:377-386`), so the cascades are not yet triggered. Any `forceDelete()`, tinker clean-up, GDPR purge or manual `DELETE` would still wipe compliance history.

  The risk is concentrated: the PPM generator stamps every generated work order with whichever user `User::query()->value('id')` returns (`Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:326-329`). Hard-deleting that one account would delete all PPM work orders.
- **Evidence:**
  ```php
  $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
  $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
  // status history
  $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
  ```
- **Impact:** A single hard delete causes irreversible loss of work-order, SLA and audit history.
- **Fix:** Switch these foreign keys to `restrictOnDelete()`. Use `nullOnDelete()` instead only where the column can be nullable and the history still makes sense (for example `created_by` and `changed_by`).
  ```php
  Schema::table('work_orders', function (Blueprint $t) {
      $t->dropForeign(['created_by']);
      $t->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
      $t->dropForeign(['site_id']);
      $t->foreign('site_id')->references('id')->on('sites')->restrictOnDelete();
  });
  ```
  Also give generated PPM work orders a dedicated system user.
- **Effort:** M

### DB-02 Seed accounts with hard-coded, publicly known passwords and no environment guard
- **Severity:** High
- **Location:** `Website/Backend/app/Console/Commands/SeedSuperAdmin.php:24-46`. Other examples:
  - `Website/Backend/database/seeders/UserSeeder.php:36-196`
  - `Website/Backend/database/seeders/DatabaseSeeder.php:15-36`
  - `Website/Backend/database/seeders/CleanWorkOrdersForPlan2Seeder.php:15-22`
  - `DebugWorkOrdersSeeder`, `SeedWorkOrder670SparePartsSeeder` and `SeedPpmPlan2ForTestingSeeder` in the same folder
- **Problem:**
  - `seed:super-admin`, the bootstrap command for a new install, creates a global super admin with a fixed email and a trivial hard-coded password. It prints the password to the console, with no forced reset and no production check.
  - `UserSeeder` gives about 10 accounts the same trivial password.
  - Debug seeders hard-code record IDs and delete data, for example every work order of PPM plan 2.
  - Nothing prevents running them with `db:seed --class=…` in production.
- **Evidence:**
  ```php
  $email = '<fixed super-admin address>';
  ...
  'password' => Hash::make('<trivial literal>'),   // SeedSuperAdmin.php:38
  $this->line('  Password: <same literal>');        // SeedSuperAdmin.php:46
  ```
- **Impact:** If the bootstrap or demo seeders ever ran against production and the password was not changed, anyone can take over the account with full super-admin rights. Debug seeders can delete production data.
- **Fix:**
  - Generate a random password (`Str::password(20)`) or require `--password`, and set a "must change password" flag.
  - Make demo seeders abort when `app()->isProduction()`.
  - Move the one-off debug seeders out of `database/seeders`.
- **Effort:** S

### DB-03 Missing indexes on the hot filter and sort columns
- **Severity:** High
- **Location:**
  - `work_orders` has only foreign-key and unique indexes (`Website/Backend/database/migrations/2026_02_12_100100_create_work_orders_table.php:13-40` and later ALTERs). It has none on `work_order_type`, `status`, `created_at`, `completed_at`, `target_resolution_at` or `assignment_expires_at`.
  - `notifications` (`Website/Backend/database/migrations/2026_02_26_091000_create_notifications_table.php:15-24`) has none on `status` or `read_at`.
  - `assets.status` (`Website/Backend/database/migrations/2026_02_09_140201_create_assets_table.php:28`) is unindexed.
- **Problem:** Almost every work-order screen filters on `work_order_type`, `status` or a date range inside `site_id IN (…)` and sorts by `created_at` or `completed_at`. Examples:
  - `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:107-130`
  - `Website/Backend/app/Models/WorkOrder.php:204-224` (open/overdue PPM scopes)
  - `Website/Backend/app/Http/Controllers/Dashboard/Reports/AnalyticsController.php:96-115`
  - `Website/Backend/app/Services/DashboardCardService.php:324-369`
  - `Website/Backend/app/Services/NotificationService.php:33-37,59-64`

  The only usable index is the `site_id` foreign key, so MySQL reads every work order of the site and then filesorts.
- **Evidence:**
  ```php
  $query->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE);
  $siteScopeCallback($query);                     // site_id IN (...)
  $query->whereBetween('created_at', [...]);
  ... orderBy: 'created_at', orderType: 'desc'
  ```
- **Impact:** List, card and analytics latency grows linearly with each site's work-order history. Daily PPM generation makes `work_orders` the fastest-growing table.
- **Fix:** Add composite indexes (validate with EXPLAIN):
  ```php
  Schema::table('work_orders', function (Blueprint $t) {
      $t->index(['site_id', 'work_order_type', 'created_at'], 'wo_site_type_created_idx');
      $t->index(['site_id', 'work_order_type', 'completed_at'], 'wo_site_type_completed_idx');
      $t->index(['site_id', 'status'], 'wo_site_status_idx');
      $t->index(['assigned_to', 'status'], 'wo_assignee_status_idx');
  });
  Schema::table('notifications', fn ($t) => $t->index(['user_id', 'status', 'read_at', 'created_at'], 'notif_user_feed_idx'));
  Schema::table('assets', fn ($t) => $t->index(['site_id', 'status'], 'assets_site_status_idx'));
  ```
- **Effort:** S

### DB-04 Soft-deleting a site does not propagate; PPM keeps generating work orders for deleted sites
- **Severity:** Medium
- **Location:** `Website/Backend/app/Services/SiteService.php:85-91`. Also `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:61-65` and the `BaseService::delete` used for companies.
- **Problem:** A site delete is only a soft delete of the site row. The code comment there says users are nulled by the foreign key. That is wrong twice over: soft deletes fire no foreign-key action, and `users.site_id` was dropped (`Website/Backend/database/migrations/2026_02_15_150000_drop_site_id_from_users_table.php`).

  After a site delete, its assets, buildings, PPM plans, memberships and `users.current_site_id` all stay active. The generator selects only `status = ACTIVE` and `next_due <= today`, with no site check, so it keeps creating work orders every cycle for the deleted site.
- **Evidence:**
  ```php
  // Note: Users' site_id will automatically be set to null due to nullOnDelete()
  parent::delete($site, $force_delete);
  ```
- **Impact:**
  - Phantom PPM work orders keep accumulating.
  - Super-admin lists show work orders with `site = null`.
  - Users stay "inside" a deleted site.
- **Fix:** In a transaction, either pause the site's plans or soft-delete its assets, buildings and plans, and clear memberships. Also add `->whereHas('site')` and a site-status filter to the generator query. Apply the same treatment to companies.
- **Effort:** M

### DB-05 Business-key uniqueness and soft deletes are handled inconsistently
- **Severity:** Medium
- **Location:** Unique indexes that also cover trashed rows:
  - `users.email`: `Website/Backend/database/migrations/2014_10_12_000000_create_users_table.php:15`
  - `employee_id`: `Website/Backend/database/migrations/2026_02_18_000000_add_employee_id_to_users_table.php:14`
  - `assets.serial_number`: `Website/Backend/database/migrations/2026_02_09_140201_create_assets_table.php:15`
  - `incident_number`, `checklist_number`, `wo_number`

  Only PPM plan numbers are released on soft delete (`Website/Backend/app/Models/PpmPlan.php:89-114`, `Website/Backend/database/migrations/2026_09_27_163100_release_soft_deleted_ppm_plan_numbers.php`). Validation rules also count trashed rows: `Website/Backend/app/Http/Requests/Dashboard/Users/StoreUserRequest.php:38` and `Website/Backend/app/Http/Requests/Dashboard/Assets/StoreAssetRequest.php:28`.
- **Problem:**
  - A deleted user's email or a deleted asset's serial can never be reused, and the API reports "already taken" for a record nobody can see.
  - `sites.site_code` (`Website/Backend/database/migrations/2026_02_24_000000_add_site_code_to_sites_table.php:14`) and `asset_categories.code` have no unique index at all. Site codes are de-duplicated in `Website/Backend/app/Models/Site.php:229` by a racy check that also ignores trashed rows.
- **Evidence:**
  ```php
  'email' => ['required', 'email', 'unique:users,email'],
  while (self::where('site_code', $siteCode)->exists()) { ... }   // no DB constraint
  ```
- **Impact:** Users get confusing validation failures, duplicate site codes are possible, and each entity behaves differently.
- **Fix:** Pick one policy and apply it everywhere:
  - Release on delete, using a reusable trait that generalises the PPM-plan approach, or
  - A MySQL 8 generated column such as `active_serial AS (IF(deleted_at IS NULL, serial_number, NULL)) UNIQUE`, or
  - Offer "restore" instead.

  Add a unique index on `sites.site_code`.
- **Effort:** M

### DB-06 Multi-step writes without transactions
- **Severity:** Medium
- **Location:** The whole app has only 5 `DB::transaction` call sites (`Website/Backend/app/Services/WorkPermitService.php:55,97`, `Website/Backend/app/Services/CorrectiveWorkOrderService.php:55,261`, `Website/Backend/app/Services/UserService.php:491`). Writes that are not wrapped include:
  - `Website/Backend/app/Services/WorkOrderService.php:39-98`: create the work order, update SLA targets, insert history, fire events.
  - `Website/Backend/app/Services/WorkOrderService.php:110-159` (`assign`), `357-403` (`complete`) and `648-679` (`close`).
  - `Website/Backend/app/Services/UserService.php:93-118`: create the user, then role, sites and departments.
  - `Website/Backend/app/Http/Controllers/Dashboard/PpmPlans/PpmPlanController.php:175-192,252-275`: create the plan, then sync checklists and assets.
  - `Website/Backend/app/Http/Controllers/Dashboard/Checklists/ChecklistController.php:284-297,371-403`.
  - `Website/Backend/app/Services/AssetService.php:53-57`: insert, then QR file, then update.
- **Problem:** Each use case runs 3–6 separate writes. A failure part-way through leaves partial state, and the queue runs with `after_commit => false` (`Website/Backend/config/queue.php:57,87`).
- **Evidence:**
  ```php
  $workOrder = parent::create($data);
  $this->setSlaTargets($workOrder);           // separate UPDATE
  WorkOrderStatusHistory::create([...]);      // separate INSERT, no transaction
  ```
- **Impact:** Possible results include work orders without SUBMITTED history, users without a role, plans without assets, and status changes with no history row.
- **Fix:** Wrap each service use case in `DB::transaction()`. Dispatch events after commit with `ShouldDispatchAfterCommit` or `after_commit => true`.
- **Effort:** M

### DB-07 Executed work orders reference mutable checklist templates
- **Severity:** Medium
- **Location:** `Website/Backend/app/Models/WorkOrder.php:273-278`. Also `Website/Backend/app/Http/Controllers/Dashboard/Checklists/ChecklistController.php:371-403` and `Website/Backend/database/migrations/2026_02_13_160000_create_work_order_maintenance_tasks_table.php:13`.
- **Problem:** A work order's task list is a pivot pointing at live `maintenance_tasks` rows. Editing a checklist soft-deletes tasks missing from the payload (`->whereNotIn('id', $keepIds)->delete()`). `belongsToMany` excludes soft-deleted related models, so those tasks and their completion records disappear from every work order, closed ones included. Renamed tasks rewrite history. The completion check (`Website/Backend/app/Services/WorkOrderService.php:521-549`) silently ignores removed tasks.
- **Evidence:**
  ```php
  return $this->belongsToMany(MaintenanceTask::class, 'work_order_maintenance_tasks')
      ->withPivot('completed', 'completed_at', 'completed_by', 'notes')
  ```
- **Impact:** The inspection and compliance record of completed PPMs is not immutable.
- **Fix:** When generating a work order, snapshot `name`, `description`, `required`, `order` and `task_group` onto `work_order_maintenance_tasks`, or read history with `withTrashed()`. Change the foreign key to `restrictOnDelete`.
- **Effort:** M

### DB-08 PPM `next_due` drifts for month-end anchors
- **Severity:** Medium
- **Location:** `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:386-395` and `Website/Backend/app/Services/PpmPlanService.php:108-118`. Carbon is 2.73.0 per `Website/Backend/composer.lock`.
- **Problem:** `addMonth()` and `addMonths(3)` overflow by default in Carbon 2: 31 Jan + 1 month = 3 Mar. The schedule also advances from the last stored value, not from the original `start_date`, so a plan anchored on the 29th–31st drifts permanently.
- **Evidence:**
  ```php
  FrequencyEnum::MONTHLY => $date->copy()->addMonth(),
  FrequencyEnum::QUARTERLY => $date->copy()->addMonths(3),
  ```
- **Impact:** Wrong due dates are persisted in `ppm_plans.next_due` and in `work_orders.ppm_due_date`, which is part of the cycle unique key. PPM compliance reports come out wrong.
- **Fix:** Use `addMonthsNoOverflow()` and compute `start_date + n × interval` from the anchor. Add tests for 31 Jan and 29 Feb.
- **Effort:** S

### DB-09 Relation sync silently ignores empty arrays
- **Severity:** Medium
- **Location:** `Website/Backend/app/Repositories/BaseRepository.php:411-418` (and `attachRelations` at 395-402). Used by `Website/Backend/app/Http/Controllers/Dashboard/PpmPlans/PpmPlanController.php:254-256,273-274`.
- **Problem:** `syncRelations()` only calls `sync()` when `count($ids) > 0`. Clearing a plan's checklists, or a derived asset list that comes back empty, keeps the old links.
- **Evidence:**
  ```php
  if (is_array($ids) && count($ids) > 0) {
      $model->$relation()->sync($ids);
  }
  ```
- **Impact:** Users can't detach everything. The nightly job keeps generating PPM work orders for assets the user removed.
- **Fix:** Call `sync($ids)` whenever the request carried the key, including when it is `[]`.
- **Effort:** S

### DB-10 Re-running the role seeder overwrites customised role permissions
- **Severity:** Medium
- **Location:** `Website/Backend/database/seeders/RolePermissionSeeder.php:43-70`, compared with `Website/Backend/app/Http/Controllers/Dashboard/Roles/RolePermissionController.php:77-101`. `Website/Backend/app/Console/Commands/SeedSuperAdmin.php:21` runs it every time.
- **Problem:** Admins can edit role permissions in the UI, but the seeder calls `syncPermissions()` with hard-coded defaults. `seed:super-admin` runs the seeder even when the admin already exists.
- **Evidence:**
  ```php
  $this->syncRolePermissions(UserRoleEnum::ADMIN, PermissionEnum::forAdminRole()); // → $role->syncPermissions(...)
  ```
- **Impact:** Permission changes are silently reverted. Users can lose access or gain access unexpectedly.
- **Fix:** Have the seeder only grant permissions that are missing (`givePermissionTo` on new ones), or run defaults only on first install, tracked with a version marker.
- **Effort:** S

### DB-11 Migration history is not reproducible, and rollbacks are broken
- **Severity:** Medium
- **Location:**
  - **Evidence of migrations edited after being applied:**
    - `Website/Backend/database/migrations/2026_02_13_110000_drop_open_ppms_table.php:10-15` refers to an "original migration" that is not in the repo.
    - `Website/Backend/database/migrations/2026_02_12_120000_remove_subscription_enabled_from_work_orders_table.php:14` drops a column no migration creates.
    - `Website/Backend/database/migrations/2026_02_15_150000_drop_site_id_from_users_table.php:14` drops `users.site_id`, which is never created.
    - `Website/Backend/database/migrations/2026_02_09_130255_split_users_name_to_first_middle_last.php:28` restores a `name` column that the users migration no longer has.
  - **Broken `down()` methods:**
    - `Website/Backend/database/migrations/2026_02_09_082735_add_site_fields_to_users_table.php:26` drops a foreign key that the departments rollback already dropped.
    - `Website/Backend/database/migrations/2026_02_12_140000_add_current_site_id_to_users_table.php:23-25` leaves the column behind.
    - `Website/Backend/database/migrations/2026_02_25_add_fcm_token_to_users_table.php:30` re-creates a table.
  - **Hidden type change:** `Website/Backend/database/migrations/2026_02_26_084910_make_media_type_nullable_on_asset_media_table.php:16` turns VARCHAR into TINYINT inside a "make nullable" migration and imports an app enum (line 7; the same applies to `Website/Backend/database/migrations/2026_04_09_120000_set_sites_default_status_to_pending_onboarding.php:3`).
  - **Destructive data migration:** `Website/Backend/database/migrations/2026_02_17_133955_refactor_work_order_assignments_to_single_record.php:29-40`.
  - **No timestamp in the file name:** `Website/Backend/database/migrations/2026_02_25_add_fcm_token_to_users_table.php` runs before `2026_02_25_create_fcm_tokens_table.php` only by alphabetical order. As a result, `fcm_tokens` is "dropped" first and then created.
  - **Deploy:** `Website/Backend/bitbucket-pipelines.yml` (deploy_script) runs `php artisan migrate --force` on every push to `main` with no backup step.
- **Problem:** A fresh install does not reproduce production's migration path. About 8 migrations are MySQL-only raw SQL. `users` is altered by 11 migrations and `work_orders` by about 11.
- **Evidence:**
  ```php
  // Table was removed; rollback would require re-creating open_ppms (see original migration).
  if (Schema::hasColumn('work_orders', 'subscription_enabled')) { ... }
  ```
- **Impact:** Schemas drift between environments, rollbacks fail, and unattended destructive migrations run without a backup.
- **Fix:**
  - Diff `mysqldump --no-data` from production against a fresh `migrate`.
  - Once they match, `php artisan schema:dump --prune`.
  - Never edit applied migrations.
  - Add a pre-migrate backup step to the pipeline.
  - Make `down()` methods correct or explicitly irreversible.
- **Effort:** M

### DB-12 Duplicate sources of truth and dead schema
- **Severity:** Low
- **Location:**
  - `users.current_site_id` and `site_memberships.is_primary`, kept in sync by a model hook (`Website/Backend/app/Models/User.php:27-57`).
  - `users.department_id` and `department_user`, merged at read time (`Website/Backend/app/Models/User.php:372-391`).
  - Push tokens stored in three places: `users.fcm_token`, the `fcm_tokens` table and the `device_tokens` table.
  - `Website/Backend/app/Services/AuthService.php:360` calls a non-existent `$user->fcm_tokens()` relation (dead path).
  - `User::site()` (`Website/Backend/app/Models/User.php:216-219`) targets the dropped `users.site_id` but is still eager-loaded (`Website/Backend/app/Http/Controllers/Website/Auth/AuthController.php:87,217,227`).
  - `zones.building_id` has no foreign key (`Website/Backend/database/migrations/2026_02_09_135054_create_zones_table.php:18`).
  - Redundant indexes `idx_womt_work_order_id`, `idx_womt_completed` (`Website/Backend/database/migrations/2026_02_17_130000_add_indexes_to_work_order_maintenance_tasks_table.php:18,24`) duplicate the `wo_mt_unique` prefix or index a boolean.
- **Problem:** Each fact is stored more than once, there is dead code and schema, and there are wasted queries and index writes.
- **Impact:** These can drift out of sync. If the registration path that calls `fcm_tokens()` is ever reached, it returns a 500 after the user row has already been written.
- **Fix:** Keep one source per concept, backfill it, then drop the legacy columns, tables and relations along with the redundant indexes.
- **Effort:** M

### DB-13 Column type and enum consistency
- **Severity:** Low
- **Location:**
  - Integer constant-class enums (for example `Website/Backend/app/Enums/WorkOrderStatusEnum.php:7-15`) are stored in tinyint columns with no CHECK constraint. `OVERDUE = 9` is a computed pseudo-status inside the stored enum.
  - Import and export batch status columns are strings.
  - `ppm_checklists.duration` is free text (`Website/Backend/database/migrations/2026_02_11_120000_create_checklists_table.php:19`), while `ppm_plans.estimated_duration` is `decimal(8,2)`.
  - `work_order_spare_parts_requests.estimated_delivery` stores a date as a string (`Website/Backend/database/migrations/2026_02_17_111004_create_work_order_spare_parts_requests_table.php:19`).
  - Spare parts are a free-text `part_name` with no parts master (`Website/Backend/database/migrations/2026_05_10_120000_create_work_order_spare_parts_table.php:19`).
- **Problem:** Each kind of value is typed differently from table to table, and nothing in the database rejects invalid codes.
- **Impact:** Invalid values can be stored, durations can't be aggregated, and spare-part reporting isn't possible. There are no money or float columns, so no precision issues.
- **Fix:** Add CHECK constraints (MySQL 8.0.16+), normalise durations to minutes, use a `date` type for `estimated_delivery`, and plan a `spare_parts` catalogue table.
- **Effort:** M

### DB-14 Factory coverage
- **Severity:** Low
- **Location:** `Website/Backend/database/factories/UserFactory.php` is the only factory. About 30 models use `HasFactory`, and 31 database-backed tests build their fixtures by hand.
- **Problem:** Tests have no reusable fixtures.
- **Impact:** Tests are slow to write and fixtures are inconsistent.
- **Fix:** Add factories for Site, Asset, PpmPlan, Checklist, MaintenanceTask and WorkOrder, with states for PPM and corrective work orders.
- **Effort:** M

## Findings — Performance

### PERF-01 List endpoints return the whole table unless `?page` is sent, and `per_page` is uncapped
- **Severity:** High
- **Location:** `Website/Backend/app/QueryBuilders/BaseQueryBuilder.php:57`, used by 26 controller `list()` calls. Examples:
  - `Website/Backend/app/Http/Controllers/Dashboard/Logs/SystemLogController.php:34-39`
  - `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:125-130`
  - `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:71-77`
  - `Website/Backend/app/Http/Controllers/Dashboard/Users/UserController.php:89`
  - `Website/Backend/app/Services/NotificationService.php:27-49`

  The same pattern appears in `Website/Backend/app/Http/Controllers/Dashboard/OpenPpms/OpenPpmController.php:72-74` and `Website/Backend/app/Services/DashboardCardService.php:191-199`.
- **Problem:** Pagination is opt-in. Without `?page`, every matching row is hydrated together with its eager-loaded relations. `per_page` is passed through unclamped. `markMyNotificationsAsRead` lists everything, updates with a giant `IN` list, then lists everything again (`Website/Backend/app/Http/Controllers/Dashboard/Notifications/NotificationController.php:50-60`).
- **Evidence:**
  ```php
  return request('page') ? $this->paginate(request('per_page')) : $this->get();
  ```
- **Impact:** A single request to `/system-logs`, `/open-ppms` or `/corrective-work-orders` without `page`, or with `per_page=100000`, loads entire high-growth tables and every row's audit logs. This can exhaust memory or time out the worker.
- **Fix:** Always paginate, default to 15 per page and clamp `per_page` to 1..100. Use cursor pagination for infinite scroll, and the export endpoints for "all rows".
- **Effort:** S

### PERF-02 N+1 queries and oversized payloads in API resources
- **Severity:** High
- **Location:**
  - **(a) Full audit trail in every list row.**
    - Resources: `Website/Backend/app/Http/Resources/Dashboard/CorrectiveWorkOrderListResource.php:56`, `Website/Backend/app/Http/Resources/Dashboard/OpenPpmFromWorkOrderResource.php:43`, `Website/Backend/app/Http/Resources/Dashboard/AssignedWorkOrderResource.php:51`.
    - Eager loading: `systemLogs.actor` is eager-loaded in 14 controller places, so lists pull every log of every row.
    - True N+1: `logsForApiResponse()` (`Website/Backend/app/Models/WorkOrder.php:307-314`) queries per row where logs are not eager-loaded. This happens for the completed and SLA-breach cards (`Website/Backend/app/Services/DashboardCardService.php:331,359`, rendered by `Website/Backend/app/Http/Controllers/Dashboard/Home/DashboardCardDetailsController.php:50-53`), which are also unpaginated by default.
  - **(b) Lazy role load per log actor.** `Website/Backend/app/Http/Resources/Dashboard/SystemLogResource.php:49,61-64` reads `$a->roles` (and `whenLoaded()` returns a truthy `MissingValue`, so the actor is lazy-loaded too). This costs one query per distinct actor.
  - **(c) Per-task user lookup.** `Website/Backend/app/Http/Resources/Dashboard/WorkOrderMaintenanceTaskResource.php:48-50` runs `User::find()` per task, wrapped in `UserResource`. That resource calls `getRoleNames()` and `getAllPermissions()` (`Website/Backend/app/Http/Resources/Dashboard/UserResource.php:50-52`), so each task costs about 4 queries and embeds the full permission list (`Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:248,297`).
  - **(d) Permissions not fully eager-loaded.** The users index loads `roles` and `permissions` but not `roles.permissions` (`Website/Backend/app/Http/Controllers/Dashboard/Users/UserController.php:90`), which costs a query per user. Open PPM rows nest a full `UserResource` for the assignee (`Website/Backend/app/Http/Resources/Dashboard/OpenPpmFromWorkOrderResource.php:39`).
  - **(e) Loading rows just to count them.** The sites index eager-loads every user and zone of every site (`Website/Backend/app/Http/Controllers/Dashboard/Sites/SiteController.php:77`) only to count them (`Website/Backend/app/Http/Resources/Dashboard/SiteResource.php:55-56`).
  - **(f) No lazy-loading guard.** There is no `Model::preventLazyLoading()` (`Website/Backend/app/Providers/AppServiceProvider.php:22-25`).
- **Problem:** Resources trigger queries or serialise heavy nested data per row.
- **Evidence:**
  ```php
  'system_logs' => SystemLogResource::collection($this->logsForApiResponse()),        // list resource
  return UserResource::make(\App\Models\User::find($this->pivot->completed_by));     // per task
  'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
  ```
- **Impact:** Query counts and payload size grow with page size × logs per work order. A 50-task PPM detail page makes about 200 queries.
- **Fix:**
  - Remove `system_logs` from list resources and serve them on the detail endpoint or a dedicated `/logs` endpoint.
  - Eager-load `systemLogs.actor.roles` where needed.
  - Preload pivot users (`User::whereIn('id', $ids)->get()->keyBy('id')`).
  - Use a slim `UserSummaryResource` (id, name) when the user is nested.
  - Use `withCount(['users','zones'])`.
  - Add `Model::preventLazyLoading(! app()->isProduction())`.
- **Effort:** M

### PERF-03 Nightly PPM generation makes O(assets × checklists × category depth) queries and an O(year) scan per insert
- **Severity:** High
- **Location:** All in `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php` unless noted:
  - Lines 85 and 124: `assets()->count()`, then `get()`.
  - Lines 182 and 413, with `Website/Backend/app/Support/AssetCategoryHierarchy.php:17-30`: a recursive one-query-per-node category walk, repeated for every asset × checklist.
  - Lines 184-187: an existence check per asset.
  - Lines 201 and 314-317: building and floor lookups per asset, although the result is the same for the whole site.
  - Line 227 with `Website/Backend/app/Models/WorkOrder.php:236-239`: `MAX(CAST(SUBSTRING_INDEX(...)))` over all of the year's work-order numbers, once per insert.
  - Lines 456-467: a pluck plus an attach per work order.
  - Line 47: the lock has a 300 s TTL on the default file cache.
  - `Website/Backend/app/Console/Kernel.php:18`: no `onOneServer()` or `withoutOverlapping()`.
- **Problem:** Per-asset N+1 queries plus a number generator that gets slower with every work order created this year.
- **Evidence:**
  ```php
  foreach ($assets as $asset) {
      $maintenanceTaskSyncData = $this->buildMaintenanceTaskSyncDataForAsset($planChecklists, $asset); // recursive category queries
      $existingWo = WorkOrder::where('ppm_plan_id', ...)->where('asset_id', ...)->first();
      ... 'wo_number' => WorkOrder::generateNextWoNumber(),   // MAX() scan
  ```
- **Impact:** For thousands of assets on daily or weekly plans, the job makes tens of thousands of queries and its runtime grows through the year. It can outlive its 300 s lock. With more than one server and the file cache, the job can run on every server at once.
- **Fix:**
  - Load the `asset_categories` tree once per run.
  - Memoise building and floor per site.
  - Fetch existing work orders per plan with a single `whereIn`.
  - Allocate numbers from a sequence table (see PERF-04).
  - Use one transaction per plan.
  - Use `->onOneServer()->withoutOverlapping()` on a Redis cache, and set the lock TTL above the realistic runtime.
- **Effort:** M

### PERF-04 Sequence numbers come from MAX()+1 without locking; the PPM generator silently loses work orders on collision
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Models/WorkOrder.php:230-242`
  - `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:233-258,273`
  - `Website/Backend/app/Services/AssetService.php:407-431`: loads every matching asset and never retries.
  - `Website/Backend/app/Services/IncidentService.php:138-158` and `Website/Backend/app/Services/WorkPermitService.php:191-206`: pluck all numbers.
  - `Website/Backend/app/Models/User.php:146-160`
  - `Website/Backend/app/Models/Site.php:229`
  - There is no `lockForUpdate` anywhere in `app/`.
- **Problem:** Concurrent creators compute the same next number. The PPM generator catches every `UniqueConstraintViolationException` and assumes it is the plan/asset/date key. If the violation was actually on `wo_number` (a corrective work order created at the same moment, or a second scheduler), the re-query finds nothing, the asset is skipped as a "duplicate", and `next_due` still advances. That cycle's work order is never created.
- **Evidence:**
  ```php
  } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
      $existingWo = WorkOrder::where('ppm_plan_id', $plan->id)->where('asset_id', $asset->id)
          ->where('ppm_due_date', $dueDate)->first();      // null when the clash was wo_number
      ...
      $skippedCount++;
      $this->warn("Duplicate work order skipped ...");
  ```
- **Impact:**
  - PPM work orders go missing silently, leaving a compliance gap.
  - Parallel asset-import chunks fail rows on duplicate serials.
  - `AssetService::getNextSequence` hydrates every asset with the same prefix on every create, which is quadratic during imports.
- **Fix:**
  - Add a `number_sequences(key, period, last_value)` table and increment it inside a short transaction with `lockForUpdate()`, or with `UPDATE … SET last_value = LAST_INSERT_ID(last_value + 1)`.
  - In the generator, look at which index failed and retry with a fresh number.
  - Replace "load all rows then max" with SQL `MAX()`.
- **Effort:** M

### PERF-05 Imports re-parse the whole workbook for every chunk, and retries are not idempotent
- **Severity:** High
- **Location:**
  - Full-workbook loads: `Website/Backend/app/Imports/AssetTemplateImport.php:50`. The same happens in `PpmPlanTemplateImport.php:70`, `SiteTemplateImport.php:54`, `IncidentTemplateImport.php:50`, `ChecklistTemplateImport.php:39`, `WorkPermitTemplateImport.php:37` and `WorkPermitTaskTemplateImport.php:31`.
  - Chunk sizes: `Website/Backend/config/imports.php:15,63-65`.
  - Retries: `Website/Backend/app/Jobs/ProcessImportChunkJob.php:29`.
- **Problem:**
  - Each chunk job calls `IOFactory::load($filePath)` on the whole file. Chunks are only 10–25 rows, so a 5,000-row asset file becomes 334 jobs, and each one parses the entire workbook.
  - A row-range read filter already exists (`Website/Backend/app/Imports/Concerns/ReadsImportSpreadsheet.php:17-22`) but only 4 importers use it.
  - `tries = 3`: a chunk killed mid-way by a timeout or OOM is retried and re-creates rows it already inserted. Auto-generated serials mean no unique constraint catches the duplicates.
  - Parallel chunks race on serial numbers and quota checks.
  - `$rowNumber = 2` (`Website/Backend/app/Imports/AssetTemplateImport.php:55`) reports wrong row numbers for every chunk after the first.
- **Evidence:**
  ```php
  $spreadsheet = IOFactory::load($filePath);        // whole workbook, every chunk
  'chunk_size' => (int) env('IMPORT_CHUNK_SIZE', 25),
  ImportBatchType::ASSETS => (int) env('IMPORT_ASSETS_CHUNK_SIZE', 15),
  ```
- **Impact:** Parse cost is roughly quadratic in file size, the import storm saturates the single queue, duplicate assets appear after retries, and error reports point at the wrong rows.
- **Fix:**
  - Move all importers to `ReadsImportSpreadsheet` (`setReadDataOnly` plus a row filter).
  - Raise chunk sizes to 100–500.
  - Make chunks idempotent: one transaction per chunk, or record `import_batch_id` and row number on created records and skip rows already present.
  - Report `$row` instead of a counter.
- **Effort:** M

### PERF-06 Analytics and dashboards issue dozens of sequential COUNTs, loop over user-controlled ranges and hydrate whole result sets
- **Severity:** High
- **Location:**
  - `Website/Backend/app/Http/Controllers/Dashboard/Reports/AnalyticsController.php:300-336`: 3 COUNTs per month. The month count is unbounded because any `start_date`/`end_date` is accepted (`Website/Backend/app/Support/DashboardDateRange.php:76-77`).
  - `AnalyticsController.php:434-452`: every completed work order in the range is loaded as an Eloquent model and bucketed in PHP.
  - `AnalyticsController.php:98-115`: `completedCount` and `slaTotal` are the identical query.
  - Other examples: `Website/Backend/app/Http/Controllers/Dashboard/Home/HomeDashboardController.php:264-345`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/CorrectiveWorkOrderController.php:521-534` (9 COUNTs), `Website/Backend/app/Http/Controllers/Mobile/Reports/MobileReportsController.php:133-136,172-176` and `Website/Backend/app/Services/DashboardCardService.php:54-130`.
  - There is no `Cache::remember` anywhere in `app/`.
- **Problem:** Aggregations are done as many small queries or in PHP, with no caching.
- **Evidence:**
  ```php
  while ($cursor->lte($endMonth)) {
      $ppm = (clone $base)->where('work_order_type', WorkOrderTypeEnum::PPM)->count();
      $cm = (clone $base)->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)->count();
      $completed = $completedQuery->count();
  ...
  $rows = $rowsQuery->get();   // all completed WOs in range
  ```
- **Impact:** The "year" preset or a custom multi-year range runs hundreds of queries and can OOM on hydration. Every dashboard load repeats the full computation.
- **Fix:**
  - Use one grouped query per chart, for example `GROUP BY DATE_FORMAT(created_at,'%Y-%m')` with `SUM(work_order_type = 1)` and so on.
  - Do the buckets in SQL with `SUM(CASE WHEN TIMESTAMPDIFF(MINUTE, created_at, completed_at) <= 60 THEN 1 … END)`.
  - Cap ranges (for example 24 months).
  - `Cache::remember` per scope and range for 5–10 minutes.
  - Add the DB-03 indexes.
- **Effort:** M

### PERF-07 Hot-path queries that can't use an index
- **Severity:** High
- **Location:**
  - **(a) Notifications.** `Website/Backend/app/Services/NotificationService.php:33-36,59-64` filter on `user_id = ? OR is_global = 1`. `is_global` is never set to true anywhere and has no index, so the OR forces a full scan of `notifications` on every list and unread-count call. The unread count backs the notification bell (`Website/Backend/routes/api/v1/api.php:212`).
  - **(b) Work-order detail.** `Website/Backend/app/Models/WorkOrder.php:327-337` filters `system_logs` by JSON paths, and only `action` is indexed. Every corrective work-order detail view calls it (`Website/Backend/app/Http/Resources/Dashboard/CorrectiveWorkOrderResource.php:86`).
  - **(c) System-log date filter.** `Website/Backend/app/Http/Controllers/Dashboard/Logs/SystemLogController.php:26-31` uses `whereDate(created_at)`, which can't use a range scan.
- **Problem:** Each of these predicates rules out any index, so the query scans the whole table.
- **Evidence:**
  ```php
  $subQuery->where('user_id', $user->id)->orWhere('is_global', true);
  ->where('new_values->reference->type', self::class)
  ->where('new_values->reference->id', (int) $this->id)
  ```
- **Impact:** These queries slow down steadily as `notifications` and `system_logs`, the two fastest-growing tables, keep growing. The bell runs on every page load and the JSON scan on every work-order detail view.
- **Fix:**
  - (a) Remove the OR or implement global notifications separately, and add the DB-03 notifications index.
  - (b) Get notification ids through the indexed morph (`Notification::where('reference_type', WorkOrder::class)->where('reference_id', $id)->pluck('id')`), then query `system_logs` with `subject_type = Notification` and `subject_id IN (…)` (index `system_logs_subject_created_idx`). Alternatively, persist reference columns on `system_logs`.
  - (c) Use `whereBetween('created_at', [$start->startOfDay(), $end->endOfDay()])` and add an index on `created_at`.
- **Effort:** S

### PERF-08 Search relies on non-sargable LIKE and correlated EXISTS subqueries
- **Severity:** Medium
- **Location:** `Website/Backend/app/Support/WorkOrderLocationSearch.php:30-62`. Other examples: `Website/Backend/app/Support/TranslatableSearch.php:36-49`, `Website/Backend/app/Http/Controllers/Dashboard/OpenPpms/OpenPpmController.php:536-550` and `Website/Backend/app/Services/DashboardCardService.php:405-440`.
- **Problem:**
  - Each search does 4 × `LOWER(col) LIKE '%x%'` plus 3–6 `orWhereHas` subqueries.
  - `TranslatableSearch` also adds `JSON_VALID` and two `JSON_EXTRACT`s per column, even on plain varchar columns such as `serial_number`.
  - OR grouping is correct.
- **Evidence:**
  ```php
  TranslatableSearch::whereLike($q, 'wo_number', $searchKey);
  ...
  $q->orWhereHas('unit', ...); $q->orWhereHas('building', ...); $q->orWhereHas('site', ...);
  ```
- **Impact:** Each search fully scans the site's work orders and runs subqueries per row.
- **Fix:**
  - Try a prefix match on `wo_number` first, which uses the unique index.
  - Use stored generated columns `name_en`/`name_ar` with a case-insensitive collation, plus an index or FULLTEXT.
  - Replace `orWhereHas` with joins.
  - Enforce a minimum term length.
- **Effort:** M

### PERF-09 Synchronous, in-memory exports for assets, incidents, sites and companies
- **Severity:** Medium
- **Location:** `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:86-110` with `Website/Backend/app/Exports/AssetDataExport.php:16-19`. The same pattern is used by `IncidentDataExport`, `SiteDataExport` and `CompanyExport`.
- **Problem:** These exports load all matching rows plus relations through `list()` and build a full PhpSpreadsheet object in memory, inside the HTTP request. The streaming writer already used elsewhere isn't used here.
- **Evidence:**
  ```php
  $assets = $this->assetService->list(withRelations: ['site.company', 'category.parent.parent'], ...);
  $path = $this->assetDataExport->build($assets);
  ```
- **Impact:** Large tenants hit memory and time limits.
- **Fix:** Reuse `StreamingXlsxWriter` with `chunkById`, and offer the queued `ExportBatch` flow.
- **Effort:** M

### PERF-10 Status transitions use check-then-act and reload the model repeatedly
- **Severity:** Medium
- **Location:**
  - `Website/Backend/app/Services/WorkOrderService.php:303-354` (`completeOpenPpm`) and `357-403` (`complete`).
  - `WorkOrderService.php:552-594` (`resumeSlaIfOnHold`): a read-modify-write of `sla_frozen_minutes`.
  - `Website/Backend/app/Repositories/BaseRepository.php:362-369`: `update()` already returns `fresh()`, and services call `fresh()` 2–3 more times (`WorkOrderService.php:319,323`).
- **Problem:** State is validated and then written in separate statements, with no lock and no conditional `UPDATE`.
- **Evidence:**
  ```php
  if ($workOrder->completed_at !== null || in_array($workOrder->status, [...])) { throw ... }
  $this->workOrderRepository->update($workOrder, ['status' => CLOSED, 'completed_at' => $now, ...]);
  ```
- **Impact:**
  - Double-submits from the mobile app create duplicate history rows.
  - Frozen SLA minutes can be counted twice.
  - Each transition costs 2–4 extra SELECTs.
- **Fix:** Use a conditional update and check affected rows (`WorkOrder::whereKey($id)->where('status', $expected)->update([...])`), or `lockForUpdate()` inside the DB-06 transaction. Remove the redundant `fresh()` calls.
- **Effort:** M

### PERF-11 Push notifications fetch a new OAuth token per device and have no HTTP timeout
- **Severity:** Medium
- **Location:** `Website/Backend/app/Services/FirebaseService.php:31,141-150,60-68`, called once per token from `Website/Backend/app/Listeners/NotificationListener.php:104-125`.
- **Problem:** Every `send()` builds a Google client and performs a JWT assertion exchange. Tokens are valid for an hour but are never reused. The curl call sets no `CURLOPT_TIMEOUT` or `CURLOPT_CONNECTTIMEOUT`.
- **Evidence:**
  ```php
  $accessToken = self::getAccessToken();     // per send()
  $client->fetchAccessTokenWithAssertion();
  ```
- **Impact:** Each push makes 2 HTTPS round trips. A slow FCM endpoint can hang a queue worker.
- **Fix:** `Cache::remember('fcm_token', 3300, …)` and set 5–10 s curl timeouts.
- **Effort:** S

### PERF-12 Queue topology and operations
- **Severity:** Medium
- **Location:**
  - Every job runs on `default`; the only explicit `onQueue('default')` calls are at `Website/Backend/app/Http/Controllers/Dashboard/Sites/SiteController.php:221` and `Website/Backend/app/Http/Controllers/Dashboard/OpenPpms/OpenPpmController.php:147`.
  - `Website/Backend/config/queue.php:16,56,85`.
  - `Website/Backend/bitbucket-pipelines.yml` (deploy_script).
  - `Website/Backend/app/Listeners/NotificationListener.php:186`.
- **Problem:**
  - Import chunk storms and exports of up to an hour (`Website/Backend/app/Jobs/GenerateSiteFullExportJob.php:25`) share workers with notification and audit-log jobs.
  - `retry_after` is 3700 s, so a crashed short job isn't retried for about an hour.
  - The default connection is `sync` (in `.env.example` as well). If production keeps that, every "queued" listener runs inside the HTTP request: FCM calls, mail rendering and broadcasts.
  - The deploy script never runs `horizon:terminate` or `queue:restart`, so workers keep running stale code.
  - `NotificationListener` catches every `Throwable`, so failed deliveries are never retried.
- **Evidence:**
  ```php
  'default' => env('QUEUE_CONNECTION', 'sync'),
  'retry_after' => 3700,
  ```
- **Impact:** Notifications are delayed during imports and stale code runs after each deploy.
- **Fix:**
  - Use separate queues (`notifications`, `default`, `imports`, `exports`) with Horizon supervisors.
  - Give long jobs their own connection so they can have their own `retry_after`.
  - Add `php artisan horizon:terminate` to the deploy.
  - Let the listener fail and retry (`$tries`, `$backoff`).
- **Effort:** S

### PERF-13 The repository cache layer is dead code but still runs Redis KEYS on every write
- **Severity:** Medium (only applies when `CACHE_DRIVER=redis`)
- **Location:** `Website/Backend/app/Repositories/BaseRepository.php:128-146`, called from `create`, `update`, `delete` and sync (lines 348-418). `generateCacheKey` is at lines 103-120.
- **Problem:**
  - `$useCache` defaults to false and is never enabled, yet every write runs `Redis::keys("table_<name>*")`. KEYS is O(N) and blocks Redis, which Horizon also uses.
  - The pattern lacks the cache prefix, so it never matches real cache keys anyway.
  - Cache keys `json_encode` closures, which all encode to `{}`. If caching were ever switched on, one user's site-scoped list would be served to another user.
- **Evidence:**
  ```php
  $keys = Redis::keys("{$baseKey}*");
  if (! empty($keys)) { Redis::del($keys); }
  ```
- **Impact:** Redis latency spikes under write load, and enabling the cache later would leak data.
- **Fix:** Delete the caching code, or rewrite it with cache tags and keys that include the user and scope.
- **Effort:** S

### PERF-14 Minor repeated queries
- **Severity:** Low
- **Location:**
  - `Website/Backend/app/Services/SystemLogService.php:56-58`: a site→company lookup per log.
  - `Website/Backend/app/Models/User.php:322-336` (`getAssignedSiteIdsForListing`): queries memberships on every call, is not memoised and has about 33 call sites.
  - `Website/Backend/app/Services/WorkOrderService.php:65-66`: `User::find` twice.
  - `Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:85,124`: `count()` then `get()`.
- **Problem:** The same rows are re-queried within one request.
- **Impact:** Extra queries that add up on busy endpoints.
- **Fix:** Memoise on the model instance, cache the site→company map per request, and reuse loaded collections.
- **Effort:** S

## Needs confirmation

1. **Production `CACHE_DRIVER` and `QUEUE_CONNECTION`.** The code defaults are `file` and `sync`. Production values decide PERF-12 (listeners running in-request), PERF-13 (KEYS cost), whether the PPM `Cache::lock` holds across servers, and whether spatie permission-cache invalidation reaches every server. Confirm with the production `.env` or `php artisan about`.
2. **Number of servers running `schedule:run`.** `Website/Backend/app/Console/Kernel.php:18-21` has no `onOneServer()`. With more than one server on the file cache, PPM generation and the daily/weekly summaries run once per server. Confirm from the deployment topology or cron.
3. **Whether `seed:super-admin` or `db:seed` (UserSeeder) ever ran in production, and whether those passwords were changed** (DB-02). Check `users.updated_at`/`password` for the seed accounts.
4. **Whether every frontend and mobile list call sends `page`** (PERF-01). The web notifications panel does; other screens were not checked because the frontend is out of scope. Confirm from access logs: list endpoints without `page`.
5. **Real table sizes and EXPLAIN plans** for the `work_orders`, `notifications` and `system_logs` queries cited in DB-03 and PERF-07, and the MySQL version (8.0.13+ is needed for the functional or generated-column options in DB-05 and DB-13).
6. **Spatie internals.** `vendor/` was still being installed by another reviewer, so the spatie source could not be read. PERF-02(d)'s per-user query relies on spatie 6.24's `getAllPermissions()` calling `loadMissing('roles','roles.permissions')`. Confirm with a query log on `GET /users`.
7. **Carbon month overflow** (DB-08). This is the documented Carbon 2 default. A one-line unit test (`Carbon::parse('2026-01-31')->addMonth()`) would prove it in this codebase.

## Commands run

- `ls` on app, migrations, seeders and factories: 111 migrations, 29 seeders, 1 factory (UserFactory).
- Bulk `grep -n -v` read of all 111 migration files: full FK, cascade, index and column inventory.
- `grep "->index(|->unique(|ADD INDEX"` over migrations: about 45 index statements; none on `work_orders.status`, `work_order_type`, `created_at` or `completed_at`.
- `grep "use SoftDeletes"` over Models: every business model except SystemLog, ImportBatch and ExportBatch uses soft deletes.
- `grep forceDelete|force_delete` over Http and Services: no controller enables force delete.
- `grep DB::transaction|lockForUpdate|Cache::lock` in `app/`: 5 transactions, 0 `lockForUpdate`, 1 cache lock.
- `grep "->list("` in Http: 26 list endpoints depend on optional pagination.
- `grep "systemLogs.actor"` in controllers: 14 eager loads of full audit logs.
- `grep useCache|Cache::|remember(` in `app/`: repository caching never enabled; no `Cache::remember`.
- `grep IOFactory::load|setReadFilter` in Imports: 7 importers load the full workbook; 4 use the read filter.
- `grep whereDate(` in `app/`: 9 occurrences.
- `grep is_global` in `app/`: the flag is only ever read, never set to true.
- `git log` on migrations: history squashed into a single initial commit, so edits can't be traced through git.
- `grep` of `Website/Backend/composer.lock`: laravel/framework 10.50.0, spatie/laravel-permission 6.24.0, nesbot/carbon 2.73.0, laravel/horizon 5.45.5.
- Attempted to read `vendor/spatie/laravel-permission`: the directory was incomplete (install in progress by another reviewer), so it was skipped.
