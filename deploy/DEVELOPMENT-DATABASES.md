# A database for each version on the development server (A5)

The development address serves one version at a time. Each version has a **profile**: its database, uploads, Redis names and backup settings. One command changes all of them together, and the release scripts refuse to put a version on the other one's database.

**When:** nothing here is done yet, and nothing has to be. The development server stays on Facility until the general features are finished (decision P15). Then Moez or Arafa prepares the profiles, switches once, and tries Industrial. Merging these files changes nothing on the server: without profiles it counts as a Facility server.

**What Industrial starts with:** a **copy** of the Facility database and uploads, never an empty database. The trial accounts and data are there from the first minute, and the upgrade is tried on real rows. An empty database would also stop the first release: the backup before a migration refuses a dump under 100 KB, and an empty schema is about 14 KB.

## How the versions are kept apart

| Where | What it says |
|---|---|
| `deploy/version` in the code | `facility` on `facility-version`, `industrial` on `facility-industrial`. CI fails when it doesn't match the code |
| `shared/version` on the server | Which version's database is selected. No file means `facility` |
| `release.sh`, `rollback.sh` | Stop before changing anything when the two differ |
| `release.sh` | The first release after a change of version enters maintenance mode by itself, so an automatic deploy from `dev` is safe. It never prunes the last live release of the other version |

A server that only ever runs Industrial, such as a live one, needs one line: `echo industrial > <root>/shared/version`.

## Prepare the profiles (once)

`<root>` is the deployment root (`/var/www/cafm` unless the server says otherwise). Book a maintenance window, and check that no Deploy, rollback or Android run is in progress.

1. Back up: `sudo cafm-backup`, and check that it ends with `done`.
2. Pause what `cafm-switch-profile` pauses: the `cafm-scheduler`, `cafm-backup` and `cafm-restore-test` timers, Supervisor's `cafm-horizon` and `cafm-reverb`, and `php-fpm`.
3. Create the Industrial database and its own app account from [the MySQL template](mysql/users.sql): a new database name, a new account and a new password, with rights on that database only. Give the backup account (`cafm_admin`) rights on it too.
4. Copy Facility into it. The names are placeholders, and the account is the backup one:

   ```sh
   sudo mysqldump --defaults-extra-file=/etc/cafm/backup.my.cnf --single-transaction --routines --triggers --no-tablespaces --set-gtid-purged=OFF <facility-db> > /root/facility-copy.sql
   sudo mysql --defaults-extra-file=/etc/cafm/backup.my.cnf <industrial-db> < /root/facility-copy.sql
   ```

   Compare the number of tables, users and work orders in both, then delete the dump.
5. Build this layout. Everything under `/etc/cafm` belongs to root and only root writes there. The deploy and web users must be able to pass through the folders and read each `.env` (`root:nginx`, `0640`); `backup.env` stays `0600`.

   ```text
   /etc/cafm/development-profiles/
     .cafm-development-profiles            (empty)
     active -> profiles/facility
     profiles/<facility|industrial>/
       .env
       backup.env
       version                             (one word: facility or industrial)
       storage -> <root>/shared/storage-<facility|industrial>
   <root>/shared/
     .env    -> /etc/cafm/development-profiles/active/.env
     storage -> /etc/cafm/development-profiles/active/storage
     version -> /etc/cafm/development-profiles/active/version
     storage-facility/                     (today's shared/storage, moved)
     storage-industrial/                   (a copy of it, with owners and modes: cp -a)
   /etc/cafm/backup.env -> development-profiles/active/backup.env
   ```

   Keep a protected copy of today's `.env` and `backup.env` until the switch has been tried. With SELinux, give both storage folders the writable label from [the runbook](README.md#deploys) and run `restorecon`.
6. **Industrial's `.env`** is Facility's with these changed: `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and its own `REDIS_PREFIX`, `CACHE_PREFIX`, `HORIZON_PREFIX` and `SESSION_COOKIE`. **Keep the same `APP_KEY`**, or what is encrypted in the copy can't be read. Facility's names stay as they are.
7. **Industrial's `backup.env`**: `DB_NAME`, `APP_STORAGE` as the real path (`<root>/shared/storage-industrial/app`), and its own `BACKUP_DIR` and `RCLONE_REMOTE` folders. The nightly backup copies the selected profile only; the switch backs up the one it leaves.
8. Install the command from a checked copy of the repository, not from a release folder (the deploy user can write there): `sudo install -m 0750 deploy/switch-development-profile.sh /usr/local/sbin/cafm-switch-profile`.
9. Start what step 2 paused. Facility must work as before: `/health`, and a sign-in.

## Switch

Say so first: the address stops for a few minutes, and whoever is testing loses their place. With a root other than `/var/www/cafm`, write `sudo env CAFM_ROOT=<root> cafm-switch-profile ...`.

| From, to | Command |
|---|---|
| Facility to Industrial, the first time | `sudo cafm-switch-profile industrial --before-first-release`, then the merge into `dev` below |
| Back to Facility | `sudo cafm-switch-profile facility <release-id>` |
| To Industrial again | `sudo cafm-switch-profile industrial <release-id>` |

`<root>/releases.log` has the release ids. The command checks that the release fits the profile, pauses the timers, workers and PHP, backs up the profile it leaves, selects the other one with its release, rebuilds the caches, checks that the app reaches the database the backups copy, and starts what was running. If a step fails, it goes back to where it was and starts everything again.

**The first Industrial release:**

1. `sudo cafm-switch-profile industrial --before-first-release`. The Facility release now runs on Industrial's copy. Add a record, and check later that Facility doesn't have it.
2. Merge `facility-industrial` into `dev` (a yes from Moez or Arafa). The deploy takes the backup, enters maintenance mode, migrates and switches by itself.
3. Check `/health`, a sign-in for every role, and the machines, spare parts and running-hours screens. Publish the app from `dev` if it changed.
4. Go back to Facility and to Industrial once. Each must still have its own records. Write the date and the result in the Phase 1 log, with no account names or addresses.

## After going back to Facility

`dev` still holds the Industrial code, because a merge adds and never takes away. The server refuses that code while Facility is selected, so nothing breaks, but Facility can't be deployed from `dev` either. To carry on with Facility, make `dev` equal to `facility-version` by a pull request that brings back its files:

```sh
git switch -c dev-back-to-facility origin/dev
git restore --source=origin/facility-version --staged --worktree .
git commit -m "dev: back to the Facility version"
```

The next merge of `facility-industrial` into `dev` then needs the same with `--source=origin/facility-industrial`: Git counts its commits as already merged, and would leave most of them out. That is the reason to switch once and stay.

The mobile app has one name and one update address for both versions, so each switch may need a new build from `dev`.
