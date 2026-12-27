# Phase 1 development-server testing

The owner runs these checks at each stage gate and records the results in `PHASE-1-LOG.md`. Codex runs automated checks in its Cloud environment.

## Every deploy

The owner runs these steps on the V2 development server. Use test accounts and records prepared for that server.

Once the **Deploy** workflow can reach the server (`deploy/README.md`, an open question on SSH access), its `deploy` and `rollback` runs replace steps 2 and 4: `deploy/release.sh` takes the backup when migrations are pending, builds the caches and restarts Horizon and Reverb. Until then, follow the steps below by hand.

1. Record the deployed backend commit, web bundle and development configuration. Pause writes and workers while taking a matching database and uploads backup. From the backend release directory, use the commands below with the development database settings and a protected backup directory outside the web root. MySQL prompts for the password. Check that both commands succeed and that `tar -tzf` can list the archive. Keep the first Stage 0 backup for the separate-database upgrade rehearsal in P1-43.

   ```sh
   mysqldump --single-transaction --routines --triggers -h '<dev-db-host>' -u '<dev-db-user>' -p '<dev-db-name>' > '<backup-dir>/database.sql'
   tar -czf '<backup-dir>/uploads.tar.gz' -C storage app
   ```

2. Deploy the reviewed `v2` commit. From `Website/Backend`, run `composer install --no-dev --no-interaction`, then `php artisan migrate --force`. Rebuild Laravel's caches with `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache` and `php artisan event:cache`. Run `php artisan horizon:terminate` if Horizon consumes the queue, or `php artisan queue:restart` for standalone workers. Restart Reverb with `php artisan reverb:restart` if it is configured. Verify the process manager started the configured workers and Reverb on the new release.
3. From `Website/Frontend`, install the locked dependencies with `npm ci` and build with `VITE_BASE_URL=https://<dev-api-host> npm run build`. Publish the new web bundle. For mobile, install the debug build or build an internal Android APK from `Mobile App` with `flutter build apk --dart-define=TAMEER_INTERNAL_ANDROID=true`. Confirm the internal build is targeting the development API before signing in.
4. If a deploy check fails, pause writes and workers. Switch back to the previous backend release and web bundle if one exists, then rebuild the previous release's caches and restart its workers and Reverb. If database or uploads changes must be reverted, restore the pre-deploy SQL dump into a clean development database using `mysql -h '<dev-db-host>' -u '<dev-db-user>' -p '<clean-dev-db-name>' < '<backup-dir>/database.sql'`. Extract `uploads.tar.gz` into a clean staging directory and replace the development `storage/app` directory with the extracted `app` directory, retaining the post-deploy data for diagnosis. Point the development configuration to the restored database, verify storage permissions and rerun the smoke test. For the first deploy, restore the pre-deploy state and keep V2 offline if there is no previous release.

### Smoke test by role

Use a development site with a supervisor, an assigned technician, a client user, an open PPM and configured notifications. Sign in as each role below and check the expected landing page and allowed actions. Carry one corrective through creation, assignment, execution and closure across the roles. Complete the assigned PPM, then check that the configured recipients receive the notifications for the two workflows. Record unexpected results under "Dev-server test results" in the Phase 1 log.

| Role | App | Check and expected result |
|---|---|---|
| Super admin | Web | Open the dashboard, Roles and the corrective and PPM lists. The new records are visible and Roles opens. |
| Company admin | Web | Open the dashboard and assign a corrective at the test site. Verify the assignee and status in the detail view. |
| Site manager | Web | Open the dashboard and review the completed corrective at the test site. Close it and verify the closed status. |
| Supervisor | Web | Open the dashboard and assign the open PPM to the technician. Verify the assignee in the PPM details. |
| Technician | Mobile | Open the assigned work list, progress the corrective, then tick the required PPM tasks and complete the PPM. Verify both statuses and the assignment notification. The web home dashboard is unavailable for this role. |
| Client user | Mobile and web | Open the web dashboard and try creating the corrective from mobile. Verify its status from the client request list and check the client notification if configured. The known mobile department picker issue (WO-03 / FRM-02) may block creation. If it does, record it and use the web client form or have the company admin create the smoke-test record so the lifecycle can continue. |

## Stage 0

### Deploy notes

- P1-00 changes the PHPUnit bootstrap only. This task requires no deploy step or production configuration change.
- P1-01 tracks the Horizon provider and default configuration. Use the release's `composer.lock` when installing dependencies. The dashboard requires a super-admin Laravel web session in every environment.
- P1-02 makes the Linux web build a pull-request check. Build the Stage 0 web bundle with Node.js 22 from `Website/Frontend` using `npm ci`, `npx tsc -b` and `npm run build`.
- P1-03 adds an additive role seeder and a helper for future permission migrations. The Stage 0 upgrade requires no role reseed or permission migration. On an empty development database, `php artisan seed:roles` initialises the built-in roles. Use `--reset` only when intentionally replacing the built-in grants on a disposable database.

### Checks

- P1-00 has no web or mobile check because it changes only the backend test setup.
- Optional manual check for the developer in Codex Cloud. From `Website/Backend`, run `php vendor/bin/phpunit --filter TestDatabaseGuardTest` using the environment's PHP runtime. Both cases should pass. They verify that attempts to select `tameer` abort before Laravel can run migrations.
- P1-01, developer on the development server. From the deployed `Website/Backend`, run `php artisan about`. It should display application information without a provider or dependency error.
- P1-01, signed-out user in a private browser window. Open `https://<dev-api-host>/horizon` (or the configured Horizon path). Expect HTTP 403. If Laravel web sessions are available, repeat with a company admin and a super admin. Expect HTTP 403 for the company admin and the dashboard for the super admin. `HorizonAuthorizationTest` exercises all three cases in Cloud.
- P1-02, company admin on the web app. Sign in to the Linux-built release and open a section from the sidebar. Expect the dashboard theme and sidebar to render and the selected section to load.
- P1-03, super admin on the web app. Before deploying, use Roles → Permissions to add a grant outside the technician role's defaults, such as asset export, and save it. After deploying, reopen the role and confirm the grant is still selected. On the development server only, run `php artisan seed:roles` twice without `--reset`, reopen the role and verify the grant and its default permissions are still selected. Remove the temporary grant in Roles after the check. P1-18 will exercise the helper in a deployment migration.

## Stage 1

### Deploy notes

- P1-04 removes the two API debug routes. Rebuild Laravel's route cache as part of the normal deploy.
- P1-05 needs no migration or permission reseed. Deploy the API and use the updated internal mobile build for the signup screen check. Installed builds can still submit their signup form, and every new registration receives the Client User role.
- P1-06 needs no migration. `seed:super-admin`, `demo:seed-correctives` and demo/debug seeders exit with an error in Laravel's production environment. Use `php artisan seed:super-admin --email=phase1-admin@example.test` only on a non-production instance. Save the generated password from that run for the first sign-in. If the address already exists, the command leaves the account untouched and reports that it skipped creation.
- P1-07 needs no migration. Existing departments stay shared until P1-30.
- P1-08 adds nullable `users.company_id` through the normal migration step. Existing admins with sites retain their memberships. For an existing admin with no site records, confirm their company and save it in Users before creating their first site.
- P1-09 requires only the API deploy. Keep existing role grants. Bulk activation requires a super admin; it keeps the password the user chose and emails a one-time "Set a new password" link (since P1-25).
- P1-10 needs the updated API, import workers and web build. If an older queued import fails because it has no site, resubmit it with an authorized site. Site-less checklists and their tasks are accessible to super admins until P1-33 settles how global checklists work.
- P1-11 needs the API, import workers and updated web build. Use the usual worker restart to load the import authorization changes. No permission reseed or migration is required. Review failed development imports after deployment, since batches are checked against the submitting user's current permissions.
- P1-12 needs the API, updated web build and updated internal mobile build together. Verify that the email worker delivers codes. Accounts subject to 2FA need to sign in again with the updated clients when their existing session next contacts the API. Clients that lack the code-entry step need the updated build before those accounts can sign in. Codes expire after 10 minutes and pending sessions expire after 15 minutes. No migration is required.
- P1-13 needs only the API deploy. No migration. Files already stored keep their URLs. New uploads get random names. Asset documents now accept images and PDF only, so tell testers who attached other file types.
- P1-13 private files need the API deploy and a writable `storage/app/private` folder (Laravel creates it on first write). Optional: set `MEDIA_SIGNED_URL_MINUTES` (default 30). After deploying, run `php artisan media:move-to-private --dry-run`, read the counts, then run it without `--dry-run`. Run it again at release (plan 7.4) after copying V1 uploads.

