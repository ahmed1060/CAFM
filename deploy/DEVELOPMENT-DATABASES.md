# Separate development databases (A5)

Use this procedure on the CAFM development server. One release serves the development URL at a time. Facility keeps its existing database. Industrial starts with a new database and a dedicated MySQL account. The same profile also selects the app's uploads, Redis settings, and backup configuration.

## Prepare the two profiles

1. Book a development maintenance window. Check that GitHub has no Deploy, rollback, or Android publishing run in progress. Pause merges into `dev` until the switch and checks are complete. Take and verify a Facility database and uploads backup first.
2. Use [the MySQL template](mysql/users.sql) to create a new Industrial database and local app account, using new names and credentials. Grant each app account permissions on its own database only. Keep credentials in the server's existing secrets workflow. Keep separate backup credentials or grants that allow each profile's backup and restore check.
3. Stop the CAFM scheduler timer and wait for its current run to finish. Pause the backup and restore-test timers and wait for active jobs to finish. Stop CAFM's Horizon and Reverb programs in Supervisor and stop the PHP-FPM service serving CAFM so web requests cannot reopen a connection mid-switch. Record which services and timers were running.
4. Set up this layout. Use the server's existing CAFM deployment root in place of `<development-root>`. Keep the profile directory, its subdirectories, and the selector links under `/etc` root-owned and writable only by root. The app and deploy users need traversal permissions and read access to the app settings. The backup files contain settings the root backup job reads and must stay root-only.

   ```text
   /etc/cafm/development-profiles/
     .cafm-development-profiles
     active -> profiles/facility
     profiles/
       facility/
         .env
         backup.env
         storage -> <development-root>/shared/storage-facility
       industrial/
         .env
         backup.env
         storage -> <development-root>/shared/storage-industrial
   <development-root>/shared/
     .env -> /etc/cafm/development-profiles/active/.env
     storage -> /etc/cafm/development-profiles/active/storage
     storage-facility/
     storage-industrial/
   /etc/cafm/backup.env -> /etc/cafm/development-profiles/active/backup.env
   ```

   Preserve the current Facility `.env`, storage, and backup configuration when moving or copying them into this layout. Keep a protected copy of the original settings until the rehearsal passes. Give Industrial an empty storage tree with the same Laravel directory structure and permissions. On SELinux hosts, add the writable storage label from [the deployment runbook](README.md#deploys) for both physical storage directories and run `restorecon`.

5. Fill out the Industrial app profile using the Facility settings as a template. Set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for Industrial. Check for a connection URL or process environment variables that override those settings. Set distinct Redis namespaces for the cache, queue and Horizon (for example, separate `REDIS_PREFIX`, `CACHE_PREFIX`, and `HORIZON_PREFIX` values), and use a distinct `SESSION_COOKIE`. Keep the Facility namespaces as they are so existing jobs and sessions stay with Facility. Use the same development URL and frontend-compatible Reverb settings. Keep outgoing test mail and notifications confined to the development setup.
6. Set each profile's `backup.env` using [the backup template](backup/backup.env.example). Match `DB_NAME` and use the physical path to that profile's `storage/app` as `APP_STORAGE`. Give each version separate backup destinations and retention directories. Resolve `/etc/cafm/backup.env` and confirm its target is root-owned and mode `0600`. The regular timer backs up the active profile. Take a verified backup of a profile before leaving it or migrating it.
7. Check that the current release still sees the original Facility database. Restart the services and timers you paused, then verify `/health` and a web sign-in before attempting the rehearsal.

## Switch and verify

Use the existing Facility release for the A5 rehearsal in both profiles. This tests the separation before the Industrial upgrade changes the schema. Use a maintenance window for every switch.

1. Pause deployments and publishing, take the outgoing profile's backup, and stop the services and timers as in the setup above.
2. Select the profile. Run this as the server operator from a trusted copy of the merged runbook and script.

   ```sh
   sudo env CAFM_ROOT='<development-root>' bash deploy/switch-development-profile.sh industrial
   ```

   Use `facility` for the return trip. The selector changes the link for the set of settings together; the current release does not change. If a switch or check fails, keep the CAFM services paused, select the previous profile, and verify its cached configuration before restarting.

3. In the active release's `Website/Backend`, run `php artisan config:cache` as the deploy user. Run the following there and compare the result with the expected database from the server configuration. Also confirm that the selected MySQL credentials cannot connect to the other profile's database.

   ```sh
   php artisan tinker --execute="echo DB::selectOne('SELECT DATABASE() AS db')->db, PHP_EOL;"
   ```

4. On the first switch to the **new, empty** Industrial database, confirm the target with the check above, then run `php artisan migrate --force --isolated` from the current Facility release. In the development app environment, create the first super admin with the existing `seed:super-admin` command in a private terminal on that empty installation. Use a trial account and keep the generated password in the usual vault. Follow the command's password change instruction. Verify the selected backup configuration before enabling jobs.
5. Start the CAFM services and the same timers again. Verify `/health`, web sign-in, and access to the trial data. Check that the workers are running from the expected release.
6. Sign off the rehearsal with distinct synthetic records in each profile. Check that the Facility record is absent on Industrial, the Industrial record is absent on Facility, and both persist when you switch back to each. Return to Facility and verify `/health` and sign-in again. Record the date and results in the Phase 1 log without account details or server addresses.

## First Industrial release and return to Facility

Before deploying the Industrial release from PR #182, verify A5 has passed. Coordinate that deployment in maintenance mode with the Industrial profile selected and its backup verified before migrations run. Keep web requests and background jobs out of the version change until the release and profile match. To return to Facility after the Industrial upgrade, pair the previously tested Facility release with the Facility profile while services are paused. Verify the release and database, rebuild the cache, then resume service. The Deploy workflow's ordinary rollback switches code only, so a cross-version return also requires selecting the matching profile.
