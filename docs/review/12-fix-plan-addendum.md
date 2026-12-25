# Fix Plan: Work-Order Type & Department, and the System-Wide Sweep

This plan covers the 74 findings in:

- [`08-work-order-type-department.md`](08-work-order-type-department.md) (`WO-*`)
- [`09-sweep-backend-integrity.md`](09-sweep-backend-integrity.md) (`INT-*`)
- [`10-sweep-classifications.md`](10-sweep-classifications.md) (`CLS-*`)
- [`11-sweep-forms-notifications.md`](11-sweep-forms-notifications.md) (`FRM-*`)

It also includes the requested **new feature: a department for PPMs** (section 3), the **V2 environment and server hardening** from the production checks (1.I), and the **V2 release checklist** (section 7).

**Scope (owner, 2026-11-30): this plan builds V2.** The live system (V1) keeps running under the vendor until V2 is released. Live problems are reported to the vendor (`15-production-findings.md`, section 1) and designed out of V2.

It follows the project's three development phases:

| Phase | Name |
|---|---|
| 1 | Fix, enhance and stabilize the system |
| 2 | Prepare the system for the new modules |
| 3 | Implement the new modules |

All 74 findings are planned below, each exactly once. The checklist in section 6 can be used to track them.

**Effort:** S = under half a day · M = half a day to 2 days · L = more than 2 days. Workstream totals are rough developer-day ranges, including tests.

---

## 1. Decisions needed before coding

These choices change the design of several workstreams, so the owner should confirm them first.

| # | Decision | Options | Recommendation |
|---|---|---|---|
| D1 | **What routes a work order to a team:** department or service type? | (a) Department; service type only sets the SLA · (b) Service type; drop departments · (c) Keep both and link them | **(c):** keep departments as the routing unit and add a *department ↔ service type (↔ maintenance category)* mapping. The requester picks the type; the system proposes the department and only allows departments that serve that type. |
| D2 | **Are departments per company or global?** | Global (today) · Per company | **Per company:** `departments.company_id`, with today's rows copied to each company that uses them. |
| D3 | **Where does a PPM's department live?** | Plan · Asset · Checklist · Per work order | **On the plan.** Every generated work order inherits it. A machine that needs two disciplines gets one plan per discipline. A per-asset override can come later. |
| D4 | **Do company admins see only their departments' work orders?** | Department-scoped (today) · Whole company | **Whole company.** Admins manage the company. Department scope then applies only to supervisors (and technicians for assignment). |
| D5 | **Legacy data without a department** (correctives with NULL department, all PPM plans) | Leave NULL · Backfill by rule · Assign by hand | **Backfill by an agreed rule, then assign the rest by hand.** Make the field required only once the "missing department" report is empty. |
| D6 | **Who may execute a work order?** | Permission only · Permission + "assigned to me" | **Both.** A new `work_orders.execute` permission plus a policy that lets a technician act only on work orders assigned to them, for corrective and PPM alike. |

### Decision log (owner answers, 2026-11-23)

