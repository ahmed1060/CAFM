# V7 / CAFM Industrial: database changes on this branch

Every change this branch makes to the database is listed here. **Rule:** a change to the database is a new migration file plus an entry on this page, in the same commit. Old migrations are never edited.

The schema itself lives in the migration files (`Website/Backend/database/migrations/`). `php artisan migrate` on any database applies the ones it has not run yet, in date order.

## Migrations added (in the order they run)

| # | File | Step | What it does | Rollback |
|---|---|---|---|---|
| 1 | `2026_12_09_100000_create_production_lines_table.php` | S1 | New table `production_lines` | Drops the table |
| 2 | `2026_12_09_100100_add_industrial_fields_to_assets_table.php` | S1 | 7 new columns on `assets` | Drops the 7 columns and their keys |
| 3 | `2026_12_13_100000_add_require_machine_scan_to_sites_table.php` | S2 | `sites.require_machine_scan` | Drops the column |
| 4 | `2026_12_13_100100_add_machine_source_to_work_orders_table.php` | S2 | `work_orders.machine_source`, `work_orders.machine_note` | Drops the 2 columns |
| 5 | `2026_12_13_110000_create_work_order_parts_table.php` | S3 | New table `work_order_parts` | Drops the table |
| 6 | `2026_12_13_110100_copy_legacy_spare_parts_to_work_order_parts.php` | S3 | Copies every row of `work_order_spare_parts_requests` and `work_order_spare_parts` into `work_order_parts` once (data, no schema) | Deletes the copied rows (`legacy_source` set) |
| 7 | `2026_12_13_110200_add_work_order_parts_approve_permission.php` | S3 | New permission `work_order_parts.approve`, given to super admin, admin, site manager, supervisor (adds only, never re-syncs a role) | Deletes the permission |
| 8 | `2026_12_13_120000_add_machine_schedule_to_ppm_plans_table.php` | S4 | `ppm_plans.hours_interval`, `ppm_plans.calendar_every` | Drops the 2 columns |
| 9 | `2026_12_13_120100_add_machine_schedule_to_asset_ppm_plan_table.php` | S4 | `asset_ppm_plan.last_done_at`, `last_done_hours`, `due_hours`, `due_date` | Drops the 4 columns |
| 10 | `2026_12_13_120200_create_asset_meter_readings_table.php` | S4 | New table `asset_meter_readings` | Drops the table |
| 11 | `2026_12_13_120300_add_asset_meters_record_permission.php` | S4 | New permission `asset_meters.record`, given to super admin, admin, site manager, supervisor, technician (adds only) | Deletes the permission |
| 12 | `2026_12_22_100000_grant_mobile_access_permission.php` | 2026-12-22, mobile access | Gives the permission `mobile.access` to every role (adds only, through `RolePermissions::grant()`). Without it the server refuses a mobile login | Takes `mobile.access` away from every role |
| 13 | `2026_12_22_110000_grant_mobile_home_permissions.php` | 2026-12-22, mobile homes | Gives `mobile.supervisor_home` to the supervisor and `mobile.site_manager_home` to the site manager (adds only). Admin and other roles get neither | Takes the two permissions away from those roles |
| 14 | `2026_12_22_120000_add_site_domain_to_sites_table.php` | 2026-12-22, site domain | `sites.site_domain`, default Facility. Then sets Both on every site that holds an Industrial asset that is not deleted (data) | Drops the column |
| 15 | `2026_12_22_120100_add_request_domain_to_work_orders_table.php` | 2026-12-22, site domain | `work_orders.request_domain` (empty on work orders made before it) | Drops the column |
| 16 | `2026_12_23_100000_create_spare_parts_table.php` | 2026-12-23, parts catalog | New table `spare_parts`: the company's catalog, one row per company + maker + part number | Drops the table |
| 17 | `2026_12_23_100100_create_asset_spare_parts_table.php` | 2026-12-23, parts catalog | New table `asset_spare_parts`: a part's place on a machine, unit or component (the machine's parts list) | Drops the table |
| 18 | `2026_12_23_100200_create_spare_part_stocks_table.php` | 2026-12-23, parts catalog | New table `spare_part_stocks`: stock on hand and min stock per part per site (empty = unknown) | Drops the table |
| 19 | `2026_12_23_100250_create_suppliers_tables.php` | 2026-12-23, parts catalog | New tables `suppliers` (per company) and `spare_part_suppliers` (several suppliers per part) | Drops both tables |
| 20 | `2026_12_23_100300_add_spare_part_to_work_order_parts_table.php` | 2026-12-23, parts catalog | `work_order_parts.spare_part_id` (empty for free-text parts) | Drops the column and its key |
| 21 | `2026_12_23_100400_grant_spare_parts_manage_permission.php` | 2026-12-23, parts catalog | New permission `spare_parts.manage`, given to super admin only through `RolePermissions::grant` (adds only) | Takes it back from super admin |
| 22 | `2026_12_25_100000_add_asset_and_location_to_incidents.php` | 2026-12-25, incidents (CLS-05, IC-12) | `incidents.asset_id`, `incidents.building_id`, `incidents.floor_id`, all empty on existing incidents | Drops the three columns and their keys; links chosen since are lost |
| 23 | `2026_12_25_110000_make_checklist_frequency_nullable.php` | 2026-12-25, checklists (CLS-06, IC-13) | `ppm_checklists.frequency` may be empty. Saved values stay and are no longer read | Fills the empty ones (most frequent PPM plan of the checklist, or Monthly), then the column is required again |
| 24 | `2026_12_25_120000_add_work_type_to_work_permits.php` | 2026-12-25, permits (CLS-07, IC-14) | `work_permits.work_type`. **Data:** none; an existing permit stays empty until someone picks its type | Drops the column; types chosen since are lost |
| 25 | `2026_12_25_130000_create_import_rows_table.php` | 2026-12-25, imports (BE-14, IC-16) | New table `import_rows`. **Data:** none; files imported before this are not known to it | Drops the table; a file uploaded again would then be imported again |
| 26 | `2026_12_26_100000_create_spare_part_movements_table.php` | 2026-12-26, warehouse (step 5.1, IC-17) | New table `spare_part_movements`. **Data:** one "opening balance" row for every stock that is known, equal to it | Drops the table; the history is lost, the stock numbers stay |
| 27 | `2026_12_26_100100_add_location_and_return_for_the_warehouse.php` | 2026-12-26, warehouse (step 5.1, IC-17) | `spare_part_stocks.location`; `work_order_parts.quantity_returned`, `returned_by`, `returned_at`. **Data:** none | Drops the columns; shelves and who confirmed a return are lost |
| 28 | `2026_12_26_110000_add_store_keeper_role_and_warehouse_permissions.php` | 2026-12-26, warehouse part 2 (step 5.1, IC-18) | No table. **Data:** the role `store_keeper`; permissions `warehouse.view`, `.move`, `.count` for it, the super admin and every role that has `spare_parts.manage`; `warehouse.view` for the site manager. Only adds. A new installation gets them from the seeder | Takes the three permissions back; deletes the role only when nobody has it |
| 29 | `2026_12_26_120000_add_reorder_notified_at_to_spare_part_stocks.php` | 2026-12-26, warehouse part 3 (step 5.1, IC-19) | `spare_part_stocks.reorder_notified_at`. **Data:** none | Drops the column; after running it again, each site is told once more |
| 30 | `2026_12_26_130000_split_wide_permissions.php` | 2026-12-26, permissions (IC-20) | No table. **Data:** eight permissions (`ppm.export`, `companies.export`, `incidents.export`, `work_permits.export`, `sites.delete_locations`, `sites.edit_sla`, `assets.manage_lines`, `spare_parts.delete`), each given to the super admin and to every role that has the one it came out of. Only adds. A new installation gets them from the seeder | Deletes the eight; the older code asks only for the wide ones, which the roles still have. Which roles they had been taken from is lost |
| 31 | `2026_12_26_140000_open_categories_and_task_groups_and_take_exports_from_technicians.php` | 2026-12-26, permissions (IC-20) | No table. **Data:** `settings.manage_categories` and `settings.manage_task_groups` for the super admin; the technician loses `companies.export`, `ppm.export` and `work_permits.export` | Deletes the two and gives the technician the three exports back |
| 32 | `2026_12_27_100000_let_every_role_report_an_incident.php` | 2026-12-27, incidents (IC-21) | No table. **Data:** `incidents.create` for every role (the technician and the store keeper did not have it); `incidents.view_list` and `incidents.view_details` for the store keeper. Only adds. A new installation gets them from the seeder | Takes them back from the technician and the store keeper only |
| 33 | `2026_12_28_100000_add_platform_access_to_users_table.php` | 2026-12-28, web or mobile per user (IC-23) | `users.web_access`, `users.mobile_access`: boolean, not null, default true, so every existing user keeps both. **Data:** none | Drops the two columns: everyone has both again |

