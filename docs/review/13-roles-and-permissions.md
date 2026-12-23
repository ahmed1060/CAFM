# Roles and Permissions (Production, 2026-11-26)

**Source:** the owner's screenshots of the production Roles screen (`Super Admin Panel → Roles → Permissions`), taken 2026-11-26 **after the owner's role update that day** (the 25 Nov database dump in `14-production-checks.md` shows the earlier roles), for all five editable roles. The checkboxes were read by pixel detection and then confirmed by eye on enlarged crops. Each role's total and every group's "X / N in this group" count match the screen exactly:

| Role | admin | site_manager | supervisor | technician | client_user |
|---|---:|---:|---:|---:|---:|
| Permissions (of 100) | 48 | 51 | 55 | 25 | 25 (R8 removed in production on 30 Nov and in the seed) |

**super_admin** isn't on the screen because it bypasses every permission check (`Gate::before`).

The seeded role lists (`Website/Backend/app/Enums/PermissionEnum.php`, `forAdminRole()` … `forClientUserRole()`) now **match production exactly** for all five roles, **except** `work_orders.edit`, which was removed from client_user on the owner's decision (R8). Fresh installs, dev databases and tests therefore get the same roles as production.

## 1. Who can do what in production

| Area | admin | site_manager | supervisor | technician | client_user |
|---|---|---|---|---|---|
| Dashboard | view | view | view, filter site | — | view |
| Analytics | view | view | view, filter site | view | view |
| Companies | — | — | — | view list, view details | — |
| Sites | view list | — | view list, view details | — | — |
| Assets | view list, view details, export | view list, view details, edit, export, generate qr, scan qr | view list, view details, register, edit, export, generate qr, scan qr | view list, view details, scan qr | — |
| PPM | view list, view details | view list, view details | all | view list, view details | — |
| Corrective requests | view list, view details, create, edit, assign, change priority, change status, set on progress, close, reopen, comment, upload attachment | view list, view details, create, edit, assign, change priority, change status, set on progress, close, reopen, comment, upload attachment | view list, view details, create, edit, assign, change priority, change status, set on progress, close, reopen, comment, upload attachment | view list, view details, edit, change status, set on progress, comment, upload attachment | view list, view details, create, change priority, comment, upload attachment |
| Work orders (PPM execution/assign) | view, create, edit, assign, close incident | view, create, edit, assign, close incident | view, create, edit, assign, close incident | view, edit | view, create (edit removed, R8) |
| Incidents | view list, view details, create, edit, import bulk | view list, view details, create, edit, import bulk | view list, view details, create, edit | — | view list, view details, create, edit |
| Work permits | view list, view details, create, edit, import bulk, attach assets, sync assets | view list, view details, create, edit, import bulk, attach assets, detach assets, sync assets | view list, view details, create, edit, attach assets, detach assets, sync assets | view list, view details | view list, view details |
| Work permit tasks | view list, view details, create, edit, import bulk | view list, view details, create, edit, import bulk | view list, view details, create, edit, import bulk | view list, view details | view list, view details, create, edit |
| Departments | view list | view list, view details | view list, view details | — | — |
| Users | — | — | — | — | — |
| Roles | — | — | — | — | — |
| Settings | view, general, client info, notification, security | view, general, notification, security | view, general, notification, security | view, general, notification, security | view, general, client info, notification, security |

No role other than the super admin has: company, site or department management (create, edit, delete); **any user permission**; role management; system logs; onboarding.

## 2. What changed compared with the old seed

| Role | Old seed → production | Added | Removed |
|---|---|---|---|
| admin | 90 → 48 | — | All user management (list, view, create, edit, role, suspend, activate, assign site); companies; site view-details, create, edit, export, import, download template, deactivate, assign manager; department view-details, create, edit, delete; asset register, edit, delete, import, QR, serial, scan; PPM create plan; settings configuration; dashboard/analytics site filter; delete on correctives, work orders, incidents, permits and permit tasks; permit detach assets |
| site_manager | 60 → 51 | `work_orders.assign`, settings view/general/notification/security | Site view list and details, edit, export; user view list and details; companies; asset register, import, serial; PPM create plan; dashboard/analytics site filter |
| supervisor | 49 → 55 | `ppm.create_plan`, `work_orders.assign`, `work_orders.close_incident`, permit-task import, settings view/general/notification/security | Companies view |
| technician | 29 → 25 | `work_orders.edit`, `corrective_requests.edit`, settings view/general/notification/security | Corrective create; all incident permissions; dashboard home view; site view; department view |
| client_user | 24 → 26 | `corrective_requests.change_priority`, `work_orders.view/create/edit`, permit-task view list, view details, create and edit, settings view/general/client info/notification/security | Corrective edit, close, reopen; asset view; site view; company view; PPM view |

## 3. Effect on the review's findings