| # | Status | Decision and its effect on this plan |
|---|---|---|
| D1 | **Decided (revised 2026-11-29): merge service type into Department** | The owner sees "Work Order Type" (service type) and department as the same thing. They become **one per-company, editable list called "Department" on screen**, each department with its own editable **categories** (replacing the fixed Maintenance categories). The department decides the SLA, visibility, assignment, notifications and reports. **Each site ticks which departments it offers** (all by default). The fixed service-type list disappears; old records keep their value for history. Built in Phase 1 (1.C step 9). This replaces option C (linking), and Phase 2's "service types into a table" is no longer needed. **No staff-only (hidden) departments** (owner, 2026-11-29): the system is for internal use, and client users exist for transparency, so every department a site offers is visible on client request forms. |
| D2 | **Agreed: per company** | Departments get a `company_id`. Because PPM departments (1.D) and department-scoped admins (D4) build on this, **per-company departments move from Phase 2 (2.A) into Phase 1 (1.C step 8)**. |
| D3 | **Agreed: on the plan** | Each PPM plan has one department, inherited by its generated work orders. A machine needing two trades gets one plan per trade. |
| D4 | **Decided: admins stay department-scoped** (today's behaviour) | Admins need at least one department (1.C step 7). `WorkOrderVisibility` scopes admins exactly like supervisors (1.D step 2). Notifications and summaries go to admins *of the work order's department* (1.D step 4, 1.G step 2). Site managers and the super admin keep site-wide or global visibility. |
| D5 | **Decided: everything existing is Maintenance** | The backfill sets the Maintenance department on every corrective with a NULL department, every PPM plan and every open PPM. The initial department ↔ service-type mapping (D1) sends every type to Maintenance, so nothing changes for users until a company adds more departments. |
| D6 | **Decided: option 2** (owner confirmed 2026-11-26: the on-behalf reason is mandatory; clients close or reopen only requests they reported) | One `work_orders.execute` permission for both work-order types. Technicians act only on work assigned to them. Supervisors, site managers and admins may act **on behalf** of the assignee (`work_orders.act_on_behalf`), with a mandatory reason saved in the status history and system log. There's no self-claim of unassigned work. Clients may close or reopen only requests they reported. Built in 1.A step 1. |

---

## 2. Phase 1: fix, enhance and stabilize

Order of work: **1.A first**, because it unblocks core workflows. Then 1.B and 1.C in parallel. 1.D (PPM departments) after 1.A and 1.C. 1.E–1.H in any order. **1.I (V2 environment) starts early**, because staging and CI are needed to test everything else.

### 1.A Unblock the core workflows (Critical), about 5–8 days

**Before coding,** capture production role permissions (step 0) and list admins with zero site memberships. These two checks confirm how severe CLS-01, WO-03 and INT-01 are in production.

| Step | Change | Closes | Effort |
|---|---|---|---|
| 0 | **Align the seeded roles with production (owner request).** *Status 2026-11-26: (a), (b) and the report part of (e) done for all five roles (see [`13-roles-and-permissions.md`](13-roles-and-permissions.md)); (c), (d) and the matrix test still to do. R8 (owner, 2026-11-29): clients must not complete PPMs, so `work_orders.edit` is removed from the client_user seed; **untick it in production on the Roles screen** (D6 closes it permanently). R1–R7, R9 and R10 are confirmed as intended.* (a) Capture each role's permissions in production: the owner's Roles-screen screenshots, or exactly with `SELECT r.name AS role, p.name AS permission FROM roles r JOIN role_has_permissions rp ON rp.role_id = r.id JOIN permissions p ON p.id = rp.permission_id ORDER BY 1, 2;`. (b) Update `PermissionEnum::forAdminRole()` … `forClientUserRole()` to match production, plus the D6 changes from step 1, so a fresh install gets the same roles as production. (c) Make `RolePermissionSeeder` **non-destructive**: on an existing install it only adds missing permissions (`givePermissionTo`) and never `syncPermissions` over customised roles, which also closes the DB-10 risk. A full reset only happens on a fresh database or with an explicit `--reset` option. (d) Apply any production-vs-seed difference to existing environments through an idempotent migration. (e) Add a test that checks the seeded role ↔ permission matrix against a documented table, and update the roles table in the review report to production reality. Re-rate CLS-01, FRM-01, WO-03 and FRM-02 if production differs. | Owner request; DB-10 | S–M |
| 1 | **Execution model (D6, option 2).** (a) New permissions `work_orders.execute` (respond, start, hold, resume, complete, tick tasks, log parts) and `work_orders.act_on_behalf`. Use them, plus `work_orders.assign`, in **both** the corrective and PPM controllers (`CorrectiveWorkOrderController`, `OpenPpmController`, `WorkOrderController`), replacing `corrective_requests.change_status`/`set_on_progress` and `work_orders.edit` for these actions. (b) A `WorkOrderPolicy::execute` that allows the assignee, or a user with `act_on_behalf` who can see the work order (site + department, D4). (c) An on-behalf action requires a `reason`, written to the status history and system log as "by X on behalf of Y". (d) Clients may close or reopen only requests they reported (`reported_by`/`created_by`); staff with `corrective_requests.close` keep full access. (e) A **migration** (not the role seeder, DB-10) grants `execute` to technician, supervisor, site manager and admin, `act_on_behalf` to supervisor, site manager and admin, and `assign` to supervisor and site manager, without touching other customised permissions. Add the new permissions to the Roles screen groups. | CLS-01, FRM-01 | M–L |
| 2 | **Unblock clients now (D1):** add `GET /departments/options` (id, name, categories; active, the actor's company, **offered at the actor's site**) and allow it for every role that can create a request, client_user included. Use it on the web and mobile request forms. Until the merge (1.C step 9) ships, the backend fills the company's Maintenance department (D5) when a client form sends none. | WO-03, FRM-02 | S |
| 3 | **Fail closed on site scoping:** an empty site list with no current site returns nothing (`whereRaw('0=1')`). Give admins a `company_id` and scope them by `sites.company_id`, or attach every company admin to each new site in `SiteService::create`. | INT-01 | S–M |
| 4 | Add feature tests per role for each mobile and web action touched above: technician executes a PPM, supervisor assigns a PPM, client creates a request, and a new company admin sees only their own company. | All of 1.A | M |

**Done when:** a seeded technician can complete a PPM on mobile, a supervisor can assign one, a client user can submit a request on mobile, and an admin of a new company sees only that company.

### 1.B Make the clients and the backend agree, about 5–8 days

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Web "Complete order": send `notes` instead of `note`. | FRM-03 | S |
| 2 | Mobile "PPM on hold": send `remarks` instead of `on_hold_comments`, and validate both dialog fields. | FRM-04 | S |
| 3 | Edit forms for incidents and assets: send only new uploads plus `removed_media_ids[]`. The backend syncs media and ignores URLs that are already attached. | FRM-05 | M |
| 4 | One password policy (`Password::defaults()`) for register, change, reset and user create/update, mirrored on both clients. | FRM-07 | S |
| 5 | Asset "Notes": add the column and resource field, or remove it from the UI. | FRM-08 | S |
| 6 | Site settings: show the zone and building counts read-only and stop sending them. | FRM-09 | S |
| 7 | Site on create and update: honour the requested `site_id` when `Gate::allows('access-site')`, otherwise use the current site. Authorize `site_id`/`company_id` the same way on every update, and hide site pickers that would be ignored. | FRM-10 | M |
| 8 | User edit: `sometimes|required` for email, first name and last name. | FRM-11 | S |
| 9 | Work-permit edit: carry task `id` and `work_type` through the form; validate `work_type` with `Rule::in`. | FRM-12 | S |
| 10 | Mobile task tick: keep `notes` (`nullable|string|max:1000`) and update it only when sent. | FRM-13 | S |
| 11 | Bulk user activation: rotate the password only for accounts created without one. | FRM-20 | S |
| 12 | **Excel only (owner, 2026-11-30):** exports are already `.xlsx`; imports accept Excel only. Change the default `accept` in `BaseImportDialog.tsx` and the 6 import forms that pass `.csv` to `".xlsx,.xls"`, and keep the backend's `mimes:xlsx,xls`. | FRM-21 | S |
| 13 | Field-by-field rules: the backend FormRequest is the source of truth and both clients mirror it, including max lengths and ranges. Derive `reported_by` on the server. | FRM-24, FRM-25 | M |

*Server side done in P1-23 (15 Dec 2026): steps 3, 4, 5, 7 (create), 8, 9, 10 and the server half of 13; steps 1 and 2 needed no server change and now have saved-value tests; step 11 was done by SEC-17. Client steps open (Track B).*

**Done when:** each field in the comparison tables in `11-sweep-forms-notifications.md` has the same rule on web, mobile and backend, and there's a test per renamed field that checks the value is actually saved.

### 1.C Corrective type and department integrity, about 16–22 days

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | A corrective **always has a department** (after the merge, the department *is* its type). `department_id` is required and must be active, of the actor's company and offered at the request's site; the category, if sent, must belong to that department. Backfill existing NULL-department correctives with Maintenance (D5). | WO-02 | S |
| 2 | On update: recompute SLA targets when the department or priority changes. Clear the category when it doesn't belong to the new department. When the department changes, re-check the assignee (unassign if they don't belong) and only allow departments the actor belongs to and the site offers. Use the same rule objects on create and update, add `Rule::in` for `priority` on create, and fix `===` vs `==` in `requiredIf`. | WO-04 | M |
| 3 | Only users with `corrective_requests.change_priority` may change priority. | FRM-26 | S |
| 4 | **Missing SLA:** fall back to a company default or block creation when `require_sla_configuration` is on. Show "No SLA" as its own bucket in reports instead of "on time". Fix re-creating a deleted SLA row. | WO-05, INT-10 | S |
| 5 | Add permission middleware to `assignDepartments`, check that the actor may manage the target user, and allow only departments of the same company. | WO-07 | S |
| 6 | Resolve `site_id` **before** validation (`prepareForValidation`), then check the building/floor/unit chain and `asset.site_id` against it. | WO-09 | S |
| 7 | Require at least one active department for admin (D4), supervisor and technician, on create and on role change. `assignDepartments` always syncs, and users without a department see an explicit "no department" state. | INT-08 | S |
| 8 | **Departments per company (D2):** add `departments.company_id`. The migration copies today's rows to each company that uses them (in practice "Maintenance", per D5) and rewires `work_orders.department_id`, `users.department_id` and `department_user`. Scope every lookup by the actor's company, let only that company's admins (and the super admin) manage them, validate `department_id` as same-company, active and not deleted, and show only active departments in dropdowns. | WO-06 | M |
| 9 | **Merge service type into Department (D1, revised).** (a) Departments (per company, step 8) gain a code, a Soft/Hard class and active flag.<br>(b) New `department_categories` table (per department, en/ar names, active), editable in Settings → Departments. It replaces `MaintenanceCategoryEnum`, seeded with today's 7 Maintenance categories under the Maintenance department.<br>(c) New `department_site` availability: each site ticks the departments it offers, all by default. Request forms and pickers show only offered departments.<br>(d) Work orders: `department_id` (required) + `department_category_id`. The old `service_type` and `maintenance_category` columns stay read-only for history and are no longer written or read by new code (19 backend files reference them today).<br>(e) SLA: `site_service_slas` keyed by site + department + priority; existing rows migrate from service type to the same-named department per company; the SLA screen picks a department.<br>(f) Reports, analytics, dashboards and exports group by department; Soft/Hard comes from the department.<br>(g) Web and mobile: remove the hard-coded type and category lists (3 web files, 5 mobile files) and load departments and categories from `GET /departments/options`. Screen labels become **Department** and **Category**.<br>(h) Data migration: create each company's departments for the service types it uses (Maintenance already exists, D5) and copy categories; a one-off report lists work orders whose old service type doesn't match their department, for the owner to decide. | WO-01, CLS-03, CLS-12 (departments and categories) | L |