All are additive, except that migration 23 lets one existing column be empty: no existing column is removed, no existing row is rewritten or deleted (the two old spare-parts tables stay, unread, until the V2 release). Every existing asset becomes **facility** through the column default. Migration 14 is the one exception that writes existing rows: it sets `site_domain` to Both on sites that already hold an Industrial asset (owner, 2026-12-22, "ممكن تعمله بوث"), so nothing already there is refused. Every other existing site becomes Facility through the column default. Migration 24 also writes existing rows, but only its own new column.

## New table: `production_lines`

A production line of a site (S1).

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned, PK | no | auto | |
| `site_id` | bigint unsigned, FK → `sites.id` | no | | On delete: cascade (like `assets.site_id`) |
| `name` | json | no | | Translatable `{"en": "...", "ar": "..."}` |
| `code` | varchar(50) | yes | NULL | Short code, e.g. `L1` |
| `sort_order` | smallint unsigned | no | 0 | Order of the lines on the site |
| `created_at`, `updated_at` | timestamp | yes | | |
| `deleted_at` | timestamp | yes | NULL | Soft delete |

Indexes: unique (`site_id`, `code`); index (`site_id`, `sort_order`).

## Changed table: `assets` (7 new columns)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `asset_domain` | tinyint unsigned, indexed | no | **1** | 1 Facility, 2 Industrial (`AssetDomainEnum`). On screen: "Asset Domain" |
| `parent_id` | bigint unsigned, FK → `assets.id` | yes | NULL | Industrial only. On delete: restrict |
| `industrial_level` | tinyint unsigned | yes | NULL | Industrial only: 1 Machine, 2 Unit, 3 Component (`IndustrialLevelEnum`) |
| `production_line_id` | bigint unsigned, FK → `production_lines.id` | yes | NULL | Machines only. On delete: set null |
| `line_area` | varchar(100) | yes | NULL | Machines only, free text, e.g. "Can line" |
| `line_position` | smallint unsigned | yes | NULL | Machines only: order in the line |
| `criticality` | char(1) | yes | NULL | Industrial only: A, B or C (`AssetCriticalityEnum`) |