- P1-14 needs the API, the web build and a new mobile build. Optional: set `SANCTUM_DEFAULT_EXPIRATION` (minutes, default 10080 = 7 days) and `SANCTUM_EXPIRATION` (minutes, the "remember me" length, default 43200 = 30 days). The scheduler runs `sanctum:prune-expired` daily, so check `schedule:run` is in cron. After the deploy, every token older than the set time stops working, so testers sign in again once. Users of the updated mobile app stay signed in through the update: the app moves their token into secure storage on first start.
- P1-17 needs only the API deploy. No migration. Set `CORS_ALLOWED_ORIGINS` to the web app's origin or origins, comma-separated, for example `https://cafm-dev.example.com` (default: `FRONTEND_URL`, then `APP_URL`). Set `REVERB_ALLOWED_ORIGINS` to the web app's host name without `https://` (default: the host of `FRONTEND_URL`, then `APP_URL`). Set `REVERB_APP_MAX_CONNECTIONS` to a sensible ceiling, for example 1000. Restart Reverb after changing it. Queued emails with passwords, codes or reset links are now encrypted in the queue, so let the queue empty before the deploy or restart the workers right after it. Login limits count per IP and per account; per-IP limits only work once the server sees the real client IP (P1-38).
- P1-17 follow-up needs only the API deploy. No migration. Leave `API_DOCS_ENABLED` unset (off) on the dev server and production unless the owner wants the docs there; then set it to `true`. The old `public/api-docs` folder is deleted by the deploy; if the server copies files instead of syncing, delete `public/api-docs` by hand. Mobile builds that still show "Sign up" will get a not-found error on that screen until the sign-up screens are removed after the `phase1-moez` merge.
- P1-18 needs the API deploy and `php artisan migrate --force` (adds `work_orders.execute` and `work_orders.act_on_behalf` and grants them, plus `work_orders.assign` for supervisor and site manager), then `php artisan permission:cache-reset`. The web assign button still checks `corrective_requests.assign`; the seeded roles that have it also get `work_orders.assign`, but a customised role with only the old permission will see the button and get 403 until Track B switches the check.
- P1-19 needs only the API deploy. No migration. Until the Track B forms ship, a client request sent with no department is refused with "department is required".

### Checks

- P1-04, signed-out tester on the V2 development API. After deploying, check that `GET https://<dev-api-host>/api/v1/test-notification-mail` and `GET https://<dev-api-host>/api/v1/test-reverb` both return HTTP 404.
- P1-05, signed-out tester on mobile. Start signup with a test account, choose a development site and submit. Expect the approval screen to open after choosing a site, with no role selection step.
- P1-05, active super admin on web. Open notifications after the mobile signup and expect a pending-registration notice. In Users, open the test account and confirm it is inactive with the Client User role. Activate it, then sign in on mobile and expect the client home screen. A site member with `users.activate` should also receive the notice. A user without that permission and an approver assigned only to another site should receive none.
- P1-06, development operator at the console and new super admin on web. If the development deployment runs in a non-production Laravel environment, create a throwaway super admin with an unused test email using the command above. Expect one temporary password. Repeat the command with the same email and expect no password output. Sign in to the web app with the temporary password and open **Settings → General → Change Password**. Enter the temporary password and set a new one. Sign out and verify that a fresh sign-in accepts the new password and rejects the temporary one. The automated MySQL tests exercise the production guards using a disposable test database.
- P1-07, signed-out tester on mobile and super admin on web. Select a test site during signup, then deactivate it in the web dashboard before submitting. Expect HTTP 422 on the signup site. Select an active site and confirm signup reaches the approval screen.
- P1-07, super admin on web. With test records, check that user writes reject an inactive department and the site manager field rejects a manager who is enrolled only in another company. Confirm that an active department and an active site manager enrolled in the site's company save successfully.
- P1-07, supervisor on web. Create or edit a maintenance corrective with an operational asset at its site and assign an active technician in the same department and site. If the asset or technician becomes unavailable after selection, expect a validation error when saving. For bulk PPM assignment, expect a technician's eligible orders to succeed and orders at other sites to appear in the failed results.
- P1-08, super admin and company admin on web. Create a test company with no sites, then create an active admin for it. Sign in as that admin and check Assets, PPM Plans and Open PPMs. Expect empty lists and zero PPM plan totals while another test company has records. As super admin, create the first site for the new company and add a PPM plan there. Refresh as the company admin and confirm the new site appears in Sites and the PPM list and totals include its plan. The other test company's plans stay outside those results. Create a second site for the first company and confirm the admin can see both sites.
- P1-09, super admin on web. Edit a test technician and assign an active department. Reopen Users and confirm the changes persisted.
- P1-09, company admin on web with a temporary `users.edit` grant in development. Using the signed-in web session, send `PUT /api/v1/users/<id>` to change a local technician’s first name. Expect success. Repeat for a different company’s technician, then try changing the local technician’s email and setting your own role to `super_admin`. Expect HTTP 403 and unchanged records for all three attempts. Remove the temporary grant.
- P1-09, supervisor on web. Send `POST /api/v1/users/<own-id>/assign-departments` with an active department in `department_ids`. Expect HTTP 403 and unchanged department memberships.

- P1-10, company admins on web. Sign in separately under two test companies. Open the incidents, checklists, maintenance tasks, permit tasks and asset media each account is allowed to manage. Confirm lists and downloads contain records from the signed-in account’s sites. Confirm each account can open and save a record at its own site. With a super admin, confirm the site-less checklist and its tasks still open.
- P1-10, web user with import access. Upload a valid spreadsheet for an authorized development site and confirm it enters the import queue. For a task spreadsheet containing rows for permits at two test companies, expect tasks only for the signed-in user’s site and a row validation error for each unavailable permit. A user with company-list access should see only their visible companies in the company export.
- P1-10, client user on mobile. Create a corrective request using a building and floor at your current site, and report an incident. Confirm the saved request has the selected location and the incident shows the signed-in user as the reporter.
- P1-11, client user on mobile. Open the new corrective request form. Choose a building at the current site and confirm its floors load and can be selected. On web, sign in as a technician and confirm the corrective filters still show buildings, floors and units for the assigned site.
- P1-11, supervisor on web. In PPM Checklists, open a checklist, create a plan using a checklist and import maintenance tasks using an existing task group. Expect the checklist, plan and import to succeed. A row naming a new group reports a row error until a super admin creates that group. A technician can open the checklist, and the maintenance-task import control is hidden for that role.
- P1-11, super admin on web. In Settings, create and edit a test asset category (Asset Categories tab) and a checklist task group (Checklist Task Groups tab). In Sites, add a test building, floor, unit and SLA. Expect changes to persist on reload. A site manager should still see the categories in the mobile asset list filter.
- P1-12, super admin on web. Enable 2FA for a development company with a test supervisor and restore the original setting after testing. On web and mobile, sign in as that supervisor. Expect an emailed code and the verification screen. Enter an incorrect code and confirm the app stays on the verification screen. Enter the correct code and confirm the dashboard and assigned-site data load. Sign out and confirm the next sign-in requires a new verification.
- P1-12, supervisor on web or mobile. Request a new code after one minute and verify with the new email. In a separate sign-in, enter five incorrect codes and confirm the sixth submission is throttled. Go back to sign-in and confirm the verification screen is cleared. A technician and a client user at the same site should still sign in directly.
- P1-13, any signed-in user on web. Attach a `.php` file, and a PHP file renamed `.jpg`, to an asset or work order. Expect a file-type error and no stored file. Attach a JPG, a PNG and a PDF and confirm each opens and its link ends in a random name with the right extension. On mobile, attach a camera photo (HEIC on iPhone) to a work order and an incident and confirm it shows. Open an older record with photos and confirm its existing images still load.
- P1-13 private files, user who can view a test incident on web. Attach a photo to the incident and open it. Copy the image link and expect it to open in a private browser window. Change one character of the `signature` in that link and expect 403. Wait 30 minutes, reload the copied link and expect 403. Reload the incident page and expect the photo to show again. After `media:move-to-private`, open an older asset, incident and work order with photos and confirm the photos still show on web and mobile.
- P1-14, any user on two devices (web and mobile). Sign in on both. On web, open **Settings → General → Change Password** and change it. Expect the web to stay signed in. On mobile, expect the next request to be refused and the app to sign out. Sign in on mobile with the new password.
- P1-14, super admin on web and a test technician on mobile. Sign the technician in on mobile, then set the technician to Suspended in Users. On mobile, expect the next request to be refused and the app to sign out, and a new sign-in to be refused. Set them back to Active and sign in again. Repeat with Inactive.
- P1-14, test user on web. Use the forgot-password flow to reset the password while the same user is signed in on mobile. Expect the mobile session to end.
- P1-14, any user on mobile. Open the security screen and expect only sessions that still work. Wait more than 7 days after signing in (or set `SANCTUM_DEFAULT_EXPIRATION=5` on the development server for a quick check) and expect the next request to be refused and the app to sign out.
- P1-14, any user on web and on mobile. Sign in with **Remember me** ticked and expect it to still work after the 7-day length (quick check: `SANCTUM_DEFAULT_EXPIRATION=5`, `SANCTUM_EXPIRATION=15`; it works after 6 minutes and ends after 15). Also try it with a user whose company needs the email code. Then change the password on another device or suspend the user and expect this sign-in to end too.
- P1-14, any user on web. In the browser console of the development build, `window.__TANSTACK_QUERY_CLIENT__` is set. On the deployed production build it's `undefined`.
- P1-14, any user on mobile (Android). Update from the previous build without signing out and expect to stay signed in. In Android settings, check that the app has no backup data.
- P1-17, company admin of a company that requires the email code. Clear their current site (or use an admin with no site picked) and sign in on web. Expect the email code step.
- P1-17, any test account on web. Enter a wrong password 5 times. Expect the 6th try to say too many attempts and to wait. After 15 minutes, sign in normally. Ask for a password reset email 4 times in a row and expect the 4th to be refused.
- P1-17, super admin on web. Open the company settings and save. Expect name and contact changes to save. As a company admin: editing the company is refused, limits included (the admin role has no right to it; confirmed by Arafa on 27 Dec 2026).
- P1-17, any user on web. Put `=1+1` as the name of a test asset or site, export the list to Excel, open it and expect the cell to show `=1+1` as text, not `2`.
- P1-17, super admin on web. Activate a pending test user. Open the email: it has no password, only a sign-in button and a "Set a new password" link. The link works once and for 3 days. The user can still sign in with the password they chose when they registered.
- P1-17, any user on web. Open the app normally and expect it to work (no CORS errors in the browser console) and live updates to arrive. From another site's origin (for example a local HTML page calling the API), expect the browser to block the call. Mobile keeps working because it sends no origin.
- P1-17, any user on web. Open a long list with `per_page=1000` in the request and expect at most 100 rows a page.
- P1-17 follow-up, no sign-in. Open `/api-docs/` and `/api-docs/openapi.json` on the dev server and expect not found. Call `GET /api/v1/auth/sites` and `POST /api/v1/auth/register` and expect not found. A super admin can still create users and activate existing pending users.
- P1-18, technician on mobile. Start, put on hold and complete a corrective assigned to you, and tick the tasks of a PPM assigned to you. Expect all to work. While it is on hold there is no Resume or Complete for you: a supervisor resumes it (CC-24).
- P1-18, technician on mobile. Try to start or tick tasks on a work order assigned to another technician, or not assigned at all. Expect 403 (not allowed).
- P1-18, supervisor on web. Start, hold or tick tasks on a technician's work order. Expect it to work with no reason asked, and the history to show "By <supervisor> on behalf of <technician>".
- P1-18, client user. Close a request you reported (if the role has close) and expect it to work; try someone else's request and expect 403.
- P1-19, client user. Call `GET /api/v1/departments/options` (or open the request form once Track B ships) and expect the active departments. Submit a request with a department and expect it saved with that department; submit one with no department and expect "department is required".
- P1-17, mobile signup. The site picker lists sites without a manager's name.