**Done when:** a request can't be created without a department, edits keep SLA and assignee consistent, and only authorized users can change departments.

### 1.D New feature: department routing for PPMs, about 10–15 days

This is the detailed design in **section 3**. It closes the PPM side of the department problem and makes visibility, assignment and notifications follow one rule for both work-order types.

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Add a department (and optional category) to PPM plans and copy them onto the work orders they generate (section 3, steps B1–B5). The generator stops stamping every PPM as Maintenance/Medium. | New feature; CLS-02 | M–L |
| 2 | One visibility service, `WorkOrderVisibility::scope($query, $user)` (site + department; admins and supervisors department-scoped per D4), used by **every** list, count, show and action for both work-order types: dashboards, analytics, supervisor endpoints, open PPMs and exports. | CLS-04 | M |
| 3 | One `AssignableTechnicianRule`: active, technician role, member of the work order's site, in its department. Used by corrective assign, PPM assign, bulk assign and every technician picker. | INT-06, FRM-14 | S |
| 4 | Notifications follow the same rule. New corrective → site managers, plus supervisors and admins of its department (D4). Generator run → one digest per site and department to users with `work_orders.assign`. Delete or rescope the dead `WorkOrderCreated` listener. | WO-08, FRM-16 | M |

**Done when:** every PPM plan and open PPM has a department, supervisors see and assign only their departments' PPMs and correctives, and lists, counts, dashboards and notifications agree.