## Changed table: `sites` (2 new columns)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `require_machine_scan` | boolean | no | **false** | Decision M2: Hard-service requests at this site need the machine's QR scanned (staff may pick with a note). Set through `PUT /sites/{id}/industrial-settings` |
| `site_domain` | tinyint unsigned | no | **1** (Facility) | 2026-12-22: 1 Facility, 2 Industrial, 3 Both (`SiteDomainEnum`). Set when the site is made and on the site forms |

## Changed table: `work_orders` (3 new columns)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `machine_source` | tinyint unsigned | yes | NULL | How the machine got onto the request: 1 scanned, 2 picked from the list; NULL when there is no machine |
| `machine_note` | varchar(255) | yes | NULL | Why a machine was picked instead of scanned (for example a damaged sticker) |
| `request_domain` | tinyint unsigned | yes | NULL | 2026-12-22, decision #11: the request's domain, 1 Facility or 2 Industrial (`AssetDomainEnum`). From the asset, otherwise the site; chosen by the user only on a Both site with no asset. NULL on older work orders |

## Changed table: `incidents` (3 new columns)

| Column | Type | Meaning |
|---|---|---|
| `asset_id` | FK to `assets`, nullable, set to NULL if the asset is deleted for good | The Industrial machine it happened on. Empty on every incident made before it |
| `building_id` | FK to `buildings`, nullable, same rule | Where it happened. Any site |
| `floor_id` | FK to `floors`, nullable, same rule | Always a floor of `building_id` |

`type` stays text and `classification` stays a number: no row is rewritten. `App\Services\IncidentLinks` keeps the rules: the machine is Industrial and at the incident's site, the building is at the site, the floor is in the building; moving the incident to another site clears the links that aren't sent again.

## Changed tables: `ppm_checklists` and `work_permits` (2026-12-25)

| Column | Type | Meaning |
|---|---|---|
| `ppm_checklists.frequency` | tinyint unsigned, now nullable | No longer read or written. How often a checklist runs comes from `ppm_plans.frequency` of the plans that use it |
| `work_permits.work_type` | tinyint unsigned, nullable | The kind of work the permit covers (`WorkPermitWorkTypeEnum`, 1 to 8). Empty on an old permit until someone picks it. `work_permit_tasks.work_type` stays as it was and is not read: on old data it holds an asset category's id |

## New table: `import_rows` (2026-12-25)

