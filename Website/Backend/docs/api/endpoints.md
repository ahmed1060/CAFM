# Hemaiah API endpoint index

Generated from the application routes. Regenerate with `php scripts/generate-api-docs.php`.

Request and response detail, including fields, lives in [openapi.json](openapi.json) and in the Swagger UI at `public/api-docs/`.
Conventions (authentication, pagination, errors) are in [README.md](README.md).

## Authentication

Register, sign in, password reset, profile, sessions, and the current site.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| POST | `/v1/auth/2fa/send` | Bearer | — | Send Two Factor Code |
| POST | `/v1/auth/2fa/verify` | Bearer | — | Verify Two Factor Code |
| POST | `/v1/auth/change-password` | Bearer | — | Change Password |
| DELETE | `/v1/auth/delete-account` | Bearer | — | Soft-delete the authenticated user's account and revoke all sessions. |
| POST | `/v1/auth/device-tokens` | Bearer | — | Register or update a device token for the authenticated user. |
| DELETE | `/v1/auth/device-tokens` | Bearer | — | Remove a device token for the authenticated user. |
| POST | `/v1/auth/forgot-password` | Public | — | Step 1 — Send a 6-digit OTP to the given email for password reset. |
| POST | `/v1/auth/login` | Public | — | Login user and return token. |
| POST | `/v1/auth/logout` | Bearer | — | Logout user. |
| GET | `/v1/auth/profile` | Bearer | — | Get authenticated user. |
| PUT | `/v1/auth/profile` | Bearer | — | Update authenticated user profile fields. |
| POST | `/v1/auth/reset-password` | Public | — | Send reset link (email only) or set a new password (email + reset token + password). |
| GET | `/v1/auth/security-overview` | Bearer | — | Get authentication/security overview for the mobile security screen. |
| DELETE | `/v1/auth/sessions` | Bearer | — | Revoke a specific session token for the authenticated user. |
| POST | `/v1/auth/verify-reset-otp` | Public | — | Step 2 — Verify the OTP and receive a short-lived reset token (valid 15 min). |
| PATCH | `/v1/me` | Bearer | — | Set current site for non-admin (for list/create scope). |

## Media

Temporary file uploads. Store the returned path, then attach it when creating a record.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/media/file` | Public | — | Show |
| POST | `/v1/media/upload` | Bearer | — | Upload a single temporary file. |
| POST | `/v1/media/upload-multiple` | Bearer | — | Upload multiple temporary files. |

## Reports

Home dashboard cards and analytics for the web dashboard.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/reports/analytics` | Bearer | `analytics.view` | GET /v1/reports/analytics |
| GET | `/v1/reports/dashboard` | Bearer | — | GET /v1/reports/dashboard |
| GET | `/v1/reports/dashboard/cards/{card_key}/details` | Bearer | — | GET /v1/reports/dashboard/cards/{card_key}/details |

## Mobile

Mobile home stats, the mobile reports catalog, and the short incident create payload.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/mobile/dashboard/stats` | Bearer | — | Stats |
| POST | `/v1/mobile/incidents` | Bearer | `incidents.create` | Mobile create incident (minimal payload based on mobile screen). |
| GET | `/v1/mobile/reports` | Bearer | — | Index |

## Companies

Client companies, stats, and export.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/companies` | Bearer | `companies.view_list` | Display a listing of companies. |
| POST | `/v1/companies` | Bearer | `companies.create` | Store a newly created company. |
| GET | `/v1/companies/export` | Bearer | `companies.view_list` | Export companies to Excel (same columns as index). |
| GET | `/v1/companies/stats` | Bearer | `companies.view_list` | Get company statistics for dashboard cards. |
| GET | `/v1/companies/{company}` | Bearer | `companies.configure_settings` | Display the specified company. |
| PUT | `/v1/companies/{company}` | Bearer | `companies.configure_settings` | Update the specified company. |
| PATCH | `/v1/companies/{company}` | Bearer | `companies.configure_settings` | Update the specified company. |
| DELETE | `/v1/companies/{company}` | Bearer | `companies.delete` | Remove the specified company. |

## Settings

Company client profile, notification preferences, and security settings.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| PUT | `/v1/settings/client-info` | Bearer | `settings.client_info`, `settings.notification`, `settings.security` | Update the Client Information section (company name, emails, phone). |
| PUT | `/v1/settings/notification-settings` | Bearer | `settings.client_info`, `settings.notification`, `settings.security` | Update the Notification Settings section. |
| PUT | `/v1/settings/security` | Bearer | `settings.client_info`, `settings.notification`, `settings.security` | Update the Security Settings section (two-factor authentication toggle). |