### 1.E Tenant and reference integrity, about 5–7 days

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Add a validation rule factory, `ActiveExists::site()`, `::technician($siteId)`, `::department($companyId)`, `::asset($siteId)` and so on, applying `whereNull('deleted_at')`, the active/status column and the tenant column. Replace bare `exists:` rules, starting with write paths. | INT-17 | M |
| 2 | PPM plans: `site_id` required, assets and checklists must belong to the plan's site, and the generator skips and logs mismatches. | INT-02 | S |
| 3 | Asset categories: reject cycles (parent = self or a descendant), require `level = parent.level + 1`, cap recursion depth, block deleting categories that are in use, and validate the category → sub → type chain. | INT-03, INT-25 | S |
| 4 | Zones and units derive `site_id` from their building. Moving a building updates its children in one transaction, or is blocked while children exist. | INT-13 | S |
| 5 | Work-order task endpoints: only touch tasks already attached; reject edits on CLOSED or PENDING_REVIEW work orders. | INT-14 | S |
| 6 | Checklists: `asset_id` and `category_id` are mutually exclusive (cleared on the server), `asset.site_id = checklist.site_id`, and the meaning of NULL-site (global) checklists is defined. | INT-15 | S |
| 7 | Work-permit update: read the `work_permit` route parameter (so the unique and ownership checks actually run), and add a test. | INT-21 | S |

### 1.F Lifecycle and state consistency, about 7–10 days

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Incidents: `site_id` required on create, import and update; backfill or flag NULL-site incidents. | INT-04 | S |
| 2 | Active PPM plans require `start_date`/`next_due` (request and import). Unparsable import dates become row errors. Add a health check that lists Active plans with no `next_due`. | INT-05 | S |
| 3 | Define what an **inactive site** means and enforce it in one `operational()` scope: login, current-site switch, `setSiteIdForCreate`, the generator, and validation of site references. | INT-07 | M |
| 4 | User lifecycle: `removeSite` falls back to another membership. On suspend, delete, role change or site removal, unassign open work orders (with a system log entry and a notification). Validate role, site and department rules against the *effective* result. | INT-09 | M |
| 5 | PPM plan update: recompute `next_due` when frequency or start date changes, forbid a NULL site, and re-validate assets and checklists when the site changes. | INT-11 | M |
| 6 | Asset site change: detach the asset from other sites' plans and permits (or block the change) and re-home open work orders. Permit re-sync keeps manual attachments. | INT-12 | M |
| 7 | Refuse plan assets that no checklist covers. The generator skips and logs them, and a PPM needs at least one task to complete. **Location is the site (owner, 2026-11-30, intentional):** generated PPM work orders keep the site and leave building and floor empty, instead of filling in the site's first building and floor, which looks like a real location but isn't. No asset location fields are added. | INT-16, CLS-08 | S |
| 8 | Site notification recipients: active, non-deleted users only. | INT-18 | S |
| 9 | Site `company_id` is immutable except through a super-admin "transfer site" action that re-syncs quotas, memberships and settings. | INT-19 | S |
| 10 | Deleting a PPM plan cancels its open work orders in the same transaction, or is blocked. | INT-22 | S |
| 11 | Spare-part `asset_id`: read it from the work order instead of a copied snapshot. | INT-23 | S |
| 12 | Self-registration requires a self-service role (with SEC-06), and site leaders are notified of every pending registration. | INT-24 | S |

### 1.G Notifications follow who can act, about 5–7 days

All of these reuse the recipient rules from 1.D step 4.

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Site manager on a site: must have the `site_manager` role in the same company, and is added as a site member (store, update, `assign-manager`, import). | FRM-06 | S |
| 2 | Daily and weekly summaries: admins and supervisors get KPIs for their departments at sites they can access (D4); site managers get the whole site. | FRM-15 | S |
| 3 | Events per work-order step: pending review → department supervisors; reassigned or rejected → old and new technician; on hold, closed → requester; spare-parts request → procurement + supervisors. | FRM-17 | M |
| 4 | "Technician or client pending approval" goes to users with `users.activate` who can access the site. | FRM-18 | S |
| 5 | SLA breach alerts: a scheduled job (every 5–15 min) notifies the assignee and department supervisors once per breach. Hide the setting until the job exists. | FRM-19 | M |
| 6 | Incident imports send one summary instead of one push per row; add incident routes on both clients. | FRM-22 | S |
| 7 | Mobile notification taps: route open PPMs to the PPM detail page, and add routes for incidents and users. | FRM-23 | S |

### 1.H Small cleanups, about 1–2 days

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Translate enum labels by id (`t(\`types.${id}\`)`), move Dart labels into the ARB files, and fix raw keys and English text in the Arabic UI. | CLS-11 | S |
| 2 | Delete dead maps and enums (`usersDepartmentMap`, `OpenPpmStatusEnum`, unused `SiteSlaConfig`, …). Show all assigned departments as a technician's "specialty". | CLS-13, WO-10 | S |

### 1.I V2 environment, server hardening and operations, about 7–10 days