### P1-11 app flows

| API | Screen or flow | Roles from the production matrix |
|---|---|---|
| Buildings, floors and units | Web corrective filters and create/edit location pickers. Mobile client request building and floor pickers. | Corrective readers include all roles, including technicians and clients. |
| Building, floor and unit management and imports | Web Sites hierarchy and onboarding. Zones have no direct app caller. | Super admins configure sites. Supervisors and company admins have site-list access for site reads. |
| Site SLAs | Web Site Overview and SLA tab. No mobile caller. | Super admins configure SLAs. Site-list or company-list users can read SLAs within their assigned sites. |
| Asset categories | Web asset filters, registration/edit, serial reservations, checklist asset selectors, permit forms and Settings catalogue. Mobile manager asset filters. | All staff have asset-list access. Super admins manage the global catalogue. |
| Asset media | Asset registration and editing send media with the main asset request. No direct web or mobile caller uses the standalone media routes. | Staff have asset read access. Site managers and supervisors have asset editing access, and super admins can manage all assets. |
| Checklists and maintenance tasks | Web PPM list, details, plan selector, checklist editing and imports. Onboarding also imports checklists. Mobile technician work orders include tasks through the work-order API. | All staff have PPM read access. Supervisors and super admins manage PPM templates. |
| Checklist task groups | Web checklist detail, editing and plan creation use the list for group labels. Settings manages the global catalogue. | PPM readers can load group options. Super admins manage the global catalogue. |
| Department assignment and companies export | Web user management and Companies export. | User editing is a super admin function in the matrix. Company-list access already covers technicians and super admins. |

## Stage 2

### Deploy notes

- P1-21 (backend half) needs only the API deploy. No migration. Make sure the scheduler runs: the new `device-tokens:prune` runs daily at 02:15. On its first run it also removes old soft-deleted device-token rows.
- P1-23 (backend half) has one migration: `2026_12_15_110000_add_notes_to_assets_table` adds a nullable `notes` column to `assets`. Run `php artisan migrate`.
- P1-25 needs only the API deploy. No migration. Restart the queue workers (Horizon) so the notification listeners pick up the after-commit setting.

### Checks

- P1-21, technician on mobile. Sign in on a phone, sign out, then have a supervisor assign that technician a work order: the phone gets no push. Sign in again and the push arrives.
- P1-21, two users on one phone. Sign in as technician A, sign out, sign in as technician B on the same phone. Assign work to A: the phone gets no push. Assign work to B: it does.
- P1-21, admin. Suspend a signed-in technician, then reactivate them and assign them work before they sign in again: their phone gets no push.
- P1-21, server. Run `php artisan device-tokens:prune`: it prints how many tokens it removed and finishes without errors.
- P1-23, admin on the web. Edit an incident and an asset that have photos, add one photo and save: each old photo shows once and the new one is added. Remove a photo and save: only that photo goes (needs the Track B form change).
- P1-23, admin. Type notes on an asset, save, open it again: the notes are there.
- P1-23, supervisor with two sites. Create an asset and pick the site that isn't your current one: it's created there.
- P1-23, technician on mobile. Add notes to a PPM task on the web, then tick the task on mobile: the notes stay.
- P1-23, any user. Try a 7-character new password: refused with a message on web and mobile; an 8-character one works.
- P1-25, technician on mobile. Put a work order on hold, wait a few minutes, tap Hold again: the SLA time shown doesn't jump. A supervisor resumes it twice: the order stays In progress and the frozen time counts once.
- P1-25, admin on the web. Try to close a request that isn't in Pending review (for example with an old open tab): refused with a message, the status doesn't change. A closed request can't be started or assigned again.
- P1-25, admin. Create an asset with a photo: the asset, its photo and its QR code all show; download the QR code.
- P1-25, admin. Create a user with sites and departments: the user shows with all of them. Assign a technician a work order: the push and the in-app notification arrive.

## Stage 3

### Deploy notes

- P1-28 has two migrations: `2026_12_15_140000_free_unique_keys_on_delete` (unique email, employee ID and serial number only among records that aren't deleted; new unique indexes on site codes and asset category codes, renaming any repeats already stored with a `-{id}` suffix) and `2026_12_15_140100_snapshot_work_order_tasks` (copies each work order task's name, description, required flag, order and group onto the order). Before migrating, check for repeated codes with `SELECT site_code, COUNT(*) FROM sites GROUP BY site_code HAVING COUNT(*) > 1;` and the same on `asset_categories.code`, so you know which ones get renamed.
- P1-27 has two migrations: `2026_12_15_130000_add_site_archive_columns` (archive fields on sites, plans and work orders) and `2026_12_15_130100_restrict_history_foreign_keys` (ten foreign keys from cascade to restrict). Run `php artisan migrate`.
- P1-26 has three migrations: `2026_12_15_120000_create_number_sequences_table` (number counters), `2026_12_15_120100_add_is_system_to_users_table` and `2026_12_15_120200_add_created_by_and_updated_by_to_ppm_plans_table`. Run `php artisan migrate`, then restart the queue workers (Horizon). The counters start from the highest number already in use the first time each one is needed, so no backfill is run. The System account (`system@cafm.invalid`, inactive, no role) is made the first time the PPM generator creates an order.

### Checks

- P1-28, admin on the web. Delete a user, then create a new user with the same email and employee ID: it works. Try a third user with that email: refused. Do the same with an asset's serial number.
- P1-28, admin. Open a finished PPM work order, then rename one of its checklist tasks and delete another (or its task group): the work order still shows the old names, groups and required marks.
- P1-28, admin. Create a monthly PPM plan starting on the 31st: next due goes to the last day of shorter months and back to the 31st after them (for example 31 Jan, 28 Feb, 31 Mar).
- P1-28, admin. Edit a PPM plan and remove all its checklists and assets: after saving, the plan has none.
- P1-28, server. On a copy of the database, `php artisan migrate:rollback --step=2` then `php artisan migrate`: both work.
- P1-27, super admin on the web. Delete a site that has an active PPM plan and an open work order: the site is gone from every list (also for its company admin), the plan shows Paused, the order's SLA stops counting. A user whose current site it was signs in on another of their sites; a user with only that site can't sign in.
- P1-27, super admin. Restore it from the archive: the site, its users and its plan are back, a plan you paused by hand before stays paused, and the order's SLA targets moved later by the time it was archived.
- P1-27, super admin. Archive it again and delete it from the archive: its assets, buildings and plans are gone, its old work orders still open with their history.
- P1-27, admin. Try to delete a company that still has a live site: refused with a message. Archive its sites first: the delete works.
- P1-27, server. Set a site to Inactive and run `php artisan ppm:generate-work-orders` with a plan due there: no order is made. Set it to Under maintenance: the order is made.
- P1-26, server. Run `php artisan ppm:generate-work-orders` for a plan that is due: the orders are created with new numbers that carry on from the last one, each shows "System" as creator and has a status-history line and an "order created" log line; the plan's next due date moves on.
- P1-26, server. Run the generator a second time for the same cycle (set next due back by hand): no second order is made, the log says it was skipped as already there, and next due moves on.
- P1-26, admin on the web. Open Users: the System account isn't listed and isn't counted. Try to sign in as `system@cafm.invalid` or ask for its password reset: treated like an unknown email.
- P1-26, admin on the web. Create a PPM plan, then have another user edit it: the plan's API response shows the creator and the last editor. Plans made before this deploy show both empty. (Showing them on the plan page is a Track B item.)
- P1-26, admin. Create a few corrective requests, incidents and assets one after another: every number is new and none repeats.