## Sites

Sites, onboarding, import and export, manager assignment, and deactivation.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/sites` | Bearer | `sites.view_list` | Display a listing of sites. |
| POST | `/v1/sites` | Bearer | `sites.create` | Store a newly created site. |
| GET | `/v1/sites/export` | Bearer | `sites.export` | Export sites to Excel with the same filters as index (company_id, status, site_type, search_key, etc.). |
| GET | `/v1/sites/export-full` | Bearer | `sites.export` | Export all site-scoped business data as one Excel workbook (one sheet per entity). |
| POST | `/v1/sites/import` | Bearer | `sites.import_bulk` | Import sites from the template. |
| GET | `/v1/sites/template` | Bearer | `sites.download_template` | Download Excel template for bulk site import (dropdowns + Companies reference sheet). |
| POST | `/v1/sites/{id}/assign-manager` | Bearer | `sites.assign_manager` | Assign a site manager to a site. |
| PATCH | `/v1/sites/{id}/deactivate` | Bearer | `sites.deactivate` | Deactivate the specified site (set status = INACTIVE). |
| GET | `/v1/sites/{site}` | Bearer | `sites.view_details` | Display the specified site. |
| PUT | `/v1/sites/{site}` | Bearer | `sites.edit` | Update the specified site. |
| PATCH | `/v1/sites/{site}` | Bearer | `sites.edit` | Update the specified site. |
| DELETE | `/v1/sites/{site}` | Bearer | `sites.delete` | Remove the specified site. |

## Site service SLAs

Response and resolution targets for a site, service type, and priority.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/site-service-slas` | Bearer | `sites.edit` | Display a listing of SLA configurations. |
| POST | `/v1/site-service-slas` | Bearer | `sites.edit` | Store a newly created SLA configuration. |
| GET | `/v1/site-service-slas/{site_service_sla}` | Bearer | `sites.edit` | Display the specified SLA configuration. |
| PUT | `/v1/site-service-slas/{site_service_sla}` | Bearer | `sites.edit` | Update the specified SLA configuration. |
| PATCH | `/v1/site-service-slas/{site_service_sla}` | Bearer | `sites.edit` | Update the specified SLA configuration. |
| DELETE | `/v1/site-service-slas/{site_service_sla}` | Bearer | `sites.edit` | Remove the specified SLA configuration. |

## Zones

