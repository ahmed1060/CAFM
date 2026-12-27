# CAFM V2 release manual (Phase 1)

This manual is for releasing `v2` to a V2 server by hand: first to the development server, then the same steps again to production after the dev-server test. Each step says what it does, the command, how to check that it worked, and what to do if it fails. Do the steps in order and don't skip one.

Later these steps run automatically through a GitHub runner on the server (see the last section). Until then, this is the way.

**Placeholders.** `<api-host>`, `<web-host>` and `<server>` are the server's host names, `<admin-user>` is your own SSH user, `<release-id>` is a name for the release (see step 5). Never write real host names, IPs or passwords into this repository.

**Commands for the app** run from the live backend folder as the `nginx` user, so files they write keep the right owner:

```sh
cd /var/www/cafm/current/Website/Backend
sudo -u nginx php artisan <command>
```

## What was decided (17 Dec 2026)

- **PHP 8.3** on the server; the backend now requires it.
- **Deploys** will run through a self-hosted GitHub runner on the same server, under its own non-root user with deploy rights only. Not set up yet, so releases are by hand for now.
- **Backups** stay on the server for now. A copy somewhere else still has to be chosen.
- **Alerts** go by email.
- **Error tracking** will be GlitchTip on our own server, after Phase 3. Until then the error-tracking key in `.env` stays empty.

## Before the first release (once)

Skip any part that is already done on this server.

1. **PHP and Redis.** `php -v` shows 8.3. Redis runs: `sudo dnf install -y redis && sudo systemctl enable --now redis`, then `redis-cli ping` answers `PONG`.
2. **Server setup.** Follow `deploy/README.md`: "Before you start", "Install" and its 16 checks under "Verify" (nginx, MySQL, firewall, SSH).
3. **Folders and the deploy user.** Follow `deploy/README.md`, "Deploys" → "Server, once": the `deploy` user, `/var/www/cafm/releases` and `/var/www/cafm/shared`, the one sudo rule for the backup, and the SELinux labels. Move today's `.env` to `/var/www/cafm/shared/.env` and today's uploads to `/var/www/cafm/shared/storage/app`.
4. **Horizon, Reverb and the scheduler.** Follow `deploy/README.md`, "Processes". Remove any older `queue:work` program or scheduler line in cron, so Horizon is the only queue worker.
5. **Backups on the server.** Follow `deploy/README.md`, "Backups" → "Install", with two differences for now:
   - Skip `rclone config`. In `/etc/cafm/backup.env`, set `RCLONE_REMOTE=/var/backups/cafm-copies` (a folder on the same server; `sudo install -d -m 0700 /var/backups/cafm-copies`). This is not a safe copy if the server's disk is lost, so a copy elsewhere is still to come.
   - Leave `ALERT_URL` empty. The backup script can post alerts to a web address but can't send email yet. Until it can, check the backup log every morning: `journalctl -u cafm-backup -n 5`.

   Check: `sudo systemctl start cafm-backup && journalctl -u cafm-backup -n 20` ends with `done`, and `sudo ls /var/backups/cafm-copies/daily` shows today's `cafm-db-*` and `cafm-files-*`.

## The release

### 1. Write down where you start

**What:** notes the live release, so you can go back to it.

```sh
readlink /var/www/cafm/current
cd /var/www/cafm/current/Website/Backend && sudo -u nginx php artisan migrate:status | tail -3
```

**Check:** you have the release name and the last migration written down.

### 2. Check for repeated codes

**What:** one migration makes site codes and asset category codes unique. Repeats get `-<id>` added to their code. This shows you which ones, before it happens.

```sh
mysql -u cafm_admin -p cafm_v2 -e "SELECT site_code, COUNT(*) FROM sites GROUP BY site_code HAVING COUNT(*) > 1; SELECT code, COUNT(*) FROM asset_categories GROUP BY code HAVING COUNT(*) > 1;"
```

**Check:** write down any codes listed. No rows means nothing will be renamed.

### 3. Take a full backup

**What:** the database and the uploads, before anything changes. Several Phase 1 migrations change existing data, and step 9 moves files, so this backup is how you go back.