## Stage 4

### Deploy notes

- P1-32 has one migration, and it **changes existing data: back up the database first.** Let the queue empty before deploying (the old per-order "work order created" listener is removed), then restart it (`php artisan horizon:terminate` or `php artisan queue:restart`). `2026_12_17_120000_add_department_to_ppm_plans` gives every PPM plan with a site its company's Maintenance department and copies the plan's department onto its open PPM work orders. Then run `php artisan ppm:departments`: every line should be 0 except "plans with no site", which need a site first. `php artisan ppm:departments --fix` fills anything still missing.
- P1-31 has two migrations, and the second **changes existing data: back up the database first.** `2026_12_17_110000_add_department_categories_and_sites` adds the new columns and tables; `2026_12_17_110100_move_service_types_to_departments` moves service types, categories, site offerings and SLAs to departments. Run it after P1-30's migrations. Then run `php artisan work-orders:department-mismatches` and send the CSV it writes (under `storage/app/reports/`) to the owner. Cleaning is the company's House Keeping department and Landscape its Agriculture department (owner, 20 Dec): they get the codes HK and AGR, and no Cleaning or Landscape department is created next to them.
- P1-30 has two migrations, and the second **changes existing data: back up the database first.** `2026_12_17_100000_grant_company_admin_department_permissions` gives company admins department view, add, edit and delete. `2026_12_17_100100_add_company_to_departments` gives every department a company: each company gets its own copy of every live department (a deleted one only where it's still used), and work orders and staff move to their own company's copy. It runs after P1-29's backfill in the same `php artisan migrate`. Running it again does nothing.
- P1-29 has two migrations: `2026_12_15_150000_backfill_missing_departments` (corrective requests with no department, and admins, supervisors and technicians with no department, get Maintenance; Maintenance is created only if needed) and `2026_12_15_150100_create_company_default_slas_table` (empty).

### Checks

- P1-29, server. Before deploying, count corrective requests with no department and staff with no department; after `php artisan migrate`, both counts are 0 and they show Maintenance.
- P1-29, admin. Create a corrective request without picking a department (web, as admin): it lands in Maintenance. Edit it and try to clear the department: refused.
- P1-29, supervisor. Try to move a request into a department you're not in: refused. Change its priority as a technician: refused.
- P1-29, admin. On a site with an SLA, raise a Medium request, then change it to High: the deadlines change to High's, counted from when it was raised.
- P1-29, admin. On a site with no SLA: the request has no deadline and the reports show it as No SLA, not on time. Set the company default SLA (screen from Track B, or `PUT /companies/{id}/default-slas`): a new request there gets the default's deadlines; a site SLA still wins.
- P1-29, admin. Try to create a technician with no department, or clear a supervisor's departments: refused.
- P1-29, super admin. Delete a site SLA and add the same one again: it saves (it used to fail).
- P1-30, server. Before deploying, note the number of departments and companies. After `php artisan migrate`: no live or used department is left without a company (a deleted department nothing uses keeps none); each company has its own copy of every department; this query returns 0: `SELECT COUNT(*) FROM work_orders w JOIN sites s ON s.id = w.site_id JOIN departments d ON d.id = w.department_id WHERE d.company_id <> s.company_id`.
- P1-30, company A admin. The departments page shows only company A's departments. Add one, rename it and delete it. Opening company B's department by its id gives "not found".
- P1-30, client user. The request form lists only your company's active departments; a request you raise keeps the department you picked.
- P1-30, admin. Try to give a technician, or a request, a department of another company: refused. Move a request to a site of another company without picking a new department: refused.
- P1-30, super admin. Add a department without choosing a company: refused; with a company: it shows only for that company. Create a new company: it already has a Maintenance department.
- P1-31, server. Before deploying, count site SLAs. After `php artisan migrate`: this returns 0: `SELECT COUNT(*) FROM site_service_slas WHERE deleted_at IS NULL AND department_id IS NULL`; every Maintenance department has 7 categories; every site has rows in `department_site`. `php artisan work-orders:department-mismatches` prints a count and writes the CSV.
- P1-31, client user (old app or old web build). Raise a request picking a service type and Maintenance category: it saves in the department and category of the same name.
- P1-31, admin. On a site's departments, untick Cleaning: the request form for that site no longer offers Cleaning and a request in Cleaning there is refused. Tick it again.
- P1-31, admin. Add a category to a department, switch it off: it no longer shows on the request form. Give a department a code another department already has: refused.
- P1-31, admin. Set a site SLA for Cleaning: a new Cleaning request there gets those deadlines; a Maintenance request with no Maintenance SLA gets the company default, or No SLA.
- P1-31, admin. Reports show the department table; the full site export shows the Category column and the SLA department.
- P1-32, server. Before deploying, count PPM plans and open PPM work orders. After `php artisan migrate`, `php artisan ppm:departments` shows 0 plans with a site and no department, and 0 open PPM work orders outside their plan's department.
- P1-32, supervisor. Create a PPM plan without a department: refused. Pick a department you're not in: refused. Pick your department and a category: it saves and shows them.
- P1-32, supervisor. Import the PPM template with column K empty on one row and "Maintenance" or "MNT" on another: the empty row is refused, the other saves in Maintenance.
- P1-32, admin and supervisor in Cleaning only. The PPM plans list, open PPMs, dashboard cards, analytics and the user page counts show only Cleaning's work. Opening a Maintenance plan or open PPM by its id: refused. As site manager and super admin: everything shows.
- P1-32, supervisor. Assign a Cleaning open PPM to a Maintenance technician (single and bulk): refused; a Cleaning technician: works. The technician list for a plan shows only its department.
- P1-32, supervisor in both departments. Move a Maintenance plan with an assigned open PPM to Cleaning: the open PPM moves to Cleaning, goes back to Submitted with no technician, and the technician gets "Work order unassigned"; closed PPMs keep Maintenance.
- P1-32, server. Run `php artisan ppm:generate-work-orders` with a due plan: each new order has the plan's department and category, and each supervisor of that department at the site gets one "New PPM work orders" notice (not one per order). Supervisors of other departments get nothing.
- P1-32, client user. Raise a Cleaning request: Cleaning's supervisors and admins and the site managers are notified, Maintenance's are not.

## Stage 5

### Deploy notes

- P1-33 has one migration, `2026_12_17_130000_create_checklist_site_table`: it adds `checklist_site` and gives every checklist that has a site that same site (no other data changes). Checklists with no site get none and show to the super admin only until one is chosen.
- P1-34 has one migration, `2026_12_17_140000_sync_spare_part_assets_with_work_orders`: it sets each spare part's asset to its work order's asset. After `php artisan migrate`, run `php artisan health:lifecycle`, then `php artisan health:lifecycle --fix`. Users who are suspended, inactive or technicians with two sites today keep their open orders until someone edits them; the health check does not touch them.
- P1-35 has two migrations: `2026_12_17_150000_add_sla_breach_notified_to_work_orders` (two empty columns on `work_orders`) and `2026_12_17_150100_mark_incident_notifications_kind` (old incident notifications get the kind `incident`). The scheduler now runs `sla:alert-breaches` every 5 minutes, so the server's `schedule:run` cron and the queue workers must be running. Open orders that are already past their deadline alert once on the first run. For the spare-parts email, set the company's procurement email in its settings.

### Checks

- P1-33, server. Before deploying, count checklists with a site. After `php artisan migrate`, `SELECT COUNT(*) FROM checklist_site` is the same number.
- P1-33, supervisor at two sites. Create a category checklist for both sites: it shows at each site. Try to add a site of another company: refused. Create an asset checklist and pick another site: refused.
- P1-33, super admin. Give a checklist sites of two companies. A supervisor at one of them sees it and can use it in a plan, but can't change it, delete it or change its tasks. Open an old checklist with no site: only the super admin sees it; give it a site.
- P1-33, supervisor. Take a site off a checklist that a PPM plan there uses: refused. Create a PPM plan with an asset or checklist of another site: refused.
- P1-33, admin. Make an asset category its own parent, or put a type straight under a category: refused. Delete a category that has assets: refused, with the counts.
- P1-33, admin. Create a zone or unit picking another site than the building's: it saves with the building's site. Move a building to another site: its zones and units move with it.
- P1-33, technician. Tick a PPM task, then send the order for review: ticking or unticking is refused. Try to tick a task that isn't on the order (by id): refused.
- P1-33, admin. Edit a work permit and save without changing its number: it saves.
- P1-33, admin. Pick a deleted asset or an archived site in any form (by id): refused.
- P1-34, server. Before `--fix`, run `php artisan health:lifecycle` and note the counts. Run `php artisan health:lifecycle --fix`, then run it again: incidents with one possible site and active plans with a start date are fixed; anything left is listed for a person to fix.
- P1-34, admin. Set a site to Inactive: its open orders can still be worked and closed, but a new request, asset, incident, PPM plan or permit there is refused, and so is moving one into it.
- P1-34, admin. Change an asset's site, or a site's company: refused. Edit and save an asset without changing its site: it saves.
- P1-34, supervisor. Suspend a technician with an open order: the order goes back to Submitted with no technician and a history line. Do the same with a role change, a delete and taking a site off the technician. Give a technician two sites: accepted (allowed since the decision of 17 Dec 2026).
- P1-34, supervisor. Change a PPM plan's frequency: the next due date moves to the new schedule from the start date. Create an active plan with no start date: refused. Add an asset that no checklist on the plan covers: refused.
- P1-34, supervisor. Delete a plan whose orders are all Submitted or Assigned: the plan and those orders go, closed ones stay. Start one order of another plan, then delete that plan: refused.
- P1-34, server. Run `php artisan ppm:generate-work-orders` with a due plan: new orders have the site and no building or floor; an asset no checklist covers is skipped and logged.
- P1-34, admin. Change a work order's asset when it has spare parts: the parts show the new asset.
- P1-35, admin. Pick a technician, or a site manager of another company, as a site's manager: refused. Pick a site manager of this company: they can open the site and get its notifications. Do the same through the site import.
- P1-35, admin of company A with no tie to site X of company A: gets no notification or summary for site X.
- P1-35, supervisor of Maintenance only. Turn on the daily summary for a site with Maintenance and Cleaning requests: the next morning's summary counts only Maintenance; the site manager's counts both. The sender shows as System.
- P1-35, technician and supervisor. Finish a request: the department's supervisors get "waiting for review". Send it back: the technician gets the remarks. Move it to another technician: the old one is told. Put it on hold and close it: the client who asked is told each time, and nobody is told about their own action.
- P1-35, technician. Ask for spare parts: the department's supervisors are told, and the company's procurement email gets the request.
- P1-35, server. Let a request pass its response time with no response: within 5 minutes the technician and supervisors get "Response time missed", once. Turn the site's SLA breach alerts off: no alert.
- P1-35, admin. Import 3 incidents for one site: one "Incidents imported" notification per person, not 3. Report one incident: company admins with the site are told too, and tapping it in an updated app opens the incident.

## Stage 6

### Deploy notes

- P1-36 needs no migration and no setting. Creates now answer 201 instead of 200; after the phase1-moez merge, check that the web and mobile apps still show a create as saved.
- P1-37 has one migration, `2026_12_17_160000_create_scheduled_summary_sends_table` (a new, empty table). Set `QUEUE_CONNECTION=redis` and `CACHE_DRIVER=redis` (the scheduler's one-server locks need a shared cache). Optional: `API_RATE_LIMIT_PER_MINUTE` (default 1000), `API_RATE_LIMIT_GUEST_PER_MINUTE` (default 60), `LOAD_TEST_IPS` (empty), `SESSION_SECURE_COOKIE` (on by default in production). After `config:cache`, run `php artisan horizon:terminate` so Supervisor starts Horizon with the new `default` and `exports` supervisors. Horizon is the only queue consumer: stop any separate `queue:work` program. Jobs already waiting on the old queue keep running.
- P1-37 and P1-38, Track B parts (deploy workflow, release and rollback scripts, backups, log rotation, Sentry, and the nginx, firewall and MySQL files under `deploy/`) arrive with the phase1-moez merge. Install them by `deploy/README.md` then, and add `https://<dev-api-host>/health` to `HEALTH_URLS`.

### Checks

- P1-36, server. Run the backend tests on MySQL 8 (`php vendor/bin/phpunit`): only the row in `test-baseline.md` fails, and it passes after the phase1-moez merge.
- P1-37, server. `curl -i https://<dev-api-host>/health`: 200, `"status":"ok"`, `checks.horizon` is `running`, and `Cache-Control: no-store`. Stop Horizon: still 200 with `"status":"degraded"`. Stop Redis: 503 with `"status":"fail"`. Start both again.
- P1-37, server. `sudo supervisorctl status` shows Horizon running and no `queue:work` program. `php artisan horizon:supervisors` lists `supervisor-default` and `supervisor-exports`.
- P1-37, admin. Start a site full export of the biggest site, and an import of a large file: both run on the `exports` queue in Horizon and finish without failing, even past 5 minutes.
- P1-37, server. `php artisan schedule:list` lists `horizon:snapshot`, `queue:alert-failed-jobs`, `queue:prune-failed` and `queue:prune-batches` are listed.
- P1-37, server. Run the daily summary job twice for the same day (`php artisan schedule:test`, pick it twice): each person gets the summary once.
- P1-37, server. With 20 failed jobs in the last hour (`php artisan tinker`, insert test rows into `failed_jobs`), run `php artisan queue:alert-failed-jobs`: the error shows in the log (and in Sentry once it is installed) with the count by job. Delete the test rows.
- P1-37, browser. From the web app's origin, a request to the API carries one `Access-Control-Allow-Origin`, and a preflight has `Access-Control-Max-Age: 86400`. From another origin: no CORS header.
- P1-37, server. Scan an asset QR away from the asset: the log line shows `has_location`, not the coordinates.
- P1-38, after the phase1-moez merge: the 16 checks in `deploy/README.md` on the development server (PHP runs only through `index.php`, no phpMyAdmin, unknown hosts and the bare IP refused, real client IPs in the logs, firewall and MySQL bound to 127.0.0.1).
- Stage focus: re-run `docs/review/14-production-checks.md` A1, B1 to B4 and C2 on the development server.

## Stage 7

### Deploy notes
- P1-39: one migration adds seven indexes (`2026_12_17_170000_add_hot_filter_indexes`). On a large `work_orders` or `notifications` table it can take a minute; run it outside working hours.
- P1-39: lazy loading now writes a `lazy_loading` warning to the Laravel log on the development server (it never stops a request). Look through the log after the smoke test and send any warnings back as fixes.
- After Phase 1 (Default SLA card): one migration gives the new `default_sla.view` and `default_sla.edit` permissions (`2026_12_17_180000_grant_default_sla_permissions`): super admin and company admin get both, site managers get view. Check: a company admin can edit the Default SLA card in General Settings, a site manager sees it read-only, and a supervisor doesn't see it.

- Web fixes of 23 Dec: one migration gives site managers and clients `sites.view_list` (`2026_12_23_100000_grant_site_list_to_site_managers_and_clients`). No other data changes.
- PPM due days of 24 Dec: two migrations. `2026_12_24_100000_add_lock_late_ppm_assignment_to_companies` adds one setting, off for every company. `2026_12_24_100100_give_open_ppms_their_whole_due_day` changes data: open PPMs whose plan has no number of days get until the end of their due day instead of 12:01 AM. Finished work orders are not changed. After the deploy fewer PPMs count as overdue: that is the change, not a fault.

### Checks
- Web fixes of 23 Dec, a client and a site manager on web: Sites lists their own sites only, a site in it can't be opened, and New request lets them pick the site and send it. Every menu entry opens, for them and for a supervisor.
- Web fixes of 23 Dec, admin on web: open a PPM whose plan has no Service. It counts on its department's card (Hard or Soft) and on the Open PPMs total.
- PPM due days, admin on web, new PPM plan: choosing a frequency fills "Due within (days)" (Daily 1, Weekly 1, Monthly 3, Quarterly 9, Yearly 36). Type another number, change the frequency: your number stays. A number above the plan's cycle (for example 31 on a monthly plan) is refused with a clear message, also in the Excel import.
- PPM due days, admin on web, Open PPMs: a PPM due today is not overdue. One past its last day shows a red Overdue badge, counts on the Overdue card, and a technician can still be assigned to it.
- PPM due days, super admin on web: Settings > General > PPM Settings, turn on "Stop assigning late PPMs". A late PPM whose plan has a number of days now shows "Overdue, locked" and can't be assigned, one by one or in bulk. Turn it off again: it can.
- Open a list that has more than 100 rows without paging (for example assets): it shows the first 100, and paging still works.
- Export assets with `?async=1`: the answer is 202, the status turns `completed`, and the file downloads. Export a large list without `?async=1`: it finishes without running out of memory.
- Open Reports > Analytics twice with the same filters: the second load is fast. A custom range longer than 24 months shows an error.
- Send a push notification to a phone: it arrives, and the log shows no repeated token requests.
- Run `php artisan ppm:generate-work-orders` (or wait for the schedule): orders are made once per asset and cycle, as before.
- P1-41: the development server runs PHP 8.3 (`php -v`). After the phase1-moez merge, on the web: press Tab through the assets list, a building's floors and the notification bell; each one gets a visible focus ring and opens with Enter. A screen reader names the icon buttons (view, edit, delete).
- P1-40, after the phase1-moez merge: open a site's buildings and floors on the web: each floor shows its unit count, and the browser's network tab shows no units request per floor. On the phone, scroll the task list and the notifications to the end: the next page loads.
- P1-42: as a supervisor, open a task's assign screen, the team list and the analytics page: a technician in two departments shows both. A technician with one department shows just that one.
- Stage focus (performance), admin on the web, at the test site with the most records. Open Assets, Corrective requests, Open PPMs, Users and the notification list. Each opens in about 2 seconds or less, and the browser's network tab shows every list request asking for 100 rows or fewer. Write down any page that takes longer.
- Stage focus (performance), the same site. Open the home dashboard, the supervisor dashboard (as a supervisor) and Reports > Analytics for the current month. Each loads in about 3 seconds or less. Write down the times; repeat Analytics with the same filters and expect it faster.
- Stage focus, server. After the checks, run `grep -h lazy_loading storage/logs/laravel*.log | sort | uniq -c` from the backend folder and send any lines back as fixes (P1-39).

## Full upgrade rehearsal

Run this once, before the Full Phase 1 regression, to prove that the real database upgrades cleanly in one go (review addendum section 7.4). It runs against a copy, never against the development server's own database.

1. **Backup.** Use the backup taken before Stage 0 (`database.sql` and `uploads.tar.gz`, see Stage 0). Keep it; nothing below changes it.
2. **A separate database.** On the development database server, create `<rehearsal-db-name>` and restore the backup into it:

   ```sh
   mysql -h '<dev-db-host>' -u '<dev-db-user>' -p -e "CREATE DATABASE \`<rehearsal-db-name>\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -h '<dev-db-host>' -u '<dev-db-user>' -p '<rehearsal-db-name>' < database.sql
   ```

3. **Count rows before.** Save the count of every table:

   ```sh
   mysql -h '<dev-db-host>' -u '<dev-db-user>' -p -N -B -e "SET SESSION group_concat_max_len = 1000000; SELECT GROUP_CONCAT(CONCAT('SELECT ''', table_name, ''' AS table_name, COUNT(*) AS row_count FROM \`', table_name, '\`') ORDER BY table_name SEPARATOR ' UNION ALL ') FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE';" '<rehearsal-db-name>' > counts.sql
   mysql -h '<dev-db-host>' -u '<dev-db-user>' -p -N -B '<rehearsal-db-name>' < counts.sql > before.tsv
   ```

   Also note, from the Stage 3 and Stage 4 deploy notes: duplicate site and category codes, departments per company, corrective requests and staff with no department, site SLAs, PPM plans and open PPMs, and checklists tied to a site.
4. **A separate release copy.** Copy the final `v2` release to `<rehearsal-release-dir>` with its own `.env`: the same settings as the development server, but `DB_DATABASE=<rehearsal-db-name>` and `MAIL_MAILER=log`. Run no queue worker, Horizon or scheduler from this copy, so no email or push leaves it. Then run `php artisan config:clear` in it.
5. **All migrations in one go.** In the copy, run `time php artisan migrate --force` and write down how long it took. It must finish with no error. Then `php artisan migrate:status` shows every migration as Ran.
6. **The data steps, in order.** In the copy:
   - `php artisan media:move-to-private --dry-run`, then `php artisan media:move-to-private` (only if `uploads.tar.gz` was restored into the copy's storage).
   - `php artisan ppm:departments`, then `php artisan ppm:departments --fix` if it lists plans to fix.
   - `php artisan work-orders:department-mismatches` and keep its report.
   - `php artisan health:lifecycle`, then `php artisan health:lifecycle --fix` if it lists rows to fix.
   - `php artisan permission:cache-reset`.
7. **Count rows after.** Run both lines of step 3 again, the second one into `after.tsv`. Run the first line too: the `counts.sql` it wrote before the upgrade lists only the old tables, so the new ones would not be counted. Then compare:

   ```sh
   LC_ALL=C join -a1 -a2 -e 0 -o 0,1.2,2.2 <(LC_ALL=C sort before.tsv) <(LC_ALL=C sort after.tsv) | awk '$2 != $3'
   ```

   - **Must not change:** `users`, `companies`, `sites`, `buildings`, `floors`, `units`, `assets`, `ppm_plans`, `ppm_checklists`, `work_orders`, `work_order_status_history`, `incidents`, `work_permits`, `notifications` and the media tables.
   - **May grow:** `departments` (a copy per company, Maintenance where missing), `department_user`, `department_categories`, `department_site`, `permissions`, `role_has_permissions`, `migrations`, and the new tables (`number_sequences`, `company_default_slas`, `checklist_site`, `asset_category_site`, `ppm_holds`, `work_order_department_mismatches`, `scheduled_summary_sends`). `asset_category_site` gets a row for each asset category a site already uses (CC-27).
   - **May shrink:** `site_service_slas`, only by rows that were already soft-deleted duplicates. Compare its live rows (`deleted_at IS NULL`): they must match.
   - Any other change goes under "Dev-server test results" as a problem.
8. **Checks after.** Run the server checks of P1-30, P1-31 and P1-33 (Stage 4 and Stage 5 checks) against `<rehearsal-db-name>`: the queries there that should return 0 return 0, and `checklist_site` holds as many rows as there were checklists with a site. `php artisan ppm:departments` shows nothing left to fix. `php artisan health:lifecycle` may still list incidents with no site: `--fix` gives an incident its reporter's site only when the reporter has exactly one site, so an incident a super admin reported stays without one. Write those incident ids in the record for the owner; they are not a failure of the upgrade.
9. **Record.** Write the migrate time, the data-step results and the table diff under "Dev-server test results" in `PHASE-1-LOG.md`, with the date.
10. **Clean up.** Drop `<rehearsal-db-name>` and delete `<rehearsal-release-dir>`. Keep the backup until the production upgrade is done.

## Full Phase 1 regression

Run this once, on the final `v2` after `phase1-moez` is merged into it (decision P7), with the development server set up as in "Every deploy". It repeats the checks of Stages 0 to 7 grouped by who does them, so each tester can work through one block. Each line is a short form: the full steps are in the stage and task named in brackets, and in the Track B checks at the end of this file. Record every failure under "Dev-server test results" in `PHASE-1-LOG.md` with the role, the app and the task number.

Test data: one company with two sites (A and B), a second company with one site (C), departments Maintenance and Cleaning at each company, and at site A a site manager, a supervisor in Maintenance only, a supervisor in both departments, two technicians (one in Maintenance, one in both departments), a client user, an active PPM plan with a checklist and an asset, and open corrective requests. Use test accounts only.

Start with the smoke test by role at the top of this file, then work through the blocks below.

### Signed out

- Web: `/horizon` gives 403 (P1-01); the two debug routes, `/api-docs/`, `GET /api/v1/auth/sites` and `POST /api/v1/auth/register` give 404 (P1-04, P1-17). Open `/api-docs/` on the **API** address: the web address answers any path with the web app itself (200), which is not the API reference.
- Web: 5 wrong passwords, then the 6th try says too many attempts; the 4th password reset email in a row is refused (P1-17). A browser in another language gets the sign-in page and messages in English (P1-24).
- Mobile: there is no sign-up screen (P1-17 follow-up, removed in the end merge).

### Super admin

Web:
- Roles: a grant added by hand survives the deploy and `seed:roles`; the work-order group lists "Execute own work orders" and "Act on behalf of the assignee" (P1-03, P1-18).
- Users: create a user with sites and departments; bulk activation keeps the password; activating a pending user sends an email with no password and a one-time "Set a new password" link (P1-09, P1-17, P1-25).
- Users: the System account is not listed and can't sign in or reset its password (P1-26). A deleted user's email and employee ID, and a deleted asset's serial, can be used again; a live duplicate is refused (P1-28).
- Companies: a new company already has a Maintenance department; deleting a company with a live site is refused (P1-27, P1-30).
- Departments: adding one needs a company; it shows only for that company; codes are unique; categories can be added and switched off (P1-30, P1-31).
- Sites: archive a site with an active plan and an open order (it leaves every list, the plan pauses, the SLA stops); restore it (users, plan and SLA times come back); archive and delete it for good (assets and plans go, old orders keep their history). The Archived sites page is the super admin's only (P1-27).
- Sites: picking a technician or another company's site manager as site manager is refused (P1-35). Changing a site's company is refused (P1-34). Delete a site SLA and add it again: it saves (P1-29).
- Checklists: a checklist with sites of two companies; an old checklist with no site shows only to the super admin until it gets one (P1-33).
- 2FA: turn on the email code for a test company and restore it after the supervisor block (P1-12).
- Every sidebar page opens, and a list export downloads and opens (P1-15, P1-22). `/sites/<id>/safety` and `/sites/<id>/incidents` open (P1-22).

### Company admin

Web:
- Sees only their own company's sites, assets, PPM plans, users and departments; an admin with no site sees empty lists, not another company's (P1-08, P1-10, P1-30).
- Editing a user of another company, changing an email or making yourself super admin is refused (P1-09).
- Company settings: a company admin cannot edit the company or its limits; the super admin can (P1-17; confirmed by Arafa on 27 Dec 2026).
- Departments: add, rename and delete their own; another company's department by id gives not found (P1-30).
- Corrective requests: one made without a department lands in Maintenance; clearing the department is refused; changing the priority recalculates the deadlines from when it was raised; at a site with no SLA the company default SLA applies, or No SLA (P1-29, P1-31).
- Assets: create one with a photo, notes and a QR code; edit it and keep the photos; its site can't be changed; a `.php` upload is refused (P1-13, P1-23, P1-25, P1-34).
- A site set to Inactive keeps its open orders workable but takes nothing new (P1-34).
- Imports: a valid template imports; rows for another company's records fail by row; 3 incidents imported give one notification per person (P1-10, P1-11, P1-15, P1-35).
- An export of a large list finishes; `?async=1` answers 202 and the file downloads; a `=1+1` name shows as text in Excel (P1-17, P1-37, P1-39).
- Notifications: they get site notices only for sites they are tied to (P1-35).
- Settings → General → Change Password: a 7-character password is refused, 8 is accepted (P1-06, P1-23).

### Site manager

Web:
- Opens the dashboard, reviews a completed corrective at their site and closes it (smoke test). Closing a request that isn't in Pending review is refused; a closed request can't be started or assigned (P1-25).
- Sees every department's work at their site, and gets notices for every department's requests (P1-32, P1-35).
- The daily summary counts every department (P1-35).

Mobile:
- The asset list filter shows the categories (P1-11).

### Supervisor

Web:
- Signs in with the email code when their company needs it; a wrong code stays on the screen; the sixth wrong code is throttled (P1-12).
- Assigns a corrective and an open PPM; the technician list shows only the order's department; a technician in two departments shows both (P1-07, P1-32, P1-42).
- Acts on a technician's order (start, hold, tick tasks) with no reason asked; the history says "on behalf of" (P1-18).
- Moving a request into a department they're not in is refused (P1-29).
- PPM plans: a plan needs a department; a plan in another department is refused; moving a plan to Cleaning moves its open PPM back to Submitted; changing the frequency moves the next due date; deleting a plan with only Submitted or Assigned orders removes them, and is refused once one has started; the import template's department column works (P1-28, P1-32, P1-34).
- A supervisor in Cleaning only sees only Cleaning's plans, open PPMs, dashboard cards and analytics (P1-32).
- Checklists: a category checklist for two sites; taking a site off a checklist a plan uses is refused (P1-33).
- Suspending a technician, changing their role, deleting them or taking their site away sends their open orders back to Submitted (P1-34).
- The daily summary counts only their departments (P1-35). The analytics team list loads, with each technician's departments (P1-42).
- Keyboard only: assign a request, open a building and a floor, open the bell and a notification (P1-41).

Mobile:
- Assigns an unassigned corrective and a PPM (P1-20). The task list loads more when scrolled (P1-40).

### Technician

Mobile:
- Signs in and sees the work list; the app refuses a Wi-Fi that intercepts HTTPS; `adb logcat` shows no tokens or passwords (P1-16).
- Starts, holds and completes their own corrective, and can't resume it (CC-24); ticks the tasks of their own PPM; another technician's order gives 403 (P1-18). Holding twice doesn't jump the SLA time (P1-25).
- Ticking a task after sending the order for review is refused (P1-33).
- Puts a PPM on hold with a reason and a remark; the remark shows on the web (P1-23).
- Offline: tick tasks and complete an order with a photo, then go online and the changes are sent; a change the server refuses shows on the home screen (P1-21).
- Push: an assignment arrives once; after sign-out, or after another technician signs in on the same phone, it doesn't arrive (P1-21). Tapping "Work order assigned" for a PPM opens the PPM (P1-35).
- Spare parts: asking for them notifies the department's supervisors and the company's procurement email (P1-35). A missed response time alerts once within 5 minutes (P1-35).
- Change password from two devices: the other device signs out; with a wrong current password the server's message shows and the app stays signed in (P1-14, P1-20).
- Suspended or inactive: the next request signs the app out and a new sign-in is refused (P1-14).
- An update from the previous build keeps them signed in; the app has no backup data in Android settings (P1-14).

### Client user

Mobile:
- New request opens the form directly; pick a department (only their company's offered ones) and a category, attach a camera photo, submit; on the web it shows that department and category (P1-19, P1-30, P1-31, P1-40).
- A request with a required field missing shows the server's message in the phone's language (P1-20, P1-24).
- Reports an incident (Near Miss shows correctly on the web; four severities) (P1-20, P1-42).
- Is told when their request is put on hold and when it is closed (P1-35).

Web:
- The request form lists their site's departments; a request with no department is refused; closing their own request works and someone else's gives 403 (P1-18, P1-19).

### Any role

- Web: no CORS errors in the console and live updates arrive; signing out and in as another user never shows the first user's lists (P1-17, P1-22).
- Web in Arabic: validation messages, badges, statuses and frequencies are in Arabic; in English they are in English (P1-24, P1-42).
- Web: after a deploy, a page opened from an old tab reloads once and opens (P1-22).
- Web: a copied photo link stops working after 30 minutes or if changed; the page shows the photo again on reload (P1-13).
- Web and mobile: "Remember me" keeps the sign-in past 7 days; without it the sign-in ends after 7 days (P1-14).
- Mobile: the app keeps its language after a restart; deleting a throwaway account works (P1-20).

### Server (owner, at the console)

- `php artisan about` shows no errors; `php -v` shows 8.3 (P1-01, P1-41).
- `curl -i https://<dev-api-host>/health` gives 200 and `"status":"ok"`; Horizon runs `supervisor-default` and `supervisor-exports` and there is no `queue:work` program (P1-37).
- `php artisan schedule:list` lists the PPM generator, `sla:alert-breaches`, `device-tokens:prune`, `sanctum:prune-expired`, `horizon:snapshot`, `queue:alert-failed-jobs` and the prune jobs (P1-14, P1-21, P1-35, P1-37).
- `php artisan ppm:generate-work-orders` with a due plan: new numbers, "System" as creator, the plan's department, no building or floor, one notice per supervisor; a second run for the same cycle makes nothing (P1-26, P1-32, P1-34).
- `php artisan ppm:departments` and `php artisan health:lifecycle` show nothing left to fix (P1-32, P1-34).
- The backend tests pass on MySQL 8 (`php vendor/bin/phpunit`) with no row left in `test-baseline.md` (P1-36).
- The deploy, rollback and backup checks and the 16 server checks in `deploy/README.md` (Track B P1-37, P1-38).
- `docs/review/14-production-checks.md` A1, B1 to B4 and C2 (Stage 6 focus).

## Track B checks

Copied from `DEV-SERVER-TEST-B.md` at the Phase 1 end merge (phase1-moez head d2f7fb5). They run with the stage checks above and belong to the Full Phase 1 regression.

### Track B, Stage 1

### Deploy notes

- P1-15 updates `Website/Backend/composer.lock` (Laravel 10.50.5, PhpSpreadsheet 5.12.0, Symfony 6.4.5x, Guzzle 7.18, phpseclib 3.0.59, league/commonmark 2.10.12 and their dependencies) and `Website/Frontend/package-lock.json` (axios 1.22, React Router 7.18.7, zod 4.6.7, vite 7.3.8). Install from the lock files as in "Every deploy": `composer install --no-dev --no-interaction` and `npm ci`, then rebuild the caches and restart the workers and Reverb. No migration, no new environment variable.

### Checks

- P1-19 (after the end merge), client user on web and on mobile. Open the new request form: the department list shows the departments offered at the user's site (it was empty for clients on web). Submit a request with a department: the department's staff see it.
- P1-18 (after the end merge), supervisor on web. Open a corrective assigned to a technician and start or complete it: a dialog asks for the reason; Cancel leaves the work order as it was; with a reason the action goes through and the reason shows in the work order's history. On a work order assigned to the supervisor themself, no dialog.
- P1-18 (after the end merge), super admin on web. Roles → a role: the work-order group lists "Execute ... own work orders" and "Act on behalf of the assignee".
- P1-16, technician on a phone with the new mobile build, on the development API. Sign in and open the work list: it loads (the server's certificate is valid). Then join a Wi-Fi that intercepts HTTPS with its own certificate (for example a test proxy such as mitmproxy without its certificate installed on the phone): the app can't reach the server and shows the connection error, instead of working through the proxy.
- P1-16, technician with an Android release build connected to a computer. Run `adb logcat` while signing in, receiving a push notification, changing the password and putting a work order on hold. Expect no token, password, notification payload or response body in the log.
- P1-15, super admin on web. Sign in, open the dashboard and move through the sidebar items. Expect every link to open its page. Open a list with an export (for example Open PPMs), export it and expect the Excel file to download and open.
- P1-15, admin on web. Import one filled template (for example the asset template with two test rows). Expect the import to finish with the same result as before the deploy. This exercises the updated PhpSpreadsheet.
- P1-15, any role on web. Edit and save a record (for example a test asset). Expect the success message and the saved values on reopening, and an error message when a required field is left empty. This exercises the updated axios.

### Track B, Stage 2

### Deploy notes

- P1-24 changes `fallback_locale` to `en` in `config/app.php`. Rebuild the config cache (`php artisan config:cache`, part of "Every deploy"). No migration, no new environment variable.

### Checks

- P1-24, any staff role on web, with the dashboard in Arabic. Open a create form (for example a new user) and save it with a required field empty and an invalid email. Expect Arabic messages such as «حقل البريد الإلكتروني مطلوب.» or «يجب أن يكون حقل البريد الإلكتروني بريدًا إلكترونيًا صحيحًا.», never `validation.required`. Switch the dashboard to English and repeat: expect English messages.
- P1-24, technician on mobile with the phone in Arabic. Submit a form with a required field empty (for example a request without a description). Expect an Arabic message.
- P1-21, technician on mobile. Turn on airplane mode, tick checklist tasks and complete a work order with a photo, then sign out (it works offline) and sign in again online: the changes are sent. Sign in on the same phone as a second technician: nothing of the first one's queue is sent as theirs.
- P1-21, technician on mobile. Queue a change offline on a work order, then have an admin close that work order on the web; go online: the home screen shows "Changes made offline that couldn't be sent" with the server's reason; Dismiss removes it.
- P1-21, technician on mobile. Sign in, then assign them a work order from the web: a notification arrives with a title, once (in the foreground, in the background and with the app closed); tapping it opens the notifications list. Sign out, assign another: no notification arrives on that phone.
- P1-23, admin on web. Complete a corrective with a note: the note shows on the work order afterwards. Edit an incident with two photos, add one and remove one, save twice: three photos, no duplicates (the removed one stays until Track A's half is in). Edit a work permit's task names and save: each task keeps its work type.
- P1-23, admin on web. Site settings: Zones and Buildings show as numbers you can't edit. Import dialogs offer .xlsx and .xls only. Change password: an 8-character password without symbols is accepted.
- P1-23, technician on mobile. Put a PPM on hold with a reason and a remark: the remark shows on the web. Try with either field empty: the dialog says it's required. Change password with 7 characters: refused; with 8: accepted.
- P1-20, technician on mobile (new build). Change password with a wrong current password: the server's message shows and the app stays signed in (it used to say "unauthorized" and go to sign-in). Submit a request with a required field missing: the server's message shows, no sign-out.
- P1-20, mobile sign-in as a deactivated test user: the message says the account isn't active (not "forbidden"). As a user with no current site: "Current site not set" (not "wrong email or password"). With a wrong password: the usual wrong-credentials message.
- P1-20, supervisor on mobile. Assign an unassigned corrective request to a technician: it succeeds (it was refused before) and the technician gets it. Assign a PPM: still works.
- P1-20, technician on mobile. Report an incident of type Near Miss: on the web the incident shows the title "Near Miss" and the classification Near Miss (not "7" and Personnel).
- P1-20, any user on mobile. Switch the app to English, close it and open it again: still English, and server messages come in English; same for Arabic. Delete account from the profile (a throwaway test user): it succeeds instead of "something went wrong".
- P1-22, two staff users on web (A and B, different sites), one browser tab. Sign in as A and open Sites and Users. Sign out (no page reload happens) and sign in as B. Expect B's own lists only, never A's for a moment. Then have someone assign B a work order: expect B's notification toast to arrive without reloading the page.
- P1-22, super admin on web. Open a site, then its Safety and Incidents tabs (`/sites/<id>/safety`, `/sites/<id>/incidents`): both open (they showed 404 before). Settings → General: the Company Information card shows. Open `/`: you land on the first menu page.
- P1-22, admin on web. Add a user with an email that already exists: the message shows under the Email field (and in a toast). Sign-in with a wrong password shows the server's message.
- P1-22, any user on web. With the dashboard open from before a deploy, open a page you haven't visited yet after the deploy: the page reloads once and opens (no "Unexpected Application Error"). Stop the API (or go offline) and open Sites: "Failed to load data" with Try again, and one "Can't reach the server" toast, not two.
- P1-22, any user on web. Open the notifications, click an unread one: it shows read at once, and the unread count goes down.
- P1-24, signed-out tester on web, in a browser whose language is neither English nor Arabic (for example French). Open the sign-in page and sign in with a wrong password. Expect the page and the server's message in English.

### Track B, Stage 3

### Deploy notes

### Checks

### Track B, Stage 4

### Deploy notes

### Checks

- P1-31 (after the end merge), admin on web. New corrective: there is no Work Order Type field; choose a department (required), then one of its categories; a maintenance (hard) department shows the asset field, a soft one doesn't. The list and the details show Department and Category.
- P1-31 (after the end merge), super admin on web. Settings → add a department with a code, class Soft, two categories and two sites; edit it and change the class and the categories: the changes stay. Analytics: filter by a department.
- P1-32 (after the end merge), supervisor on web. New PPM plan: Department is required; pick one and a category, save, open it again: both are kept. Open PPMs: the Department column is filled; filter by a department. Assign one open PPM: only that department's technicians are offered, with no department filter.
- P1-32 (after the end merge), manager and supervisor on mobile. The PPM plan cards and the supervisor's task lists show the department after the site; a task's assign page shows a Department row.
- P1-35 (after the end merge), technician on mobile. Assign them an open PPM; in the app's notification list tap "Work order assigned": the PPM's details open, not the camera. (The "pending approval" notification no longer exists: public sign-up was removed.)
- P1-35 (after the end merge), supervisor on web. Report an incident from the app; open the bell, click the incident notification, then Open: the incident's page opens. Do the same for a corrective and an open PPM notification.
- P1-40, web. Open the login page with the browser's network panel: the hero is the `.webp` and about 85 KB. After sign-in, the dashboard loads `vendor-react`, `vendor-chakra` and `index` but not `chart-*` until a report page opens. Site → Buildings & Floors: one request for the buildings, none per building. The bell: scroll to the end, and only the next page is asked for.
- P1-40, mobile. Raise a request with a camera photo: the upload is a few hundred KB, not several MB. Supervisor → Tasks with more than 30 tasks: scrolling down loads more.
- P1-41, web, keyboard only (no mouse). Assign a corrective request: Tab reaches the technician cards, Enter picks one, Tab reaches Assign. Site → Buildings & Floors: Tab and Enter open a building, then a floor. Open the bell with Enter and a notification with Enter. Change the language from the keyboard. In any list, each row action is one Tab stop, and a screen reader says "View", "Edit" or "Delete".
- P1-42, web in Arabic. Sites list and a site's page: type and status badges in Arabic. Open PPMs: status and frequency in Arabic ("سنوي"); in English the frequency reads "Yearly". A company's page shows its type and industry, not a raw key. The SLA dialog's labels are in Arabic.
- P1-42, mobile in English. An asset under maintenance reads "Under Maintenance". Report an incident: four severities, Moderate and Serious among them. The client's New request opens the form directly.
- P1-27 follow-up (after the end merge), super admin on web. Delete a test site: the dialog says it archives; the site leaves the list. Sites → Archived sites: it is there with the date and your name; Restore brings it back. Archive it again and Delete permanently: it is gone and its old work orders still open. Signed in as an admin, there is no Archived sites link and `/sites/archived` shows the note.
- P1-31 (after the end merge), client user on mobile. "New request" opens the form directly (no Soft/Hard step); pick a department and a category, submit: on the web the request shows that department and category.

### Track B, Stage 5

### Deploy notes

### Checks

### Track B, Stage 6

### Deploy notes

- P1-38 adds the V2 server configuration under `deploy/` (nginx, firewalld, sshd, MySQL). Apply it once to the development server as `deploy/README.md` describes ("Before you start" in Cloudflare, then "Install"), with the development host names in place of `api.cafm.example`, `ws.cafm.example` and `app.cafm.example`. Keep an SSH session open while the firewall and SSH changes are applied.
- P1-38 adds `TRUSTED_PROXIES` to `.env.example`. On the development and V2 servers set `TRUSTED_PROXIES=127.0.0.1` (the owner's choice, 2026-12-15). Install `web.conf` too: the web dashboard is served from the same server as the API.

- P1-37 changes how releases reach the server: from this stage on, deploy with the **Deploy** workflow (Actions), not by hand. Before the first run, set up the server and the `development` GitHub environment as `deploy/README.md` describes ("Deploys": the `deploy` user, `/var/www/cafm` with `releases/` and `shared/`, the one sudo rule, SELinux labels, the secrets and variables), move the current `.env` to `shared/.env` and the uploads to `shared/storage`, and install the Supervisor programs and the scheduler timer ("Processes"), removing any older `queue:work` program or scheduler cron entry. Then install the backups ("Backups").
- P1-37 adds `LOG_STACK`, `LOG_DAILY_DAYS` and the `SENTRY_*` keys to `.env.example`. On the development server: `LOG_LEVEL=warning`, and `SENTRY_LARAVEL_DSN` once the error-tracking service is chosen (nothing is sent until Track A's `Handler.php` line is merged too).

### Checks

- P1-37, administrator in GitHub and at the server. Run the Deploy workflow on `development` with action `deploy`. Expect the CI part to pass, the deploy step to end with `[release <id>] done`, `/var/www/cafm/current` to point at the new release, `sudo supervisorctl status` to show `cafm-horizon` and `cafm-reverb` running since the deploy, and the web app and the mobile app to work.
- P1-37, administrator. Deploy a branch with a new migration and maintenance on. Expect a `predeploy/` backup in the off-server storage from just before it, the web app showing the maintenance page during the migration only, and the app back up afterwards.
- P1-37, administrator. Run the workflow with action `rollback`. Expect `current` to point at the previous release and the app to work. Deploy again to return.
- P1-37, administrator at the server. Run the backup and restore checks in `deploy/README.md` ("Backups" → "Check"), including the alert test.
- P1-37, administrator at the server. `ls /var/www/cafm/shared/storage/logs` shows `laravel-YYYY-MM-DD.log` files, not one `laravel.log`.
- P1-38, administrator at the server and a desktop browser. Run the 16 checks in `deploy/README.md` ("Verify") and record each result. They cover: no PHP but `index.php` runs (a `.php` under `/storage` returns 404), no phpMyAdmin, MySQL on 127.0.0.1 only and closed from outside, the app's database user limited to its own database, the real client IP in the nginx log, in System Logs and in the guest rate limit, the bare IP and unknown host names refused, the API and the mobile app working through Cloudflare, websockets over `wss://`, the firewall rules and key-only SSH.

### Track B, Stage 7

### Deploy notes

### Checks