**Context (owner, 2026-11-30):** this plan builds **V2**. The live system (V1) keeps running under the vendor until V2 is finished and released. The production checks of 29–30 Nov (`14-production-checks.md`, findings PROD-01…09 in `15-production-findings.md`) go to the vendor for V1, and are designed out of V2 here. Configuration snippets are under the table.

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | **V2's own repository, pipeline and accounts.** This GitHub monorepo is V2's source of truth. Deploys go through the company's own CI/CD (OPS-01: tests and audits first, then staging, then production with manual approval). V2 runs on infrastructure in company accounts: server/hosting, Cloudflare zone and DNS, Firebase project, Google Play and App Store. Secrets live in a vault and are never committed. Add the live `HorizonServiceProvider.php` and `config/horizon.php` copies (taken 29 Nov) in the baseline commit and remove them from `.gitignore`. | PROD-08, BE-01 | M |
| 2 | **PHP runs only through `index.php`.**<br>• **Server:** nginx snippet A.<br>• **Code:** SEC-04 ("Lock down uploads"): an allow-list of file types per upload, server-generated file names and extensions, and files kept on a private disk served through authorized or temporary signed URLs.<br>• **Tests:** uploading `test.php` returns 422; on staging, a harmless `.php` placed under `/storage` returns 404 and isn't executed.<br>• **Migration:** when V1 uploads are copied into V2 (release step 5), scan them with the `find` command in `15-production-findings.md` and quarantine any executable file. | PROD-02, SEC-04 | S |
| 3 | **No phpMyAdmin on the public web.** Don't expose it on V2.<br>• Use a desktop client (DBeaver, MySQL Workbench) or a localhost-only tool through an SSH tunnel (snippet B).<br>• MySQL listens on `127.0.0.1` only, and port 3306 is closed in the firewall.<br>• The app's database user only has access to its own database (no `GRANT`, no `FILE`); a separate admin user does maintenance.<br>• **Verify:** `/phpMyAdmin/` returns 404, and `ss -ltnp \| grep 3306` shows only `127.0.0.1`. | PROD-01 | S |
| 4 | **Real client IPs** (snippet C).<br>• nginx: `set_real_ip_from` for every Cloudflare range plus `real_ip_header CF-Connecting-IP`, updated when Cloudflare publishes changes.<br>• Laravel: `TrustProxies` trusts Cloudflare (or `*` once the firewall admits only Cloudflare, step 5).<br>• **Verify:** the access log and `request()->ip()` show the user's own IP, and login rate limits apply per user IP. | PROD-05, SEC-14 | S |
| 5 | **Encrypted, Cloudflare-only access** (snippet D).<br>• Cloudflare SSL mode **Full (strict)** with a Cloudflare Origin Certificate on nginx port 443, for the API and websocket hosts. Port 80 redirects or is closed.<br>• The server IP isn't in any `server_name`; a default server returns 444 for unknown hosts and the bare IP.<br>• Firewall: 443 (and 80) only from Cloudflare ranges; SSH by key only, from admin IPs.<br>• **Verify:** `curl` to the server IP from outside fails, the API works through Cloudflare, and websockets connect over `wss://`. | PROD-06 | M |
| 6 | **Backups.**<br>• Nightly `mysqldump --single-transaction --routines --triggers`, compressed and encrypted, plus the uploads folder (`storage/app`). `.env` goes to the secrets vault, not with the dump.<br>• Copies are stored **off the server** (another provider or object storage). Retention: 7 daily, 4 weekly, 12 monthly.<br>• An alert fires if a backup fails or is suspiciously small.<br>• Monthly restore test into a scratch database.<br>• The pipeline takes an on-demand backup before every deploy that runs migrations (OPS-02). | PROD-09, OPS-02 | M |
| 7 | **One queue consumer, with a separate queue for long jobs** (snippet E).<br>• Horizon only; no separate `queue:work` program.<br>• A `default` supervisor (short timeout, retries with backoff) and an `exports` supervisor (3600 s timeout, 1 try, 1–2 processes, more memory) for site exports and imports.<br>• Long jobs are dispatched with `->onQueue('exports')`. `retry_after` (3700) stays above every timeout. `horizon:terminate` runs after each deploy (OPS-05).<br>• **V1's 844 failed jobs:** group them by job class and error to find the causes, and report them to the vendor. In V2, alert on failed-job spikes and prune old ones on a schedule.<br>• **Verify:** a full site export on staging completes on the `exports` queue. | PROD-07, OPS-05, BE-13 | M |

**Snippet A: nginx, PHP only through `index.php`** (inside the V2 API `server` block):

```nginx
root /var/www/cafm-v2/Website/Backend/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location = /index.php {
    fastcgi_pass unix:/run/php-fpm/www.sock;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    include fastcgi_params;
}

# Every other .php file, uploads included, is never executed
location ~ \.php$ {
    return 404;
}
```

**Snippet B: reach the database through an SSH tunnel** (then point the desktop client at `127.0.0.1:3307`):

```bash
ssh -N -L 3307:127.0.0.1:3306 <admin-user>@<v2-server>
```

**Snippet C: real client IPs.** In the nginx `http` block, add one `set_real_ip_from` line per range listed at `https://www.cloudflare.com/ips/` (IPv4 and IPv6):

```nginx
set_real_ip_from 173.245.48.0/20;   # ...and every other published Cloudflare range
real_ip_header CF-Connecting-IP;
```

In Laravel (`app/Http/Middleware/TrustProxies.php`), once the firewall admits only Cloudflare:

```php
protected $proxies = '*';
```

**Snippet D: TLS and default server**:

```nginx
server {
    listen 443 ssl http2;
    server_name api.<v2-domain>;
    ssl_certificate     /etc/ssl/cloudflare/origin.pem;
    ssl_certificate_key /etc/ssl/cloudflare/origin.key;
    # ...snippet A...
}

server {
    listen 80 default_server;
    listen 443 ssl default_server;
    ssl_certificate     /etc/ssl/cloudflare/origin.pem;
    ssl_certificate_key /etc/ssl/cloudflare/origin.key;
    return 444;   # unknown hosts and the bare IP
}
```

Firewall (firewalld), one rule per Cloudflare range:

```bash
sudo firewall-cmd --permanent --zone=public --remove-service=http --remove-service=https
```

```bash
sudo firewall-cmd --permanent --zone=public --add-rich-rule='rule family="ipv4" source address="173.245.48.0/20" port port="443" protocol="tcp" accept'
```

```bash
sudo firewall-cmd --reload
```

**Snippet E: Horizon supervisors** (`config/horizon.php`, `environments.production`):

