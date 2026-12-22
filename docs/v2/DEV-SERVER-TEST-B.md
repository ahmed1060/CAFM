# Phase 1, Track B: development-server checks

Manual checks and deploy notes for Track B work on `phase1-moez`, under the same stage headings as `DEV-SERVER-TEST.md`. They run at the gate after `phase1-moez` is merged into `v2-phase1` (`PHASE-1-TRACK-B.md`, section 4). Arafa copies them into `DEV-SERVER-TEST.md` at the end merge. Use placeholders such as `<dev-api-host>`, never real hosts, IPs or passwords.

## Stage 1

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

## Stage 2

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

## Stage 3

### Deploy notes

### Checks

## Stage 4

### Deploy notes

### Checks

- P1-31 (after the end merge), admin on web. New corrective: there is no Work Order Type field; choose a department (required), then one of its categories; a maintenance (hard) department shows the asset field, a soft one doesn't. The list and the details show Department and Category.
- P1-31 (after the end merge), super admin on web. Settings → add a department with a code, class Soft, two categories and two sites; edit it and change the class and the categories: the changes stay. Analytics: filter by a department.
- P1-32 (after the end merge), supervisor on web. New PPM plan: Department is required; pick one and a category, save, open it again: both are kept. Open PPMs: the Department column is filled; filter by a department. Assign one open PPM: only that department's technicians are offered, with no department filter.
- P1-32 (after the end merge), manager and supervisor on mobile. The PPM plan cards and the supervisor's task lists show the department after the site; a task's assign page shows a Department row.
- P1-35 (after the end merge), technician on mobile. Assign them an open PPM; in the app's notification list tap "Work order assigned": the PPM's details open, not the camera. An admin taps a "pending approval" notification: user management opens.
- P1-35 (after the end merge), supervisor on web. Report an incident from the app; open the bell, click the incident notification, then Open: the incident's page opens. Do the same for a corrective and an open PPM notification.
- P1-40, web. Open the login page with the browser's network panel: the hero is the `.webp` and about 85 KB. After sign-in, the dashboard loads `vendor-react`, `vendor-chakra` and `index` but not `chart-*` until a report page opens. Site → Buildings & Floors: one request for the buildings, none per building. The bell: scroll to the end, and only the next page is asked for.
- P1-40, mobile. Raise a request with a camera photo: the upload is a few hundred KB, not several MB. Supervisor → Tasks with more than 30 tasks: scrolling down loads more.
- P1-41, web, keyboard only (no mouse). Assign a corrective request: Tab reaches the technician cards, Enter picks one, Tab reaches Assign. Site → Buildings & Floors: Tab and Enter open a building, then a floor. Open the bell with Enter and a notification with Enter. Change the language from the keyboard. In any list, each row action is one Tab stop, and a screen reader says "View", "Edit" or "Delete".
- P1-42, web in Arabic. Sites list and a site's page: type and status badges in Arabic. Open PPMs: status and frequency in Arabic ("سنوي"); in English the frequency reads "Yearly". A company's page shows its type and industry, not a raw key. The SLA dialog's labels are in Arabic.
- P1-42, mobile in English. An asset under maintenance reads "Under Maintenance". Report an incident: four severities, Moderate and Serious among them. The client's New request opens the form directly.
- P1-27 follow-up (after the end merge), super admin on web. Delete a test site: the dialog says it archives; the site leaves the list. Sites → Archived sites: it is there with the date and your name; Restore brings it back. Archive it again and Delete permanently: it is gone and its old work orders still open. Signed in as an admin, there is no Archived sites link and `/sites/archived` shows the note.
- P1-31 (after the end merge), client user on mobile. "New request" opens the form directly (no Soft/Hard step); pick a department and a category, submit: on the web the request shows that department and category.

## Stage 5

### Deploy notes

### Checks

## Stage 6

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

## Stage 7

### Deploy notes

### Checks