One line for each spreadsheet row that made a record: `import_batch_id`, `row`, `fingerprint` (unique: the import type, its site or company, and the row's cells), `record_id`, and `created` (its line in the report). Deleted with its import batch. Only `ImportRowLedger` writes to it.

## New table: `work_order_parts`

One spare part on a work order, corrective or PPM, from the request to the fitting (S3, fix plan 2.D). Replaces the two old tables, which are no longer read or written.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned, PK | no | auto | |
| `work_order_id` | bigint unsigned, FK → `work_orders.id` | no | | On delete: cascade |
| `asset_id` | bigint unsigned, FK → `assets.id` | yes | NULL | The work order's machine, or one of its units or components. On delete: set null |
| `part_number` | varchar(100) | yes | NULL | The maker's number when known |
| `description` | varchar(255) | no | | What the part is (the old `part_name`) |
| `quantity` | decimal(10,2) | no | | Requested, or fitted for a direct use |
| `unit` | varchar(20) | no | `pcs` | pcs, set, m, l, kg |
| `quantity_used` | decimal(10,2) | yes | NULL | Filled at "used"; not more than `quantity` |
| `status` | tinyint unsigned, indexed | no | | 1 requested, 2 approved, 3 issued, 4 used, 5 rejected, 6 cancelled (`WorkOrderPartStatusEnum`) |
| `reason` | text | yes | NULL | Why it is needed |
| `po_number` | varchar(255) | yes | NULL | |
| `estimated_delivery` | varchar(255) | yes | NULL | |
| `decision_note` | varchar(255) | yes | NULL | The rejection reason (or an approval note) |
| `requested_by`, `approved_by`, `issued_by`, `used_by` | bigint unsigned, FK → `users.id` | yes | NULL | Who did each step. On delete: set null. A rejection is recorded in `approved_by` / `approved_at` |
| `requested_at`, `approved_at`, `issued_at`, `used_at` | timestamp | yes | NULL | When |
| `legacy_source`, `legacy_id` | varchar(40), bigint unsigned | yes | NULL | The old table and row a copied part came from |
| `created_at`, `updated_at` | timestamp | yes | | |
| `deleted_at` | timestamp | yes | NULL | Soft delete (copied old rows keep theirs) |

Indexes: (`work_order_id`, `status`); unique (`legacy_source`, `legacy_id`), so the copy never runs twice for a row.

Old tables, kept and no longer used: `work_order_spare_parts_requests` (copied as *requested*), `work_order_spare_parts` (copied as *used*, `quantity_used` = `quantity`).

## Changed table: `ppm_plans` (2 new columns, S4)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `hours_interval` | int unsigned | yes | NULL | Every N running hours |
| `calendar_every` | smallint unsigned | yes | NULL | Every N × `frequency` (6 × Monthly = 6 months) |

A plan with either one set is a **machine-schedule plan**: counted per machine (`asset_ppm_plan` below), never given a `next_due`, so the classic generator `ppm:generate-work-orders` never picks it; `ppm:generate-running-hours` (daily 01:15) and every new reading do. With both empty the plan is classic, as before. The trigger shown is derived: hours only = Running hours, calendar only = Calendar, both = Whichever first.

## Changed table: `asset_ppm_plan` (4 new columns, S4)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `last_done_at` | date | yes | NULL | When this plan's PPM was last done on this asset (first: the plan's start date, or the day the row was first seen) |
| `last_done_hours` | decimal(12,1) | yes | NULL | The machine's counter then (first: its latest reading) |
| `due_hours` | decimal(12,1) | yes | NULL | `last_done_hours + hours_interval` |
| `due_date` | date | yes | NULL | `last_done_at + calendar_every × frequency` |

Used only on machine-schedule plans. Finishing the PPM (status Closed) sets the first two again for that asset only.

## New table: `asset_meter_readings` (S4)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned, PK | no | auto | |
| `asset_id` | bigint unsigned, FK → `assets.id` | no | | The machine (a unit's or component's reading is stored on its machine). On delete: cascade |
| `reading` | decimal(12,1) | no | | Running hours on the counter |
| `read_at` | datetime | no | | |
| `source` | tinyint unsigned | no | | 1 entered, 2 at PPM finish, 3 imported, 4 meter replaced (`MeterReadingSourceEnum`) |
| `work_order_id` | bigint unsigned, FK → `work_orders.id` | yes | NULL | The PPM finished with this reading. On delete: set null |
| `recorded_by` | bigint unsigned, FK → `users.id` | yes | NULL | On delete: set null |
| `note` | varchar(255) | yes | NULL | Required for a replaced meter |
| `created_at`, `updated_at` | timestamp | yes | | |

Index: (`asset_id`, `read_at`).

## New tables: the parts catalog (2026-12-23)

- `spare_parts`: `company_id`, `maker`, `maker_key`, `part_number` (text, as in the file), `part_number_key`, `description`, `description_original`, `category`, `spare_class`, `failure_characteristic`, `rated_life`, `unit`, `created_by`. Unique: company + maker key + part number key.
- `asset_spare_parts`: `asset_id`, `spare_part_id`, `assembly_no`, `assembly_group`, `position`, `place_key` (hash of the three), `quantity` (empty = not given), `unit`, `is_critical`, `electrical_tag`, `process_unit`, `source_document`, `source_page`, `note`, `created_by`. Unique: asset + part + place key. Deleting an asset deletes its rows; a catalog part in use can't be deleted.
- `spare_part_stocks`: `spare_part_id`, `site_id`, `quantity_on_hand`, `min_stock` (both empty = unknown), `is_test_data`, `updated_by`. Unique: part + site.
- `suppliers`: `company_id`, `name`, `name_key`, `phone`, `email`, `note`, `is_test_data`. Unique: company + name key.
- `spare_part_suppliers`: `spare_part_id`, `supplier_id`, `supplier_part_number`, `lead_time`, `is_preferred`, `is_test_data`. Unique: part + supplier.

## New table: stock movements (2026-12-26)

- `spare_part_movements`: `spare_part_id`, `site_id`, `type` (`StockMovementTypeEnum`), `quantity` (plus or minus), `balance_after` (empty = the stock became unknown again), `work_order_part_id`, `reference`, `reason`, `created_by`, `created_at`. A row is never edited or deleted. A stock on hand always equals the sum of its rows. Written only by `App\Services\Industrial\StockService`, so never write `quantity_on_hand` anywhere else.

## How they relate

```
sites 1 ──< production_lines 1 ──< assets (machines)
sites 1 ──< assets
assets (machine) 1 ──< assets (units, components)      via assets.parent_id
assets (unit)    1 ──< assets (components)             via assets.parent_id
work_orders 1 ──< work_order_parts >── 1 assets (the machine, a unit or a component)
assets (machine) 1 ──< asset_meter_readings
ppm_plans 1 ──< asset_ppm_plan (per-machine due point) >── 1 assets
```

A unit or a component does not carry a line: it takes its machine's line and area (the API returns them).

## Rules kept by the application, not by the database

These are checked in `App\Services\Industrial\IndustrialAssetGuard` on every create, update and delete through the API (a 422 says which field):

- A facility asset has no industrial fields.
- An industrial asset has a level. A machine has no parent. A unit's parent is a machine. A component's parent is a machine or a unit.
- The parent and the line are on the asset's own site; the parent is industrial.
- Line, area and position are on machines only.
- An asset with units or components can't be deleted, made facility, moved to another site, or given a level its children don't accept.
- A production line with machines can't be deleted; a line's code is unique on its site.

Spare parts (`App\Services\Industrial\WorkOrderPartService`): a part moves only requested → approved → issued → used, or requested → rejected / cancelled; nothing moves back; a closed work order's parts don't change; the part's asset is the work order's machine or below it.

Running hours (`App\Services\Industrial\RunningHoursSchedule`): a reading never goes below the machine's last one and is never dated before it, except a "meter replaced" reading by staff, which keeps the hours still to run on every plan; one open PPM per plan and machine; a PPM is created when the counter reaches `due_hours` or the day reaches `due_date`, whichever first.

Site domain (`App\Services\Industrial\SiteDomainGuard`, 2026-12-22): an Industrial asset is refused on a Facility-only site; a site that holds Industrial assets can't be made Facility; a request on a Both site with no asset needs `request_domain`; an Industrial request on a Hard department needs its machine. Facility assets are allowed on an Industrial-only site.

Data written straight into the database (SQL, a seeder) skips these rules: load data through the API or the system's templates.

## Data behaviour (no schema change)

| Step | What | One-time command after deploy |
|---|---|---|
| S2 | `assets.status` (Under Maintenance only), `assets.last_maintenance_date` and `assets.next_maintenance_date` are now written by the system from the asset's work orders (`AssetMaintenanceState`) | `php artisan assets:refresh-maintenance-state` (safe to run again; `--site=<id>` for one site) |

## Applying to another database

1. Back up the database.
2. `php artisan migrate --pretend` shows the SQL first; then `php artisan migrate`.
3. To undo the last batch: `php artisan migrate:rollback`.

Checked so far:

| Database | Date | Result |
|---|---|---|
| Empty database (all 113 migrations from zero), local MySQL 8.0.46 | 2026-12-09 | OK, rollback and re-run OK |
| Local dev database `tameer_v7`, migrations 5-7 | 2026-12-13 | OK |
| Local dev database `tameer_v7`, migrations 8-11 | 2026-12-13 | OK |
