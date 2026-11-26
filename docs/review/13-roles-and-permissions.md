# Roles and Permissions (Production, 2026-11-26)

**Source:** the owner's screenshots of the production Roles screen (`Super Admin Panel → Roles → Permissions`), taken 2026-11-26. They cover four roles. The checkboxes were read by pixel detection and then confirmed by eye. Each role's total and every group's "X / N in this group" count match the screen exactly: admin 48, site_manager 51, supervisor 55, technician 25 (out of 100).

- **super_admin** isn't on the screen because it bypasses every permission check (`Gate::before`).
- **client_user ¹**: no screenshot yet. The column below still shows the seed values. **To be confirmed.**

The seeded role lists (`Website/Backend/app/Enums/PermissionEnum.php`, `forAdminRole()` … `forTechnicianRole()`) now **match production exactly** for the four roles above. Fresh installs, dev databases and tests therefore get the same roles as production.

## 1. Who can do what in production

| Area | admin | site_manager | supervisor | technician | client_user ¹ |
|---|---|---|---|---|---|
| Dashboard | view | view | view, filter site | — | view |
| Analytics | view | view | view, filter site | view | view |
| Companies | — | — | — | view list, view details | view list, view details |
| Sites | view list | — | view list, view details | — | view list, view details |
| Assets | view list, view details, export | view list, view details, edit, export, generate qr, scan qr | view list, view details, register, edit, export, generate qr, scan qr | view list, view details, scan qr | view list, view details |
| PPM | view list, view details | view list, view details | all | view list, view details | view list, view details |
| Corrective requests | view list, view details, create, edit, assign, change priority, change status, set on progress, close, reopen, comment, upload attachment | view list, view details, create, edit, assign, change priority, change status, set on progress, close, reopen, comment, upload attachment | view list, view details, create, edit, assign, change priority, change status, set on progress, close, reopen, comment, upload attachment | view list, view details, edit, change status, set on progress, comment, upload attachment | view list, view details, create, edit, close, reopen, comment, upload attachment |
| Work orders (PPM execution/assign) | view, create, edit, assign, close incident | view, create, edit, assign, close incident | view, create, edit, assign, close incident | view, edit | — |
| Incidents | view list, view details, create, edit, import bulk | view list, view details, create, edit, import bulk | view list, view details, create, edit | — | view list, view details, create, edit |
| Work permits | view list, view details, create, edit, import bulk, attach assets, sync assets | view list, view details, create, edit, import bulk, attach assets, detach assets, sync assets | view list, view details, create, edit, attach assets, detach assets, sync assets | view list, view details | view list, view details |
| Work permit tasks | view list, view details, create, edit, import bulk | view list, view details, create, edit, import bulk | view list, view details, create, edit, import bulk | view list, view details | — |
| Departments | view list | view list, view details | view list, view details | — | — |
| Users | — | — | — | — | — |
| Roles | — | — | — | — | — |
| Settings | view, general, client info, notification, security | view, general, notification, security | view, general, notification, security | view, general, notification, security | — |

¹ Seed values, not yet confirmed against production.

No role other than the super admin has: company, site or department management (create, edit, delete); **any user permission**; role management; system logs; onboarding.

## 2. What changed compared with the old seed

| Role | Old seed → production | Added | Removed |
|---|---|---|---|
| admin | 90 → 48 | — | All user management (list, view, create, edit, role, suspend, activate, assign site); companies; site view-details, create, edit, export, import, download template, deactivate, assign manager; department view-details, create, edit, delete; asset register, edit, delete, import, QR, serial, scan; PPM create plan; settings configuration; dashboard/analytics site filter; delete on correctives, work orders, incidents, permits and permit tasks; permit detach assets |
| site_manager | 60 → 51 | `work_orders.assign`, settings view/general/notification/security | Site view list and details, edit, export; user view list and details; companies; asset register, import, serial; PPM create plan; dashboard/analytics site filter |
| supervisor | 49 → 55 | `ppm.create_plan`, `work_orders.assign`, `work_orders.close_incident`, permit-task import, settings view/general/notification/security | Companies view |
| technician | 29 → 25 | `work_orders.edit`, `corrective_requests.edit`, settings view/general/notification/security | Corrective create; all incident permissions; dashboard home view; site view; department view |

## 3. Effect on the review's findings

| Finding | Before | With production roles |
|---|---|---|
| **CLS-01 / FRM-01**: technicians can't execute PPMs; supervisors and site managers can't assign them | Critical (seeded roles) | **Not a production problem.** Technicians have `work_orders.edit`; supervisors and site managers have `work_orders.assign`. The seed now matches, so new installs are fixed too. **D6 (1.A step 1) is still needed:** with `work_orders.edit`, a technician can complete, hold or untick tasks on *any* PPM at their site, not only their own. |
| **SEC-01**: company admin can promote themselves or take over accounts | Critical | **Not exploitable by admins in production**, because admins have no user permissions. The code still has no role hierarchy, so it becomes exploitable as soon as a role is given `users.edit`. Still fix it (Phase 1); production risk is **Medium** until then. |
| **WO-06**: company admins can rename or delete global departments | High | **Not exploitable in production**, because admins only have `departments.view_list`. Departments per company (D2) is still planned. |
| **WO-07**: `assignDepartments` has no permission check | High | **Unchanged.** The endpoint checks no permission at all, so every role can still call it. |
| **WO-03 / FRM-02**: client users can't load departments | Critical | **Waiting for the client_user screenshot.** D1 (option C) removes the department picker from client forms anyway (1.A step 2). |

## 4. Production role settings to confirm are intended

These follow from the screenshots. Each one disables a screen or a mobile feature, so please confirm it's deliberate.

| # | Observation | What users see |
|---|---|---|
| R1 | **Technicians can't create correctives or report incidents** (no `corrective_requests.create`, no `incidents.*`) | The technician app's "report incident" screen returns 403 |
| R2 | **Technicians have `corrective_requests.edit`** | A technician can edit any corrective at their site (description, type, department). Because `change_priority` is never enforced (FRM-26), they can also change its priority |
| R3 | **Site managers can't view sites or users** (no `sites.view_*`, `users.view_*`) | The Sites and Users pages, and their own site's details, are unavailable to site managers |
| R4 | **Admins can list sites but can't open one** (`sites.view_list` without `sites.view_details`) | Clicking a site in the list fails |
| R5 | **Only supervisors can create PPM plans** (not admins or site managers) | The plan screens are hidden from admins and site managers |
| R6 | **Only the super admin manages users, sites, companies and departments** | Every new user, site or department needs the platform owner |
| R7 | **Technicians have analytics view but no dashboard home view** | They may land on a blank or forbidden home page on the web |

## 5. Code changes made (branch `claude/serene-clarke-kgbolo`)

- `Website/Backend/app/Enums/PermissionEnum.php`: `forAdminRole()`, `forSiteManagerRole()`, `forSupervisorRole()` and `forTechnicianRole()` replaced with the production lists, in the same order as `all()`. `forClientUserRole()` is unchanged until its screenshot arrives.
- `Website/Backend/tests/Feature/Dashboard/UserListingTest.php`: admin users created by the test are explicitly given `users.view_list`. These tests cover the user list's site scoping, and the default admin role no longer includes that permission. No other test depends on a removed permission (checked statically).
- **Not run:** the backend suite can't run in the review sandbox (no MySQL; see TEST-01). Run it on MySQL 8 before merging.
- **Not changed:** `RolePermissionSeeder` still uses `syncPermissions`. Running it on production now would reapply exactly these lists. Making it non-destructive (it should only add missing permissions) is still fix plan 1.A step 0(c).