```php
'production' => [
    'supervisor-default' => [
        'connection' => 'redis',
        'queue' => ['default'],
        'balance' => 'auto',
        'maxProcesses' => 5,
        'tries' => 3,
        'backoff' => [10, 60, 300],
        'timeout' => 300,
    ],
    'supervisor-exports' => [
        'connection' => 'redis',
        'queue' => ['exports'],
        'maxProcesses' => 2,
        'tries' => 1,
        'timeout' => 3600,
        'memory' => 1024,
    ],
],
```

**Phase 1 addendum total: about 62–92 developer-days (12–18 developer-weeks).** Some of this overlaps with the Phase 1 security work in `PROJECT_REVIEW.md` (tenant scoping SEC-02/SEC-08 and INT-17 share the same helpers), so planned together the combined Phase 1 is roughly **16–22 developer-weeks**, not the sum of the two.

---

## 3. Feature design: department for PPMs

**Today:**

- `ppm_plans` has no department.
- The generator writes PPM work orders with `department_id = NULL`, `service_type = Maintenance`, no category and Medium priority (`Website/Backend/app/Console/Commands/GeneratePpmWorkOrders.php:211-231`).
- The PPM technician picker falls back to the *assigner's* departments (`CorrectiveAssignableTechnicians::departmentIdsForWorkOrder` returns `[]` for PPMs).
- PPM assignment accepts any user (`AssignPpmWorkOrderRequest.php:25`).
- Open-PPM lists ignore department scope.
- The analytics department filter drops every PPM.

**Goal:** each PPM plan belongs to one department (D3), and its work orders inherit it, so visibility, technician lists, assignment, notifications and reports work the same way as for correctives.

### Backend

| # | Change | Where |
|---|---|---|
| B1 | Migration: `ppm_plans.department_id` (nullable at first, FK → `departments`, `restrictOnDelete`, indexed). `work_orders.department_id` already exists. | new migration |
| B2 | Backfill command (idempotent, dry-run first): (1) report plans and open PPM work orders without a department; (2) apply the agreed rule (D5: the company's **Maintenance** department); (3) copy `plan.department_id` onto every **non-closed** PPM work order; (4) list what's left for manual assignment. | `app/Console/Commands/` |
| B3 | Validation: `department_id` required in `StorePpmPlanRequest` and `UpdatePpmPlanRequest` once the backfill report is empty, using `ActiveExists::department($companyId)` (1.E). Department-scoped actors may only pick their own departments. Add a required **Department** column (by name or code) to the plan import template. | `app/Http/Requests/Dashboard/PpmPlans/*`, `app/Imports/PpmPlanTemplateImport.php` |
| B4 | Generator copies `department_id` and the category from the plan onto each new work order. No more hard-coded Maintenance/Medium. | `GeneratePpmWorkOrders.php:211-231` |
| B5 | Plan department change: update open **unassigned** PPM work orders. For assigned ones, keep the assignee only if they belong to the new department, otherwise unassign and notify. Write a system log entry either way. | `PpmPlanService` / `PpmPlanController::update` |
| B6 | Visibility: open PPM list, show, actions, stats and exports use `WorkOrderVisibility` (1.D step 2). **Switch this on only after B2 is complete**, or PPMs will disappear for supervisors. | `OpenPpmController`, `WorkOrderController`, dashboards, analytics |
| B7 | Assignment: the PPM technician picker is forced to the work order's department (`departmentIdsForWorkOrder` works once it's set). `AssignPpmWorkOrderRequest` and `BulkOpenPpmRequest` use `AssignableTechnicianRule`. | `OpenPpmController.php:267-320`, assign requests |
| B8 | Notifications: generator digest per site **and department** (1.D step 4). | listeners |
| B9 | Resources and exports: `PpmPlanResource` and the open-PPM resources return `department_id` and `department`. Plan and open-PPM exports gain a Department column. The analytics department filter includes PPMs. | `app/Http/Resources/Dashboard/*`, `app/Exports/*`, `AnalyticsController` |

### Web

