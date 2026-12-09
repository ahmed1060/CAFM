# S1: Asset Type (facility / industrial): design for review

Status: **approved by Moez on 2026-12-09** (all five recommendations taken). **Done** (2026-12-09): backend (16 tests) and web screens (checked in the browser on the local system).

## Goal and how we check it

Every asset says whether it is a **facility** asset (building services, as today) or an **industrial** asset (a production machine and its parts). The value decides which fields and screens show. The running-hours PPM (S4) and the line screens (S5) build on it.

Done when:

1. Every existing asset is `facility` after the migration, and the existing asset tests and screens behave exactly as before (regression tests).
2. An industrial asset can be created, edited, listed and filtered on the web with its line, position, criticality and parent machine.
3. Wrong data is refused by the backend (not only by the form): industrial fields on a facility asset, a parent on another site, a parent that would make a loop.

## What the code has today (read 2026-12-09)

- `assets`: no parent, no line, no criticality. Location is site-level on purpose (owner, 2026-11-30, C2 withdrawn).
- `assets.service_class`: Soft / Hard (`ServiceClassEnum`). This is the kind of **service**, not the kind of asset. It stays as is.
- The category tree has three levels: **Category → Sub Category → Type**, and the forms already label the third level "Type" (`asset_type_id` in the PPM checklist form, `modals.form.type` in the asset form). So a new field shown as "Asset Type" would sit next to a field already called "Type" (see Q1).
- PPM plans link to assets through `asset_ppm_plan`.

## What V7's data needs (System Data Pack, Assets sheet, 314 rows)

| Level | Rows | PPM tasks attached |
|---|---:|---:|
| Machine (Depalletiser, Can Filler, Can Seamer...) | 23 | 657 |
| Unit (a unit of a machine) | 10 | 67 |
| Component (named in the maintenance tables) | 281 | 0 |

Every row has a **Line** (Line 1) and an **Area** (Can line, End of line, Process, Utilities). Criticality and hour-meter readings are empty until V7 gives them.

## Proposed data model (all additive)

### New table `production_lines`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | |
| `site_id` | FK `sites`, cascade on delete like assets | A line belongs to one site |
| `name` | json (en/ar) | Translatable like other names, e.g. "Line 1" |
| `code` | varchar(50), nullable | Short code, e.g. `L1` |
| `sort_order` | smallint, default 0 | Order of lines on the site |
| timestamps, soft deletes | | |

Unique: (`site_id`, `code`) when the code is given.

### New columns on `assets` (all nullable or with a default)

| Column | Type | Rule |
|---|---|---|
| `asset_domain` | tinyint, **default 1 (facility)**, indexed | New enum `AssetDomainEnum`: 1 Facility, 2 Industrial. Name: see Q1 |
| `parent_id` | FK `assets`, nullable, **restrict on delete** | Industrial only. Same site, no loops, parent is industrial |
| `industrial_level` | tinyint, nullable | Industrial only: 1 Machine, 2 Unit, 3 Component. A Unit's parent is a Machine; a Component's parent is a Machine or a Unit. A Machine has no parent |
| `production_line_id` | FK `production_lines`, nullable, set null on delete | Industrial only; the line's site must equal the asset's site |
| `line_area` | varchar(100), nullable | Industrial only; free text such as "Can line", "End of line" |
| `line_position` | smallint, nullable | Industrial machines only: order in the line (the line dashboard in S5 uses it) |
| `criticality` | char(1), nullable | Industrial only: A / B / C |

A child (Unit or Component) takes its line and area from its machine; the API returns them, and the form does not ask for them again.

Hour meters and readings are **not** in S1: they come with S4 (`asset_meter_readings`, the plan's trigger, hours due per asset).

### Backend changes

| File | Change |
|---|---|
| New migrations (2) | `production_lines`; the asset columns above. Existing rows get `asset_domain = 1` by the default |
| New `App\Enums\AssetDomainEnum`, `IndustrialLevelEnum` | Values and labels (en/ar) |
| New `ProductionLine` model, controller, requests, resource; routes under the same auth and site scoping as assets | List/create/update/delete lines of a site. Permission: viewing lines with `assets.view_list`, changing them with `assets.edit` (no new permission, no role change) |
| `Asset` model | `$fillable`, casts, `parent`, `children`, `productionLine` relations, `asset_domain` and `production_line_id` filterable |
| `StoreAssetRequest`, `UpdateAssetRequest` | Rules above. Industrial fields on a facility asset are refused (422), not silently dropped |
| `AssetResource` (dashboard) | Adds the new fields, the parent's id and name, and the line |
| Tests (new files) | See "How we check it"; one test per refusal rule |

Asset template import and export get the new columns in **S6**, with V7's data, so S1 does not touch them.

### Web changes

| Screen | Change |
|---|---|
| Register asset (step one) and Edit asset | A **Facility / Industrial** switch at the top, Facility by default. Industrial shows: Level, Parent (machines and units of the same site), Line, Area, Position in line, Criticality. Facility shows the form exactly as today |
| Assets list | Filter by Facility / Industrial and by line; a column with the domain |
| Asset details | For industrial: line, level, parent (link), and its children |
| Site details | A small "Production lines" section (add, rename, order) |

The mobile app does not change in S1.

## Decisions (Moez, 2026-12-09: the recommendation in every row)

| # | Question | Decision |
|---|---|---|
| **Q1** | **Name on screen.** The form already has "Type" (the third category level). Call the new field "Asset Type" anyway, or something else? | Show it as **"Asset Domain: Facility / Industrial"** (AR: «نوع النشاط: مرافق / صناعي») so users don't mix it with the category's Type. In the code: `asset_domain` |
| **Q2** | **Machine → Unit → Component** in S1, or machines only for now? | **In S1.** V7's 657 + 67 PPM tasks sit on machines and units, and the 281 components are already listed. Adding the parent later means migrating data twice |
| **Q3** | **Lines as a table** per site, or a free-text line name on the asset? | **A table** (`production_lines`): the line dashboard (S5) needs the line's order and its machines in order, and typos in free text would split one line in two |
| **Q4** | **Criticality** A/B/C on industrial assets only, or on all assets? | **Industrial only for now**; it can open to facility later with no migration (the column is already there) |
| **Q5** | Who manages production lines? | Whoever has `assets.edit` (as granted on live today); no new permission |

## Who does what

| Part | Who |
|---|---|
| Migrations, enums, model, requests, resource, tests | Moez / Claude |
| Web screens (form switch, list filter, details, site lines) | Moez / Claude (Arafa reviews) |