| Finding | Before | With production roles |
|---|---|---|
| **WO-03 / FRM-02**: client users can't load departments, so the mobile request form can't be submitted | Critical (seeded roles) | **Confirmed in production: Critical.** client_user has no `departments.*` permission, and the mobile form requires a department. Fix: 1.A step 2 (the client form stops asking; the backend sets the department, per D1). |
| **CLS-01 / FRM-01**: technicians can't execute PPMs; supervisors and site managers can't assign them | Critical (seeded roles) | **Was a production problem until 26 Nov.** The 25 Nov database dump shows technicians without `work_orders.edit` (403s on live on 26 Nov) and supervisors and site managers without `work_orders.assign`. **The owner's role update on 26 Nov fixed it** (these screenshots), and the seed now matches. **D6 (1.A step 1) is still needed** so technicians act only on their own work. |
| **SEC-01**: company admin can promote themselves or take over accounts | Critical | **Not exploitable by admins in production**, because admins have no user permissions. The code still has no role hierarchy, so it becomes exploitable as soon as a role is given `users.edit`. Still fix it (Phase 1); production risk is **Medium** until then. |
| **WO-06**: company admins can rename or delete global departments | High | **Not exploitable in production**, because admins only have `departments.view_list`. Departments per company (D2) is still planned. |
| **WO-07**: `assignDepartments` has no permission check | High | **Unchanged.** The endpoint checks no permission at all, so every role, client users included, can still call it. |
| **New, R8 below**: client users can execute PPMs | — | **Fixed:** unticked in production on 30 Nov and removed from the seed. See R8. |

## 4. Production role settings and the owner's answers

These follow from the screenshots. **Owner answer (2026-11-29): R1–R7, R9 and R10 are intended. R8 must change: client users must not complete PPMs.**

| # | Observation | What it means for users | Suggested |
|---|---|---|---|
| **R8** | **Client users have `work_orders.edit`** (and `create`, `view`) | A requester can tick or untick tasks, complete, hold or resume **any open PPM at their site**, and add, edit or delete work-order spare parts. None of these endpoints check the assignee. | **Decided: remove.** Done in the seed (`forClientUserRole()`, 2026-11-29). **Production: done on 30 Nov** (Work Orders → Edit unticked). D6 (1.A step 1) closes it permanently: execution will need `work_orders.execute` plus being the assignee or acting on behalf. `work_orders.create` stays, but no endpoint checks it. |
| R1 | **Technicians can't create correctives or report incidents** (no `corrective_requests.create`, no `incidents.*`) | The technician app's "report incident" screen returns 403 | Intended (owner, 2026-11-29) |
| R2 | **Technicians have `corrective_requests.edit`** | A technician can edit any corrective at their site (description, type, department). Because `change_priority` is never enforced (FRM-26), they can also change its priority | Intended (owner, 2026-11-29); FRM-26 and D6 tighten this |
| R3 | **Site managers can't view sites or users** (no `sites.view_*`, `users.view_*`) | The Sites and Users pages, and their own site's details, are unavailable to site managers | Intended (owner, 2026-11-29) |
| R4 | **Admins can list sites but can't open one** (`sites.view_list` without `sites.view_details`) | Clicking a site in the list fails | Intended (owner, 2026-11-29) |
| R5 | **Only supervisors can create PPM plans** (not admins or site managers) | The plan screens are hidden from admins and site managers | Intended (owner, 2026-11-29) |
| R6 | **Only the super admin manages users, sites, companies and departments** | Every new user, site or department needs the platform owner | Intended (owner, 2026-11-29) |
| R7 | **Technicians have analytics view but no dashboard home view** | They may land on a blank or forbidden home page on the web | Intended (owner, 2026-11-29) |
| R9 | **Client users can't close, reopen or edit their requests.** They have `change_priority`, but no endpoint checks it (FRM-26) and priority only changes through edit, so it has no effect | Requesters can't confirm a fix or reopen a request that came back | Intended (owner, 2026-11-29). D6's "clients close/reopen only their own requests" applies if `close`/`reopen` are ever granted |
| R10 | **Client users can't view assets, sites or PPM plans,** but can create and edit work-permit tasks | Client screens that list assets or sites return 403. Work-permit task templates (safety checklists) can be changed by requesters | Intended (owner, 2026-11-29) |

## 5. Code changes made (branch `claude/serene-clarke-kgbolo`)

- `Website/Backend/app/Enums/PermissionEnum.php`: all five role lists (`forAdminRole()`, `forSiteManagerRole()`, `forSupervisorRole()`, `forTechnicianRole()`, `forClientUserRole()`) replaced with the production lists, in the same order as `all()`.
- `Website/Backend/tests/Feature/Dashboard/UserListingTest.php`: admin users created by the test are explicitly given `users.view_list`. These tests cover the user list's site scoping, and the default admin role no longer includes that permission. No other test depends on a removed permission, and no test acts as a client user (checked statically).
- `Website/Backend/tests/Feature/Dashboard/OpenPpmBulkActionTest.php` (added 2026-12-10): `test_bulk_delete_open_ppms` grants `work_orders.delete` to its admin explicitly. The default admin role no longer has it, and `OpenPpmController::bulk` checks it in code rather than in middleware, so the earlier static check missed it. This test appeared in the first MySQL run on `v7-industrial` (`docs/v7/test-baseline.md`) as a failure caused by the role alignment.
- **Not run:** the backend suite can't run in the review sandbox (no MySQL; see TEST-01). Run it on MySQL 8 before merging.
- **R8 (2026-11-29):** `WORK_ORDERS_EDIT` removed from `forClientUserRole()` on the owner's decision. Production was updated to match on 30 Nov.
- **P1-03 (2026-12-10):** `RolePermissionSeeder` adds missing defaults on existing databases and preserves extra grants. `php artisan seed:roles --reset` explicitly resets the built-in roles. The feature test checks the fresh seed against `PermissionEnum`, and P1-18 will use `RolePermissions` in the first targeted permission migration.