```sh
sudo systemctl start cafm-backup
journalctl -u cafm-backup -n 20
```

**Check:** the log ends with `nightly backup ... done`, and `sudo ls -l /var/backups/cafm-copies/daily` shows a new `cafm-db-*` and `cafm-files-*` from now.

**If it fails:** stop here. Don't release without a backup.

### 3b. Prepare the live database (first V2 release only)

**What:** the live `migrations` table lists only the vendor's last changes, so `migrate` would start from the first file and stop at "Table 'users' already exists". A few old rows also point at sites that no longer exist, and MySQL refuses the new foreign keys while they are there. This script adds the missing names and clears those rows. It leaves alone anything a work order names. Found and tried on a copy of the live data on 25 Dec 2026: it cleared 12 buildings, 13 floors, 19 units, 1 zone and 17 notifications, all of sites or users that are gone.

From the repository folder on your computer, then on the server:

```sh
scp deploy/mysql/prepare-live-upgrade.sql <admin-user>@<server>:/tmp/
mysql -u cafm_admin -p cafm_v2 < /tmp/prepare-live-upgrade.sql
```

**Check:** every line of the table it prints shows `0`. Then `mysql -u cafm_admin -p cafm_v2 -N -e "SELECT COUNT(*) FROM migrations;"` shows at least `112`.

**If it fails:** nothing is live yet. Restore the database from step 3 before trying again. If a line is not `0`, look at those rows before you go on; don't delete them by hand.

### 4. Update `.env`

**What:** settings the new release needs. Edit `/var/www/cafm/shared/.env` (keep a copy of the old one first: `sudo cp /var/www/cafm/shared/.env /var/www/cafm/shared/.env.before-phase1`).

| Setting | Value |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `QUEUE_CONNECTION`, `CACHE_DRIVER` | `redis`, `redis` |
| `REDIS_HOST`, `REDIS_PORT` | `127.0.0.1`, `6379` |
| `LOG_STACK`, `LOG_DAILY_DAYS`, `LOG_LEVEL` | `daily`, `14`, `warning` |
| `SESSION_SECURE_COOKIE` | `true` |
| `API_RATE_LIMIT_PER_MINUTE`, `API_RATE_LIMIT_GUEST_PER_MINUTE` | `1000`, `60` (the defaults) |
| `TRUSTED_PROXIES` | `127.0.0.1` |
| `CORS_ALLOWED_ORIGINS` | `https://<web-host>` |
| `REVERB_ALLOWED_ORIGINS` | `<web-host>` (no `https://`) |
| `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT` | `127.0.0.1`, `8080` |
| `REVERB_APP_MAX_CONNECTIONS` | `1000` |
| `SANCTUM_DEFAULT_EXPIRATION`, `SANCTUM_EXPIRATION` | `10080` (7 days), `43200` (30 days, "remember me") |
| `MEDIA_SIGNED_URL_MINUTES` | `30` |
| `API_DOCS_ENABLED` | leave out (off) |
| `SENTRY_LARAVEL_DSN` | leave empty until GlitchTip is set up after Phase 3 |

**Check:** `sudo grep -E '^(QUEUE_CONNECTION|CACHE_DRIVER|SESSION_SECURE_COOKIE|TRUSTED_PROXIES)=' /var/www/cafm/shared/.env` shows the new values. The app reads them in step 7.

**If it fails:** put the old file back with `sudo cp /var/www/cafm/shared/.env.before-phase1 /var/www/cafm/shared/.env`.

### 5. Build the release

**What:** the code with its production packages and the web app, packed the same way the Deploy workflow packs it. Do this on your computer (PHP 8.3 with Composer, and Node 22).

```sh
git clone --branch v2 https://github.com/ahmed1060/CAFM.git cafm-release && cd cafm-release
git log --oneline -1    # write down the commit
(cd Website/Backend && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader)
(cd Website/Frontend && npm ci && VITE_BASE_URL=https://<api-host> VITE_LICENSE_KEY=<license-key> npm run build)
tar -czf release.tgz --exclude='Website/Backend/tests' --exclude='Website/Backend/node_modules' Website/Backend Website/Frontend/dist deploy
scp release.tgz <admin-user>@<server>:/tmp/
```

