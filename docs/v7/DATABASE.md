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

Both are additive: no existing column is changed or removed, no existing row is rewritten. Every existing asset becomes **facility** through the column default.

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

## Changed table: `sites` (1 new column)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `require_machine_scan` | boolean | no | **false** | Decision M2: Hard-service requests at this site need the machine's QR scanned (staff may pick with a note). Set through `PUT /sites/{id}/industrial-settings` |

## Changed table: `work_orders` (2 new columns)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `machine_source` | tinyint unsigned | yes | NULL | How the machine got onto the request: 1 scanned, 2 picked from the list; NULL when there is no machine |
| `machine_note` | varchar(255) | yes | NULL | Why a machine was picked instead of scanned (for example a damaged sticker) |

## How they relate

```
sites 1 ──< production_lines 1 ──< assets (machines)
sites 1 ──< assets
assets (machine) 1 ──< assets (units, components)      via assets.parent_id
assets (unit)    1 ──< assets (components)             via assets.parent_id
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