| # | Change | Where |
|---|---|---|
| W1 | Plan form: required **Department** select (offered at the plan's site) and an optional **Category**, fed by `GET /departments/options`. Show them in plan details and as plan-list columns and filters. | `src/dashboard/ppms/components/createPlan/PPMPlanForm.tsx` and plan pages |
| W2 | Open PPMs: Department column and filter. The assign page is fixed to the work order's department (no free department filter). | `src/dashboard/ppms/components/OpenPPMsTable.tsx`, `src/dashboard/ppms/pages/PPMAssign.tsx` |
| W3 | Import/export templates and English and Arabic translations. | `public/locales/{en,ar}/ppms.json` |

### Mobile

| # | Change | Where |
|---|---|---|
| M1 | Add `department` to the PPM plan, order and task entities. Supervisor and manager lists show it; the supervisor's technician picker follows the work order's department. | `lib/domain/entities/manager/ppm_plans_response.dart`, order/task entities, supervisor screens |

### Tests

- Generation copies the department.
- A plan without a department is rejected after the cut-over.
- A supervisor sees only their departments' PPMs.
- Assigning a technician from another department fails.
- The backfill is idempotent.
- The digest reaches the right supervisors.
- Analytics department totals include PPMs.

### Rollout order

1. Run B1 and B2 (dry-run, then apply) and B4, so new work orders already get a department.
2. When the "missing department" report is **zero**, make the field required (B3, W1).
3. Enable department visibility for PPMs (B6) and the department-aware picker and assignment rule (B7).
4. Enable notifications (B8), then reports and exports (B9, W2, W3, M1).

**Prerequisites:** 1.A step 1 (permissions), 1.C step 5 (department assignment is protected), 1.C step 7 (users have departments) and 1.C step 8 (departments per company). Without them, department scope hides work from people who need it.

**Effort:** backend 4–6 days, web 2–3, mobile 1–2, QA 1–2, so **8–13 developer-days** (inside the 1.D total).

---

## 4. Phase 2: prepare the system for the new modules

These items consolidate the data model. The industrial (operating-hours PPM) and warehouse modules build directly on 2.A–2.D.

### 2.A Shared reference data, about 3–5 days

The work classification itself moved into Phase 1 (1.C step 9, the merge into Department). What remains:

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Load the remaining enums (statuses, priorities, incident types, etc.) from one `/meta/enums` endpoint in both clients, keyed by id, with server labels as a fallback. Replace the mobile `asset-categories?parent_id=1` hard-coding with a picker. | CLS-12 (rest) | M |
| 2 | Inventory of global tables: for each one, decide "platform-wide, super admin only" or "per company" (`company_id`, NULL = platform default). Scope `findOrCreateByName` in imports and block deleting rows that are in use. | INT-20 | M |

### 2.B One vocabulary per domain, about 5–8 days

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Incidents: one type taxonomy that carries its classification (derived on the server), plus nullable `asset_id` and building/floor links (this also prepares "incident → machine" for the industrial module). | CLS-05 | M |
| 2 | Plan vs checklist: drop `ppm_checklists.frequency` (or keep it read-only and equal to the plan's), and validate plan assets against the checklists' categories. | CLS-06 | M |
| 3 | Work permits: the permit type becomes a permit-level field. Retire or split `SafetyCategoryEnum`. Covered assets are resolved from the category, or manual links are validated and kept. | CLS-07 | M |

### 2.C Machines on work orders, about 4–6 days

Asset location stays at site level by design (owner, 2026-11-30), so CLS-08 is handled in 1.F step 7.

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | Asset maintenance dates and "Under Maintenance" status are derived from work orders and read-only in forms. This is needed for downtime and runtime tracking. | CLS-09 | S–M |
| 2 | **Machine on corrective requests (industrial review G11, owner option c, 2026-11-30).** The requester *may* link the machine, and staff can correct it.<br>(a) Backend: `GET /assets/options?search=` returns only id, name and code of active assets **at the actor's site**, and `GET /assets/lookup?id=` resolves a scanned QR (the sticker holds the asset id) under the same site check, so an id from another site or company returns 404. Both are allowed for every role that can create a request, client_user included, **without** granting `assets.view_*` (R10 stays). Create and update validate the asset as active and at the request's site (WO-09).<br>(b) Mobile client form: an optional **Machine** field with search and **Scan QR**, reusing the technicians' scanner.<br>(c) Web create form: the Machine field shows for every department, or only for Hard-service departments, instead of only for type Maintenance (the merge removes that type).<br>(d) Staff correction: editable on the web request page (exists) and on the supervisor's mobile request details (new). Every change is written to the system log.<br>(e) **Site setting (owner, 2026-11-30): "Require machine scan"** (yes/no, default no) in **Site details**. When yes, requests in that site's **Hard-service departments** can't be submitted without **scanning** the machine's QR; picking from the list isn't enough. The backend enforces it: the QR lookup returns a short-lived signed scan token, and the create request must carry a valid token for the chosen asset. When no, the machine is optional and can be picked or scanned. Soft-service departments (Cleaning and similar) are never required to scan. **Fallback for a damaged or missing sticker:** staff (supervisor, site manager, admin) can still create the request and pick the machine from the list, with a note. Clients must scan. | G11 (industrial review) | M |

### 2.D One spare-parts model, about 3–5 days

| Step | Change | Closes | Effort |
|---|---|---|---|
| 1 | One `work_order_parts` table with a status (requested → approved → issued → used) for both work-order types, gated by `work_orders.execute`. **This is the base the warehouse module builds on** (catalogue item, reservation and issue link to these rows). | CLS-10 | M |

**Phase 2 addendum total: about 15–24 developer-days (3–5 developer-weeks).**

---

## 5. Phase 3: new modules

No addendum finding belongs to Phase 3. Its prerequisites from this plan:

| New module | Depends on |
|---|---|
| Operating-hours PPM | 1.A (execute/assign permissions), 1.C step 9 and 1.D (departments, categories, PPM departments and visibility), 2.C (asset status) |
| Warehouse & spare parts | 2.D (one parts model), 1.E (tenant-aware validation), 2.A step 2 (catalogue ownership) |
| Incident ↔ machine links | 2.B step 1 |

---

## 6. Tracking checklist (all 74 findings)

Checked 24 Dec 2026 on `v2` 396df9c: 1.A to 1.H are closed by P1-03 and P1-18 to P1-42 (see `docs/v2/PHASE-1.md`). 1.I needs the V2 production server (owner); 2.A to 2.D are Phase 2.

| Workstream | Findings |
|---|---|
| 1.A | [x] Seeded roles aligned with production (owner request; non-destructive seeder in P1-03) · [x] CLS-01 (P1-18) · [x] FRM-01 (P1-18) · [x] WO-03 (P1-19) · [x] FRM-02 (P1-19) · [x] INT-01 |
| 1.B | [x] FRM-03 · [x] FRM-04 · [x] FRM-05 · [x] FRM-07 · [x] FRM-08 · [x] FRM-09 · [x] FRM-10 · [x] FRM-11 · [x] FRM-12 · [x] FRM-13 · [x] FRM-20 · [x] FRM-21 · [x] FRM-24 · [x] FRM-25 |
| 1.C | [x] WO-02 · [x] WO-04 · [x] FRM-26 · [x] WO-05 · [x] INT-10 · [x] WO-07 · [x] WO-09 · [x] INT-08 · [x] WO-06 · [x] WO-01 · [x] CLS-03 |
| 1.D | [x] PPM department (new) · [x] CLS-02 · [x] CLS-04 · [x] INT-06 · [x] FRM-14 · [x] WO-08 · [x] FRM-16 |
| 1.E | [x] INT-17 (P1-07 foundation) · [x] INT-02 · [x] INT-03 · [x] INT-25 · [x] INT-13 · [x] INT-14 · [x] INT-15 · [x] INT-21 |
| 1.F | [x] INT-04 · [x] INT-05 · [x] INT-07 · [x] INT-09 · [x] INT-11 · [x] INT-12 · [x] INT-16 · [x] CLS-08 · [x] INT-18 · [x] INT-19 · [x] INT-22 · [x] INT-23 · [x] INT-24 |
| 1.G | [x] FRM-06 · [x] FRM-15 · [x] FRM-17 · [x] FRM-18 · [x] FRM-19 · [x] FRM-22 · [x] FRM-23 |
| 1.H | [x] CLS-11 · [x] CLS-13 · [x] WO-10 |
| 1.I | [ ] PROD-08 own repo, pipeline and accounts · [ ] PROD-02 PHP only via index.php · [ ] PROD-01 no public phpMyAdmin · [ ] PROD-05 real client IPs · [ ] PROD-06 TLS and Cloudflare-only access · [ ] PROD-09 backups · [ ] PROD-07 one queue consumer |
| 2.A | [x] CLS-12 (`claude/v7-enums-from-api`, on `v7-industrial`; app not tested on a device) · [x] INT-20 (kept shared, Moez 25 Dec 2026: `docs/v7/SHARED-TABLES.md`) |
| 2.B | [x] CLS-05 (PR 113, on `v7-industrial`; app not tested on a device) · [x] CLS-06 · [x] CLS-07 (PR 114, on `v7-industrial`) |
| 2.C | [x] CLS-09 (on `v7-industrial`, Industrial assets only) · [x] Machine on corrective requests (G11, web and app; app not tested on a device) |
| 2.D | [x] CLS-10 (on `v7-industrial`) |

---

## 7. V2 release (go-live) checklist

V2 replaces V1 when Phases 1–3 are done (owner, 2026-11-30). This checklist is the last step of the plan. It takes about **1–1.5 developer-weeks**, plus app-store review time.

### 7.1 Environment and debug mode

- [ ] In V2's production `.env`: `APP_ENV=production`, **`APP_DEBUG=false`**, `LOG_LEVEL=warning`, correct `APP_URL`, and `LOAD_TEST_IPS` empty.
- [ ] Run `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache` and `php artisan event:cache`, then `php artisan horizon:terminate` and `sudo supervisorctl restart all`.
- [ ] Confirm `php artisan about` shows **Debug Mode OFF**, and that an API error response (for example a 404 on an unknown route) is short, with no `trace`, file paths or SQL.
- [ ] Secure cookies (`SESSION_SECURE_COOKIE=true`), CORS limited to V2's own web origins, and Sanctum token expiry set (SEC-07, SEC-19).

### 7.2 Accounts and seed data

- [x] Demo and debug seeders, `demo:seed-correctives` and `seed:super-admin` refuse to run in production (P1-06, SEC-09, DB-02, BE-22 and the V2 seed tooling for PROD-03).
- [ ] During V2 production provisioning, create the first super admin with a one-time provisioning command and a random password. Change the password at first sign-in.
- [ ] The roles match `13-roles-and-permissions.md` plus the D6 permissions (`work_orders.execute`, `work_orders.act_on_behalf`), applied by migration.

### 7.3 Infrastructure re-check

- [ ] Re-run checks A1, B1–B4 and C2 from `14-production-checks.md` against V2:
  - phpMyAdmin returns 404
  - only `index.php` runs
  - real client IPs are logged
  - TLS is Full (strict), and the bare IP is closed
  - `/horizon` returns 403
  - there's one scheduler
  - no admin is without a site
- [ ] The last backup is less than 24 h old, and a restore test has passed (1.I step 6).

### 7.4 Data migration from V1

- [ ] Announce a freeze window. Take a final V1 database and uploads backup.
- [ ] Restore it into V2, then run V2's migrations and backfills:
  - departments per company (D2)
  - existing records → Maintenance (D5)
  - service type → Department, with the mismatch report reviewed (1.C step 9)
  - PPM plans → departments (1.D)
  - roles by migration
- [ ] Compare record counts V1 vs V2 (users, sites, assets, plans, work orders, incidents, media).
- [ ] Copy V1 uploads after scanning them for executable files (1.I step 2).

### 7.5 Tests and apps

- [ ] The automated test suite is green in CI on MySQL 8.
- [ ] Smoke test per role:
  - a client creates a request on mobile, with a scan where the site requires it
  - a supervisor assigns it
  - a technician completes a PPM
  - acting on behalf requires a reason
  - an admin sees only their departments
- [ ] New mobile app versions point to the V2 API, use V2's Firebase project and **have TLS checking on** (MOB-01). A version check makes old apps prompt for an update (API-17).

### 7.6 Switch over and watch

- [ ] Switch DNS / Cloudflare to the V2 server. Watch error tracking, the Horizon failed-jobs count and logs closely for 48 hours.
- [ ] **Rollback plan:** keep V1 running read-only for an agreed period, so DNS can point back. Keep the pre-migration backup as the restore point.
- [ ] After a stable week: confirm backups and alerts are running, and retire V1 with the vendor.