Then on the server, with a release name made of the date and time and the commit, for example `20261218090000-1a2b3c4d5e6f`:

```sh
sudo -u deploy mkdir /var/www/cafm/releases/<release-id>
sudo -u deploy tar -xzf /tmp/release.tgz -C /var/www/cafm/releases/<release-id>
rm /tmp/release.tgz
```

**Check:** `ls /var/www/cafm/releases/<release-id>` shows `Website` and `deploy`, and `ls /var/www/cafm/releases/<release-id>/Website/Frontend/dist` shows `index.html`.

**If it fails:** nothing is live yet. Delete the folder and build again.

### 6. Let the queue empty

**What:** some queued jobs from the old code (emails, the old "work order created" listener) shouldn't run on the new code.

Open `https://<api-host>/horizon` as the super admin and wait until **Pending jobs** is 0.

**Check:** Pending jobs shows 0.

### 7. Switch to the new release

**What:** `release.sh` links `.env` and the uploads, builds Laravel's caches, takes a database backup (because migrations are pending), puts the app in maintenance mode, runs all Phase 1 migrations, switches `current` to the new release, ends maintenance mode, and restarts Horizon and Reverb. Run it outside working hours: one migration adds indexes and can take a minute on a big database.

```sh
sudo -u deploy CAFM_ROOT=/var/www/cafm bash /var/www/cafm/releases/<release-id>/deploy/release.sh <release-id> --maintenance
```

**Check:**

- The last line is `[release <release-id>] done`.
- `readlink /var/www/cafm/current` shows `releases/<release-id>`.
- `cd /var/www/cafm/current/Website/Backend && sudo -u nginx php artisan migrate:status | grep -c Pending` shows `0`.
- `sudo supervisorctl status` shows `cafm-horizon` and `cafm-reverb` as `RUNNING`, started a minute ago.

**If it fails before the switch:** the old release is still live. Read the error. If a migration failed halfway, the database may be half changed: restore the backup from step 3 (see "Going back" below) before trying again.

**If it fails after the switch:** go back as in "Going back".

### 8. Reset the permission cache

**What:** the migrations added and granted new permissions. This makes every role see them now.

```sh
cd /var/www/cafm/current/Website/Backend
sudo -u nginx php artisan permission:cache-reset
```

**Check:** it prints `Permission cache flushed.` A supervisor can open a task's assign screen on the web.

### 9. Move attachments to private storage

**What:** asset, incident and work order attachments move to the private disk. After this, they open only through links that expire after 30 minutes. Run the dry run first and read its counts.

```sh
sudo -u nginx php artisan media:move-to-private --dry-run
sudo -u nginx php artisan media:move-to-private
```

**Check:** the dry run lists the counts (`moved`, `already_private`, `missing` and so on) and ends with `Dry run: nothing was changed.` The real run shows the same `moved` count and ends with `Done.` Write down any `missing` or `failed` rows. Open an asset with a document on the web: the document opens.

**If it fails:** run it again; it skips files that already moved. If files are missing, restore the uploads from step 3.

### 10. Give PPM plans their department

**What:** the migration gave each PPM plan its company's Maintenance department. This checks what's left.

```sh
sudo -u nginx php artisan ppm:departments
```

**Check:** every line is 0, except "plans with no site", which need a site chosen by hand. If any other line isn't 0, run `sudo -u nginx php artisan ppm:departments --fix`, then the first command again.

### 11. Save the department report

**What:** lists corrective requests whose old service type doesn't match their new department, so you can check them.

```sh
sudo -u nginx php artisan work-orders:department-mismatches
```

**Check:** it prints the path of a CSV under `storage/app/reports/`. Copy it to your computer and look through it.

### 12. Check lifecycle data

**What:** lists incidents with no site and Active PPM plans that never run, and fixes what can be fixed safely.

```sh
sudo -u nginx php artisan health:lifecycle
sudo -u nginx php artisan health:lifecycle --fix
sudo -u nginx php artisan health:lifecycle
```

**Check:** the last run shows nothing left to fix, or only rows that need a person to decide. Write those down.