Zones inside a site.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/zones` | Bearer | `sites.view_list`, `sites.edit` | Display a listing of zones. |
| POST | `/v1/zones` | Bearer | `sites.edit` | Store a newly created zone. |
| GET | `/v1/zones/{zone}` | Bearer | `sites.view_list`, `sites.edit` | Display the specified zone. |
| PUT | `/v1/zones/{zone}` | Bearer | `sites.edit` | Update the specified zone. |
| PATCH | `/v1/zones/{zone}` | Bearer | `sites.edit` | Update the specified zone. |
| DELETE | `/v1/zones/{zone}` | Bearer | `sites.edit` | Remove the specified zone. |

## Buildings

Buildings, their floors and units, and spreadsheet import.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/buildings` | Bearer | `sites.view_list`, `sites.edit` | Display a listing of buildings. |
| POST | `/v1/buildings` | Bearer | `sites.view_list`, `sites.edit` | Store a newly created building. |
| POST | `/v1/buildings/import` | Bearer | `sites.view_list`, `sites.edit` | Import buildings from template. |
| GET | `/v1/buildings/template` | Bearer | `sites.view_list`, `sites.edit` | Download Excel template for bulk building import. |
| GET | `/v1/buildings/{building}` | Bearer | `sites.view_list`, `sites.edit` | Display the specified building. |
| PUT | `/v1/buildings/{building}` | Bearer | `sites.view_list`, `sites.edit` | Update the specified building. |
| PATCH | `/v1/buildings/{building}` | Bearer | `sites.view_list`, `sites.edit` | Update the specified building. |
| DELETE | `/v1/buildings/{building}` | Bearer | `sites.view_list`, `sites.edit` | Remove the specified building. |
| GET | `/v1/buildings/{building}/floors` | Bearer | `sites.view_list`, `sites.edit` | List floors for a building (building must exist and belong to user's site). |
| GET | `/v1/buildings/{building}/units` | Bearer | `sites.view_list`, `sites.edit` | List units for a building. |

## Floors

Floors inside a building, and spreadsheet import.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/floors` | Bearer | `sites.view_list`, `sites.edit` | Display a listing of floors, scoped by building->site. |
| POST | `/v1/floors` | Bearer | `sites.edit` | Store |
| POST | `/v1/floors/import` | Bearer | `sites.edit` | Import floors from template. |
| GET | `/v1/floors/template` | Bearer | `sites.edit` | Download Excel template for bulk floor import. |
| GET | `/v1/floors/{floor}` | Bearer | `sites.view_list`, `sites.edit` | Show |
| PUT | `/v1/floors/{floor}` | Bearer | `sites.edit` | Update |
| PATCH | `/v1/floors/{floor}` | Bearer | `sites.edit` | Update |
| DELETE | `/v1/floors/{floor}` | Bearer | `sites.edit` | Destroy |
| GET | `/v1/floors/{floor}/units` | Bearer | `sites.edit` | List units on this floor. |

## Units

Units (spaces) inside a floor or building, and spreadsheet import.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/units` | Bearer | `sites.view_list`, `sites.edit` | List units. |
| POST | `/v1/units` | Bearer | `sites.edit` | Store |
| POST | `/v1/units/import` | Bearer | `sites.edit` | Import units from template. |
| GET | `/v1/units/template` | Bearer | `sites.edit` | Download Excel template for bulk unit import. |
| GET | `/v1/units/{unit}` | Bearer | `sites.view_list`, `sites.edit` | Show |
| PUT | `/v1/units/{unit}` | Bearer | `sites.edit` | Update |
| PATCH | `/v1/units/{unit}` | Bearer | `sites.edit` | Update |
| DELETE | `/v1/units/{unit}` | Bearer | `sites.edit` | Destroy |

## Departments

Departments used to scope work and users.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/departments` | Bearer | `departments.view_list` | Display a listing of departments. |
| POST | `/v1/departments` | Bearer | `departments.create` | Store a newly created department. |
| GET | `/v1/departments/{department}` | Bearer | `departments.view_details` | Display the specified department. |
| PUT | `/v1/departments/{department}` | Bearer | `departments.edit` | Update the specified department. |
| PATCH | `/v1/departments/{department}` | Bearer | `departments.edit` | Update the specified department. |
| DELETE | `/v1/departments/{department}` | Bearer | `departments.delete` | Remove the specified department. |

## Users

User accounts, site and department assignment, status, and technician lookup.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/users` | Bearer | `users.view_list` | Display a listing of users. |
| POST | `/v1/users` | Bearer | `users.create` | Store a newly created user. |
| POST | `/v1/users/bulk-activate` | Bearer | `users.activate` | Bulk activate users and email random passwords. |
| GET | `/v1/users/stats` | Bearer | `users.view_list` | Get user statistics for dashboard cards. |
| GET | `/v1/users/technicians` | Bearer | `users.view_list` | List technicians following existing list/scoping rules. |
| POST | `/v1/users/{id}/assign-departments` | Bearer | `users.edit` | Assign multiple departments to a user. |
| POST | `/v1/users/{id}/assign-sites` | Bearer | `users.assign_to_site` | Assign multiple sites to a user (for Site Manager and Supervisor roles). |
| DELETE | `/v1/users/{userId}/sites/{siteId}` | Bearer | `users.assign_to_site` | Remove a site assignment from a user. |
| GET | `/v1/users/{user}` | Bearer | `users.view_details` | Display the specified user. |
| PUT | `/v1/users/{user}` | Bearer | `users.edit` | Update the specified user. |
| PATCH | `/v1/users/{user}` | Bearer | `users.edit` | Update the specified user. |
| DELETE | `/v1/users/{user}` | Bearer | `users.delete` | Remove the specified user. |
| PATCH | `/v1/users/{user}/status` | Bearer | — | Deactivate or update user status. |

## Roles and permissions

Role catalogue and the permissions granted to each role.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/permissions` | Bearer | `roles.view_permissions` | Catalogue of all permissions (guard web) for role-configuration UI. |
| GET | `/v1/roles` | Bearer | `roles.view_permissions` | All roles (guard web) for role-configuration UI. |
| GET | `/v1/roles/{role_id}/permissions` | Bearer | `roles.view_permissions` | Permissions currently assigned to the given role (guard web). |
| PUT | `/v1/roles/{role_id}/permissions` | Bearer | `roles.assign_permissions` | Replace a role's permissions with the given set (Spatie sync). |

## Supervisor

Supervisor home, team, tasks, and analytics.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/supervisor/analytics` | Bearer | — | Team performance analytics for the supervisor's site (calendar month). |
| GET | `/v1/supervisor/dashboard` | Bearer | — | Supervisor mobile dashboard: team overview, tasks this week (by day), top performers. |
| GET | `/v1/supervisor/home` | Bearer | — | Supervisor dashboard home: team size, work order counts, recent unassigned tasks. |
| GET | `/v1/supervisor/members` | Bearer | — | Technicians assigned to the supervisor's current site (team list for UI cards). |
| GET | `/v1/supervisor/profile` | Bearer | — | Supervisor profile for mobile: identity, contact, site, and site-scoped performance stats. |
| GET | `/v1/supervisor/task-details/{id}` | Bearer | — | Work order detail for assignment UI + technicians on this site who are available (active account). |
| GET | `/v1/supervisor/tasks` | Bearer | — | List work orders for the supervisor's current site with tab filters: all \| unassigned (no assignee) \| pending (PENDING_REVIEW) \| done (CLOSED). |

## Manager

Site manager home and analytics.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/manager/analytics` | Bearer | — | Manager analytics (Year to Date) for current site. |
| GET | `/v1/manager/home` | Bearer | — | Manager dashboard home cards for current site. |

## Notifications

In-app notifications for the signed-in user.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/notifications` | Bearer | — | List notifications for the authenticated dashboard user. |
| PUT | `/v1/notifications/mark` | Bearer | — | Bulk mark current user's notifications as read. |
| GET | `/v1/notifications/unread-count` | Bearer | — | Get unread notifications count for the authenticated user. |
| GET | `/v1/notifications/{notification}` | Bearer | — | Show one notification and mark it as read. |

## System logs

Audit log of system actions.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/system-logs` | Bearer | — | Paginated system audit log (assets / work orders). |
| GET | `/v1/system-logs/{system_log}` | Bearer | — | Show |

## Asset categories

Global asset category tree (category, sub-category, type).

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/asset-categories` | Bearer | `assets.view_list`, `assets.view_details` | List categories with optional filters. |
| POST | `/v1/asset-categories` | Bearer | `assets.view_list`, `assets.view_details` | Store a new category/subcategory/type. |
| GET | `/v1/asset-categories/{asset_category}` | Bearer | `assets.view_list`, `assets.view_details` | Display a single asset category. |
| PUT | `/v1/asset-categories/{asset_category}` | Bearer | `assets.view_list`, `assets.view_details` | Update the specified asset category. |
| PATCH | `/v1/asset-categories/{asset_category}` | Bearer | `assets.view_list`, `assets.view_details` | Update the specified asset category. |
| DELETE | `/v1/asset-categories/{asset_category}` | Bearer | `assets.view_list`, `assets.view_details` | Remove the specified asset category. |

## Reference data

Dropdown catalogues: every fixed list the apps show, service types, maintenance categories, and company industries.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/company-industries` | Bearer | — | List company industries for dropdowns (id + name). |
| GET | `/v1/meta/enums` | Bearer | — | List every fixed list the apps show (statuses, types, priorities), in English and Arabic. |
| GET | `/v1/service-types` | Bearer | — | List service types for dropdowns (id + name). |

## PPM plans

Preventive maintenance plans, renewal, technicians, and import/export.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/ppm-plans` | Bearer | `ppm.view_list` | Display a listing of PPM plans. |
| POST | `/v1/ppm-plans` | Bearer | `ppm.create_plan` | Store a newly created PPM plan. |
| GET | `/v1/ppm-plans/export` | Bearer | `ppm.view_list` | Export PPM plans to Excel (same filters/scoping as index). |
| POST | `/v1/ppm-plans/import` | Bearer | `ppm.create_plan` | Upload filled PPM plan template (Excel) and create plans. |
| GET | `/v1/ppm-plans/stats` | Bearer | `ppm.view_list` | Get PPM plan statistics using the same site scope as the list. |
| GET | `/v1/ppm-plans/template` | Bearer | `ppm.create_plan` | Download Excel template for filling PPM plan data. |
| POST | `/v1/ppm-plans/{id}/renew` | Bearer | `ppm.create_plan` | Renew a completed PPM plan: - sets status back to ACTIVE - recalculates next_due from last_completed (fallback: today) - does not create work orders immediately |
| GET | `/v1/ppm-plans/{id}/technicians` | Bearer | `ppm.view_details` | Get technicians for a PPM plan (users with Technician role assigned to the plan's site). |
| GET | `/v1/ppm-plans/{ppm_plan}` | Bearer | `ppm.view_details` | Display the specified PPM plan with full details. |
| PUT | `/v1/ppm-plans/{ppm_plan}` | Bearer | `ppm.create_plan` | Update the specified PPM plan. |
| PATCH | `/v1/ppm-plans/{ppm_plan}` | Bearer | `ppm.create_plan` | Update the specified PPM plan. |
| DELETE | `/v1/ppm-plans/{ppm_plan}` | Bearer | `ppm.create_plan` | Remove the specified PPM plan. |

## Open PPMs

Generated PPM work orders: list, hold, progress, and completion.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/open-ppms` | Bearer | `ppm.view_list` | Get PPM work orders linked to a plan. |
| POST | `/v1/open-ppms/bulk` | Bearer | — | Bulk assign open PPMs to a technician, or bulk delete them. |
| GET | `/v1/open-ppms/export` | Bearer | `ppm.view_list` | Export Open PPMs as Excel (same filters as index). |
| GET | `/v1/open-ppms/stats` | Bearer | `ppm.view_list` | Stats for Open PPM dashboard cards (work_orders where work_order_type = PPM). |
| GET | `/v1/open-ppms/technicians` | Bearer | `work_orders.assign` | List technicians for open PPM assignment UI. |
| GET | `/v1/open-ppms/{id}` | Bearer | `ppm.view_details` | Show one open PPM by work order id (work_order_type = PPM, with checklist and tasks). |
| POST | `/v1/open-ppms/{id}/complete` | Bearer | `work_orders.edit` | Complete open PPM (closed). |
| POST | `/v1/open-ppms/{id}/set-on-hold` | Bearer | `work_orders.edit` | Set open PPM work order on hold (reason + remarks required). |
| POST | `/v1/open-ppms/{id}/set-on-progress` | Bearer | `work_orders.edit` | Resume an open PPM work order from on-hold back to in-progress. |
| GET | `/v1/open-ppms/{id}/technicians` | Bearer | `work_orders.assign` | List technicians for a specific open PPM (assign screen). |

## Incidents

Incident reports, media, contributing factors, and import/export.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/incidents` | Bearer | `incidents.view_list` | Display a listing of incidents. |
| POST | `/v1/incidents` | Bearer | `incidents.create` | Store a newly created resource in storage. |
| GET | `/v1/incidents/contributing-factors` | Bearer | `incidents.view_list` | Get list of contributing factors (fixed list for frontend). |
| GET | `/v1/incidents/export` | Bearer | `incidents.view_list` | Export incidents to Excel (same query-string filters/scope as index). |
| POST | `/v1/incidents/import` | Bearer | `incidents.import_bulk` | Upload filled incident template (Excel) and create incidents. |
| GET | `/v1/incidents/stats` | Bearer | `incidents.view_list` | Get incident statistics for dashboard cards. |
| GET | `/v1/incidents/template` | Bearer | `incidents.import_bulk` | Download Excel template for filling incident data. |
| GET | `/v1/incidents/{incident}` | Bearer | `incidents.view_details` | Display the specified resource. |
| PUT | `/v1/incidents/{incident}` | Bearer | `incidents.edit` | Update the specified resource in storage. |
| PATCH | `/v1/incidents/{incident}` | Bearer | `incidents.edit` | Update the specified resource in storage. |
| DELETE | `/v1/incidents/{incident}` | Bearer | `incidents.delete` | Remove the specified resource from storage. |
| POST | `/v1/incidents/{incident}/media` | Bearer | `incidents.edit` | Store multiple incident media records for a single incident. |

## Checklists

Maintenance checklists and the assets they can be filtered against.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/checklists` | Bearer | `ppm.create_plan` | Display a listing of checklists. |
| POST | `/v1/checklists` | Bearer | `ppm.create_plan` | Store a newly created checklist. |
| GET | `/v1/checklists/export` | Bearer | `ppm.create_plan` | Export checklists to CSV (same query-string filters as index). |
| GET | `/v1/checklists/filter-assets` | Bearer | `ppm.create_plan` | Assets for checklist dropdowns (create/edit form or list filter). |
| POST | `/v1/checklists/import` | Bearer | `ppm.create_plan` | Upload filled checklist template (Excel) and create checklists in ppm_checklists table. |
| GET | `/v1/checklists/stats` | Bearer | `ppm.create_plan` | Get statistics for checklists (templates) grouped by frequency. |
| GET | `/v1/checklists/template` | Bearer | `ppm.create_plan` | Download Excel template for filling PPM checklist data. |
| GET | `/v1/checklists/{checklist}` | Bearer | `ppm.create_plan` | Display the specified checklist. |
| DELETE | `/v1/checklists/{checklist}` | Bearer | `ppm.create_plan` | Remove the specified checklist. |
| PUT | `/v1/checklists/{checklist}` | Bearer | `ppm.create_plan` | Update the specified checklist. |

## Checklist task groups

Groups of tasks inside a checklist. Filter with checklist_id.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/checklist-task-groups` | Bearer | — | List all task groups (global catalogue for select options). |
| POST | `/v1/checklist-task-groups` | Bearer | — | Store |
| GET | `/v1/checklist-task-groups/{checklist_task_group}` | Bearer | — | Show |
| PUT | `/v1/checklist-task-groups/{checklist_task_group}` | Bearer | — | Update |
| PATCH | `/v1/checklist-task-groups/{checklist_task_group}` | Bearer | — | Update |
| DELETE | `/v1/checklist-task-groups/{checklist_task_group}` | Bearer | — | Destroy |

## Maintenance tasks

Tasks that belong to a checklist.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/maintenance-tasks` | Bearer | `ppm.create_plan` | Display a listing of maintenance tasks. |
| POST | `/v1/maintenance-tasks` | Bearer | `ppm.create_plan` | Store a newly created maintenance task. |
| POST | `/v1/maintenance-tasks/import` | Bearer | `ppm.create_plan` | Upload filled maintenance task template (Excel) and create tasks in maintenance_tasks table. |
| GET | `/v1/maintenance-tasks/template` | Bearer | `ppm.create_plan` | Download Excel template for filling maintenance task data. |
| GET | `/v1/maintenance-tasks/{maintenance_task}` | Bearer | `ppm.create_plan` | Display the specified maintenance task. |
| PUT | `/v1/maintenance-tasks/{maintenance_task}` | Bearer | `ppm.create_plan` | Update the specified maintenance task. |
| PATCH | `/v1/maintenance-tasks/{maintenance_task}` | Bearer | `ppm.create_plan` | Update the specified maintenance task. |
| DELETE | `/v1/maintenance-tasks/{maintenance_task}` | Bearer | `ppm.create_plan` | Remove the specified maintenance task. |

## Work permits

Permits to work, including the assets covered by a permit.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/work-permits` | Bearer | `work_permits.view_list` | Display a listing of work permits. |
| POST | `/v1/work-permits` | Bearer | `work_permits.create` | Store a newly created work permit. |
| GET | `/v1/work-permits/export` | Bearer | `work_permits.view_list` | Export work permits to Excel (same query-string filters as index). |
| POST | `/v1/work-permits/import` | Bearer | `work_permits.import_bulk` | Import work permits from uploaded Excel template. |
| GET | `/v1/work-permits/stats` | Bearer | `work_permits.view_list` | Get work permit statistics for dashboard cards. |
| GET | `/v1/work-permits/template` | Bearer | `work_permits.import_bulk` | Download Excel template for work permits import. |
| DELETE | `/v1/work-permits/{id}/assets/{assetId}` | Bearer | `work_permits.detach_assets` | Detach assets from a work permit. |
| POST | `/v1/work-permits/{id}/attach-assets` | Bearer | `work_permits.attach_assets` | Attach assets to a work permit. |
| POST | `/v1/work-permits/{id}/sync-assets` | Bearer | `work_permits.sync_assets` | Sync assets for a work permit (replace all existing with new ones). |
| GET | `/v1/work-permits/{work_permit}` | Bearer | `work_permits.view_details` | Display the specified work permit. |
| PUT | `/v1/work-permits/{work_permit}` | Bearer | `work_permits.edit` | Update the specified work permit. |
| PATCH | `/v1/work-permits/{work_permit}` | Bearer | `work_permits.edit` | Update the specified work permit. |
| DELETE | `/v1/work-permits/{work_permit}` | Bearer | `work_permits.delete` | Remove the specified work permit. |

## Work permit tasks

Tasks defined on a work permit.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/work-permit-tasks` | Bearer | `work_permit_tasks.view_list` | Display a listing of work permit tasks. |
| POST | `/v1/work-permit-tasks` | Bearer | `work_permit_tasks.create` | Store a newly created work permit task. |
| POST | `/v1/work-permit-tasks/import` | Bearer | `work_permit_tasks.import_bulk` | Import work permit tasks from uploaded Excel template. |
| GET | `/v1/work-permit-tasks/template` | Bearer | `work_permit_tasks.import_bulk` | Download Excel template for work permit tasks import. |
| GET | `/v1/work-permit-tasks/{work_permit_task}` | Bearer | `work_permit_tasks.view_details` | Display the specified work permit task. |
| PUT | `/v1/work-permit-tasks/{work_permit_task}` | Bearer | `work_permit_tasks.edit` | Update the specified work permit task. |
| PATCH | `/v1/work-permit-tasks/{work_permit_task}` | Bearer | `work_permit_tasks.edit` | Update the specified work permit task. |
| DELETE | `/v1/work-permit-tasks/{work_permit_task}` | Bearer | `work_permit_tasks.delete` | Remove the specified work permit task. |

## Corrective work orders

Corrective requests and their assignment, hold, completion, and close flow.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/corrective-work-orders` | Bearer | `corrective_requests.view_list` | Display a listing of corrective work orders. |
| POST | `/v1/corrective-work-orders` | Bearer | `corrective_requests.create` | Store a newly created corrective work order. |
| GET | `/v1/corrective-work-orders/stats` | Bearer | `corrective_requests.view_list` | Get statistics for corrective work orders created by the current user. |
| GET | `/v1/corrective-work-orders/technicians` | Bearer | `corrective_requests.assign` | List technicians with corrective work order statistics for assignment UI. |
| GET | `/v1/corrective-work-orders/{corrective_work_order}` | Bearer | `corrective_requests.view_details` | Display the specified corrective work order. |
| PUT | `/v1/corrective-work-orders/{corrective_work_order}` | Bearer | `corrective_requests.edit` | Update the specified corrective work order. |
| PATCH | `/v1/corrective-work-orders/{corrective_work_order}` | Bearer | `corrective_requests.edit` | Update the specified corrective work order. |
| DELETE | `/v1/corrective-work-orders/{corrective_work_order}` | Bearer | `corrective_requests.delete` | Remove the specified corrective work order. |
| POST | `/v1/corrective-work-orders/{id}/assign` | Bearer | `corrective_requests.assign` | Assign corrective work order to a technician. |
| POST | `/v1/corrective-work-orders/{id}/close` | Bearer | `corrective_requests.close` | Close corrective work order (from pending_review). |
| POST | `/v1/corrective-work-orders/{id}/complete` | Bearer | `corrective_requests.change_status` | Complete work (status pending_review). |
| POST | `/v1/corrective-work-orders/{id}/reassign-same` | Bearer | `corrective_requests.change_status` | Supervisor action: re-assign to the SAME technician (send back from pending review). |
| POST | `/v1/corrective-work-orders/{id}/set-on-hold` | Bearer | `corrective_requests.change_status` | Set corrective work order on hold. |
| POST | `/v1/corrective-work-orders/{id}/set-on-progress` | Bearer | `corrective_requests.set_on_progress` | Resume a corrective work order from on-hold back to in-progress. |
| POST | `/v1/corrective-work-orders/{id}/spare-parts-requests` | Bearer | `corrective_requests.upload_attachment` | Create a spare parts request for a corrective work order. |
| GET | `/v1/corrective-work-orders/{id}/spare-parts-requests` | Bearer | `corrective_requests.view_details` | Get all spare parts requests for a corrective work order. |
| POST | `/v1/corrective-work-orders/{id}/start` | Bearer | `corrective_requests.change_status` | Start work (status in_progress). |
| GET | `/v1/corrective-work-orders/{id}/technicians` | Bearer | `corrective_requests.assign` | List technicians for a specific corrective (assign screen). |

## Work orders

Shared work-order actions: assignment, checklist tasks, and spare parts.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/work-orders/my-assigned` | Bearer | `work_orders.view` | List work orders assigned to authenticated user (token-based). |
| GET | `/v1/work-orders/my-assigned/performance` | Bearer | `work_orders.view` | Performance stats for authenticated assignee (mobile dashboard). |
| GET | `/v1/work-orders/my-assigned/stats` | Bearer | `work_orders.view` | Get stats for work orders assigned to authenticated user (token-based). |
| POST | `/v1/work-orders/{id}/assign` | Bearer | `work_orders.assign` | Assign PPM work order to a technician. |
| POST | `/v1/work-orders/{id}/set-on-hold` | Bearer | `corrective_requests.change_status` | Set corrective work order on hold. |
| POST | `/v1/work-orders/{id}/set-on-progress` | Bearer | `corrective_requests.set_on_progress` | Resume a corrective work order from on-hold back to in-progress. |
| GET | `/v1/work-orders/{id}/tasks` | Bearer | `work_orders.edit` | Get maintenance tasks for a work order (with completion status). |
| POST | `/v1/work-orders/{id}/tasks/complete` | Bearer | `work_orders.edit` | Complete/uncomplete multiple tasks for a work order. |
| PUT | `/v1/work-orders/{id}/tasks/{taskId}` | Bearer | `work_orders.edit` | Update a single task completion status. |
| DELETE | `/v1/work-orders/{id}/tasks/{taskId}` | Bearer | `work_orders.edit` | Uncomplete a task (remove completion). |
| GET | `/v1/work-orders/{work_order}/spare-parts` | Bearer | `work_orders.view` | GET /api/v1/work-orders/{work_order}/spare-parts |
| POST | `/v1/work-orders/{work_order}/spare-parts` | Bearer | `work_orders.edit` | POST /api/v1/work-orders/{work_order}/spare-parts `asset_id` is taken from the work order automatically. |

## Spare parts

Spare parts recorded against a work order.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| PATCH | `/v1/spare-parts/{work_order_spare_part}` | Bearer | `work_orders.edit` | PATCH /api/v1/spare-parts/{work_order_spare_part} |
| DELETE | `/v1/spare-parts/{work_order_spare_part}` | Bearer | `work_orders.edit` | DELETE /api/v1/spare-parts/{work_order_spare_part} |

## Assets

Asset register, QR codes, media, related PPM plans, and import/export.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/asset-media` | Bearer | `assets.view_list`, `assets.view_details`, `assets.edit` | Display a listing of asset media. |
| POST | `/v1/asset-media` | Bearer | `assets.view_list`, `assets.view_details`, `assets.edit` | Store a newly created asset media record. |
| POST | `/v1/asset-media/bulk` | Bearer | `assets.view_list`, `assets.view_details`, `assets.edit` | Store multiple asset media records. |
| GET | `/v1/asset-media/{asset_medium}` | Bearer | `assets.view_list`, `assets.view_details`, `assets.edit` | Display the specified asset media. |
| PUT | `/v1/asset-media/{asset_medium}` | Bearer | `assets.view_list`, `assets.view_details`, `assets.edit` | Update the specified asset media. |
| PATCH | `/v1/asset-media/{asset_medium}` | Bearer | `assets.view_list`, `assets.view_details`, `assets.edit` | Update the specified asset media. |
| DELETE | `/v1/asset-media/{asset_medium}` | Bearer | `assets.view_list`, `assets.view_details`, `assets.edit` | Remove the specified asset media. |
| GET | `/v1/assets` | Bearer | `assets.view_list` | Display a listing of assets. |
| POST | `/v1/assets` | Bearer | `assets.register` | Store a newly created asset. |
| GET | `/v1/assets/export` | Bearer | `assets.export` | Export assets to Excel using the same filters as index (query string: site_id, company_id, category_id, sub_category_id, type_id, status, search_key, etc.). |
| POST | `/v1/assets/import` | Bearer | `assets.import_bulk` | Upload filled asset template (Excel) and create assets. |
| POST | `/v1/assets/scan-qr` | Bearer | `assets.scan_qr` | Technician scan QR: returns structured asset scan result matching the mobile UI. |
| GET | `/v1/assets/stats` | Bearer | `assets.view_list` | Get asset status counters for dashboard cards. |
| GET | `/v1/assets/template` | Bearer | `assets.import_bulk` | Download Excel template for filling asset data. |
| GET | `/v1/assets/{asset}` | Bearer | `assets.view_details` | Display the specified asset. |
| PUT | `/v1/assets/{asset}` | Bearer | `assets.edit` | Update the specified asset. |
| PATCH | `/v1/assets/{asset}` | Bearer | `assets.edit` | Update the specified asset. |
| DELETE | `/v1/assets/{asset}` | Bearer | `assets.delete` | Remove the specified asset. |
| POST | `/v1/assets/{asset}/media` | Bearer | `assets.view_list`, `assets.view_details`, `assets.edit` | Store multiple asset media records for a single asset. |
| GET | `/v1/assets/{asset}/ppm-plans` | Bearer | `assets.view_details` | PPM plans associated with this asset (asset_ppm_plan). |
| GET | `/v1/assets/{asset}/qr-code` | Bearer | `assets.view_details` | Download the asset QR code as a PNG file. |

## Imports and exports

Status of queued spreadsheet imports and exports.

| Method | Path | Auth | Permission | Summary |
| --- | --- | --- | --- | --- |
| GET | `/v1/exports/{uuid}` | Bearer | — | Show |
| GET | `/v1/exports/{uuid}/download` | Bearer | — | Download |
| GET | `/v1/import-batches/{uuid}` | Bearer | — | Poll import batch status and result (same payload shape as synchronous import when completed). |