### 13. Check the server after the release

```sh
curl -s https://<api-host>/health
sudo supervisorctl status
cd /var/www/cafm/current/Website/Backend && sudo -u nginx php artisan schedule:list
sudo tail -n 50 /var/www/cafm/shared/storage/logs/laravel-$(date +%F).log
```

**Check:**

- `/health` answers `"status":"ok"`. `degraded` means Horizon isn't running: `sudo supervisorctl restart cafm-horizon`. `fail` names the part that's down (database, cache, storage or Redis).
- Horizon at `https://<api-host>/horizon` shows the `default` and `exports` supervisors running.
- `schedule:list` shows the PPM generator, `sla:alert-breaches`, `device-tokens:prune` and `sanctum:prune-expired`.
- The log has no new errors.
- Everyone signs in once again: tokens from before the release expire by the new times.

### 14. Check the web app

**What:** the web app is in the release you switched to, so it's already live.

**Check:** open `https://<web-host>`, sign in as the super admin, and open the dashboard, Corrective requests and Open PPMs. Then run the "Smoke test by role" in `DEV-SERVER-TEST.md`.

### 15. Build the mobile app

**What:** the phone app needs a new build for this release (token storage, sign-in changes).

Raise `version:` in `Mobile App/pubspec.yaml` (for example `1.1.2+10` to `1.1.3+11`), then from `Mobile App`:

- Development server: `flutter build apk --dart-define=TAMEER_INTERNAL_ANDROID=true`
- Production: `flutter build appbundle` for Google Play, and `flutter build ipa` for the App Store.

**Check:** install it, sign in as a technician and open the work list.

### 16. Write down the result

Write the date, the release name, the commit and anything that went wrong under "Dev-server test results" in `PHASE-1-LOG.md`.

## Going back

1. **Code only** (nothing changed in the data): `sudo -u deploy CAFM_ROOT=/var/www/cafm bash /var/www/cafm/current/deploy/rollback.sh`. It switches back to the release before, rebuilds its caches and restarts Horizon and Reverb.
2. **Code and data.** Phase 1 migrations change existing data, so the old code can't run on the new database. Put the app down and stop the workers, then restore the database from step 3:

   ```sh
   cd /var/www/cafm/current/Website/Backend && sudo -u nginx php artisan down
   sudo supervisorctl stop cafm-horizon
   sudo ls -t /var/backups/cafm-copies/daily | head -4      # the newest cafm-db-* and cafm-files-*
   sudo gpg --batch --pinentry-mode loopback --passphrase-file /etc/cafm/backup.pass -d /var/backups/cafm-copies/daily/<cafm-db-file> | gunzip > /tmp/restore.sql
   mysql -u cafm_admin -p cafm_v2 < /tmp/restore.sql && shred -u /tmp/restore.sql
   ```

   Then run the code-only rollback in item 1, which also starts Horizon again, and bring the app up with `sudo -u nginx php artisan up` from the old release's backend folder.
3. **Uploads** (only if step 9 went wrong): decrypt the `cafm-files-*` file the same way, extract it into a new folder, and swap it in for `/var/www/cafm/shared/storage/app`. Keep the old folder until you're sure.
4. Put the old `.env` back if step 4 caused the problem: `sudo cp /var/www/cafm/shared/.env.before-phase1 /var/www/cafm/shared/.env`.

## Later: the same steps, automatically

Once the GitHub runner is set up on the server:

- The runner runs as its own user, not root, with rights only to deploy: write to `/var/www/cafm/releases`, run `release.sh` and `rollback.sh`, and the one backup command.
- **Actions → Deploy → Run workflow** builds and checks the release (step 5), then runs `release.sh` on the server (step 7 and the backup in it). The Deploy workflow still connects over SSH today; it changes to run on the runner when the runner is set up.
- The workflow checks `/health` after the switch (part of step 13).
- **Actions → Deploy → rollback** does item 1 of "Going back".

What stays by hand: `.env` changes (step 4), the one-time Phase 1 data steps (8 to 12; later releases won't need them unless their notes say so), the mobile build (step 15), and restoring data (items 2 and 3 of "Going back").
