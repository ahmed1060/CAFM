# V2 server configuration

Server configuration for CAFM V2, kept as files so it is reviewed like code (P1-38, plan 1.I steps 2–5 in `docs/review/12-fix-plan-addendum.md`). Nobody applies the server files automatically: a person with access to the V2 server installs them and runs every check in "Verify". Releases go out through the Deploy workflow, and backups run on the server (P1-37, plan 1.I steps 1, 6 and 7).

Written for the V2 server as the deployment manual sets it up: AlmaLinux 9, nginx, PHP-FPM 8.3 on `/run/php-fpm/www.sock`, MySQL 8.0, Reverb on `127.0.0.1:8080`, SELinux enforcing, firewalld.

**Placeholders.** The files use `api.cafm.example`, `ws.cafm.example` and `app.cafm.example` for the API, websocket and web hosts, `cafm_v2` for the database and `/var/www/cafm/current` for the release directory. Replace them on the server when you install (commands below). Never commit real host names, IPs or passwords to this repository.

| Folder | What | Closes |
|---|---|---|
| `nginx/` | `api.conf` (PHP only through `index.php`), `ws.conf` (Reverb over `wss://`), `web.conf` (the web app, served from the same server), `00-default.conf` (unknown hosts and the bare IP get nothing), `cloudflare-realip.conf` (real client IPs) | PROD-02, PROD-05, PROD-06 |
| `firewall/` | `cloudflare-only.sh` (443 from Cloudflare only, SSH from admin IPs only, MySQL closed), the Cloudflare range lists, `sshd-keys-only.conf` | PROD-01, PROD-06 |
| `mysql/` | `cafm.cnf` (listen on 127.0.0.1 only), `users.sql` (least-privilege app user, separate admin user) | PROD-01 |
| `update-cloudflare-ips.sh` | Refreshes the range lists and `cloudflare-realip.conf` | PROD-05, PROD-06 |
| `release.sh`, `rollback.sh` | Run on the server by `.github/workflows/deploy.yml`: release directories, shared `.env` and storage, backup and migrations, atomic switch, Horizon and Reverb restarts; switch back | OPS-02, OPS-05, OPS-07, SEC-11 |
| `supervisor/` | Horizon (the only queue consumer) and Reverb under Supervisor | OPS-05, PROD-07 |
| `systemd/` | The Laravel scheduler every minute; the nightly backup and the monthly restore test | OPS-10, PROD-09 |
| `backup/` | `cafm-backup.sh` (encrypted database and uploads, off-server copies, retention, alerts), `cafm-restore-test.sh`, `backup.env.example` | PROD-09, OPS-02 |
| `tests/` | `release-test.sh`: release and rollback in a scratch directory (CI) | |

The app side is in the same task: `TrustProxies` trusts no forwarded headers unless `TRUSTED_PROXIES` is set, and never the forwarded host, port or prefix (`config/trustedproxy.php`, `tests/Feature/TrackB/TrustedProxiesTest.php`).

## Before you start (Cloudflare)

1. The API, websocket and web hosts are DNS records **proxied** through Cloudflare (orange cloud).
2. SSL/TLS mode is **Full (strict)**, and **Always Use HTTPS** is on. WebSockets are on (Network).
3. Create a **Cloudflare Origin Certificate** for those hosts (SSL/TLS → Origin Server). Save the certificate as `/etc/ssl/cloudflare/origin.pem` and the key as `/etc/ssl/cloudflare/origin.key` on the server:

   ```sh
   sudo mkdir -p /etc/ssl/cloudflare
   sudo chmod 600 /etc/ssl/cloudflare/origin.key
   sudo restorecon -Rv /etc/ssl/cloudflare
   ```

4. Open an SSH session to the server and keep it open until "Verify" is done.

## Install

Copy this `deploy/` folder to the server (for example to `~/deploy`), then:

**nginx**

```sh
cd ~/deploy/nginx
sed -i 's/api\.cafm\.example/<api-host>/; s/ws\.cafm\.example/<ws-host>/; s/app\.cafm\.example/<web-host>/' api.conf ws.conf web.conf
sudo cp 00-default.conf api.conf ws.conf web.conf cloudflare-realip.conf /etc/nginx/conf.d/
sudo setsebool -P httpd_can_network_connect 1  # lets nginx reach Reverb on 127.0.0.1:8080
sudo nginx -t && sudo systemctl reload nginx
```

If the release directory isn't `/var/www/cafm/current`, change `root` in `api.conf` and `web.conf` too. Remove any older server block that names the same hosts or the server's IP (`grep -rn server_name /etc/nginx/`).

**MySQL**

```sh
sudo cp ~/deploy/mysql/cafm.cnf /etc/my.cnf.d/cafm.cnf
sudo systemctl restart mysqld
```

Make a private copy of `users.sql`, put the database name and two new random passwords in it, run it, then delete the copy. Keep the passwords in the secrets vault; only `cafm_app` goes in the app's `.env`.

```sh
cp ~/deploy/mysql/users.sql /tmp/users.sql && chmod 600 /tmp/users.sql
nano /tmp/users.sql
sudo mysql < /tmp/users.sql && shred -u /tmp/users.sql
```

If phpMyAdmin is installed, remove it: `sudo dnf remove -y phpMyAdmin`.

**Firewall and SSH**

First check that your SSH key signs you in without a password (`ssh -o PasswordAuthentication=no <admin-user>@<server>` from your desk). Then:

```sh
sudo cp ~/deploy/firewall/sshd-keys-only.conf /etc/ssh/sshd_config.d/00-cafm-keys-only.conf
sudo sshd -t && sudo systemctl reload sshd
sudo ADMIN_IPS="<admin-ip-1> <admin-ip-2>" bash ~/deploy/firewall/cloudflare-only.sh
```

Open a **second** SSH session from an admin address before closing the first. If SSH listens on a port other than 22, change the `ssh` rule in the script first. To drop an admin address later, find its rule with `sudo firewall-cmd --zone=public --list-rich-rules` and remove it with `--remove-rich-rule` (and `--permanent`).

**App**

In the app's `.env`, set `TRUSTED_PROXIES=127.0.0.1` (the owner's choice, 2026-12-15). With these nginx files every request reaches PHP straight from nginx, carrying the client's own address, so this trusts nothing more; it only matters if a site on this machine ever proxies to the API. Never set it to `*`. Reverb must listen on `127.0.0.1` only (`REVERB_SERVER_HOST=127.0.0.1`, `REVERB_SERVER_PORT=8080`).

## Verify

Run every check and record the results under the stage's "Dev-server test results" in the Phase 1 log. `<server-ip>` is the server's public address.

| # | Check | Command | Expected |
|---|---|---|---|
| 1 | nginx config | `sudo nginx -t` | `syntax is ok` and `test is successful` |
| 2 | PHP only through `index.php` (PROD-02) | On the server: `echo '<?php echo "ran";' \| sudo tee /var/www/cafm/current/Website/Backend/public/storage/probe.php`, then from your desk `curl -s -o /dev/null -w '%{http_code}\n' https://<api-host>/storage/probe.php`, then `sudo rm /var/www/cafm/current/Website/Backend/public/storage/probe.php` | `404`, and the word `ran` never appears |
| 3 | The API still works through `index.php` | `curl -s -o /dev/null -w '%{http_code}\n' -H 'Accept: application/json' https://<api-host>/api/v1/departments` | `401` (signed out), not `404` or `502` |
| 4 | No phpMyAdmin (PROD-01) | `curl -s -o /dev/null -w '%{http_code}\n' https://<api-host>/phpMyAdmin/` and the same for `/phpmyadmin/` | `404` |
| 5 | MySQL on loopback only (PROD-01) | `sudo ss -ltnp \| grep -E ':3306\|:33060'` | Only `127.0.0.1:3306` and `127.0.0.1:33060` |
| 6 | MySQL closed from outside (PROD-01) | From your desk: `nc -vz -w 5 <server-ip> 3306` | Times out or is refused |
| 7 | App user can't leave its database (PROD-01) | `mysql -u cafm_app -p -e "SHOW GRANTS"` | Only `USAGE ON *.*` and the listed privileges on `cafm_v2`.*; no `FILE`, no `GRANT OPTION` |
| 8 | Real client IP in nginx (PROD-05) | Open `https://<web-host>/cdn-cgi/trace` in your browser and note `ip=`. Load any app page, then `sudo tail -n 5 /var/log/nginx/access.log` | The first field is your own IP, not a Cloudflare address |
| 9 | Real client IP in the app (PROD-05) | Sign in on the web app, then open System Logs | Your sign-in shows your own IP |
| 10 | Rate limits per user IP (PROD-05, SEC-14) | From your desk, 70 signed-out requests in a minute: `for i in $(seq 70); do curl -s -o /dev/null -w '%{http_code}\n' -H 'Accept: application/json' https://<api-host>/api/v1/departments; done \| sort \| uniq -c`. Straight after, run check 3 from another network (a phone hotspot) | Your desk gets `429` after the guest limit (`API_RATE_LIMIT_GUEST_PER_MINUTE`, 60 by default); the other network still gets `401` |
| 11 | Bare IP gets nothing (PROD-06) | From your desk: `curl -vk https://<server-ip>/` and `curl -v http://<server-ip>/` | Both fail (connection refused or timed out: the firewall admits only Cloudflare) |
| 12 | Unknown host name gets nothing (PROD-06) | On the server: `curl -vk --resolve other.example:443:127.0.0.1 https://other.example/` | The TLS handshake is refused |
| 13 | API through Cloudflare (PROD-06) | Sign in on the web app and the mobile app | Both work |
| 14 | Websockets over `wss://` (PROD-06) | In the web app, open the browser's developer tools → Network → WS, then trigger a notification (for example assign a work order to another test user) | A `wss://<ws-host>/app/...` connection with status 101, and the notification arrives |
| 15 | Firewall rules (PROD-06) | `sudo firewall-cmd --zone=public --list-all` | No `http`, `https`, `ssh` or `mysql` service; rich rules for `cloudflare4`/`cloudflare6` on 443 and SSH for the admin addresses only |
| 16 | SSH by key only (PROD-06) | `sudo sshd -T \| grep -E 'passwordauthentication\|kbdinteractiveauthentication\|permitrootlogin'`, then from your desk `ssh -o PubkeyAuthentication=no <admin-user>@<server-ip>` | `no`, `no`, `prohibit-password`; the password attempt is refused |

## When Cloudflare's ranges change

Cloudflare publishes its ranges at https://www.cloudflare.com/ips/. From a clone of this repository:

```sh
bash deploy/update-cloudflare-ips.sh
git diff deploy/
```

Commit the change. On the server, copy the new `cloudflare-realip.conf` to `/etc/nginx/conf.d/`, run `sudo nginx -t && sudo systemctl reload nginx`, and run `cloudflare-only.sh` again with the same `ADMIN_IPS` (it replaces the range lists and keeps the rules).

## Deploys

### Server, once

As root. `deploy` is the deploy user (its own SSH key, used only by the workflow; no password, no shell sudo).

```sh
useradd -m -G nginx deploy
install -d -o deploy -g nginx -m 2750 /var/www/cafm /var/www/cafm/releases /var/www/cafm/incoming
install -d -o deploy -g nginx -m 2750 /var/www/cafm/shared
install -d -o nginx -g nginx -m 2770 /var/www/cafm/shared/storage /var/log/cafm
semanage fcontext -a -t httpd_sys_content_t '/var/www/cafm(/.*)?'
semanage fcontext -a -t httpd_sys_rw_content_t '/var/www/cafm/shared/storage(/.*)?'
restorecon -Rv /var/www/cafm
```

- `shared/storage`: copy the folder structure of `Website/Backend/storage` (`app/public`, `app/private`, `framework/cache`, `framework/sessions`, `framework/views`, `logs`), owned by `nginx:nginx`, mode `2770`. When V1 data moves over, its uploads go to `shared/storage/app` (scan them first, plan 1.I step 2).
- `shared/.env`: the app's settings (from `Website/Backend/.env.example`), `deploy:nginx`, mode `0640`. `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `TRUSTED_PROXIES=127.0.0.1`, the `cafm_app` database user. Keep a copy in the secrets vault.
- The deploy user may run exactly two commands as root: the pre-deploy backup, and the TERM signal that restarts Horizon. `visudo -f /etc/sudoers.d/cafm-deploy`:

  ```text
  deploy ALL=(root) NOPASSWD: /usr/local/sbin/cafm-backup --pre-deploy
  deploy ALL=(root) NOPASSWD: /usr/bin/supervisorctl signal TERM cafm-horizon
  ```

  Use the path that `command -v supervisorctl` prints. Horizon runs as `nginx`, so the deploy user can't signal it itself: `horizon:terminate` then fails with `Failed to kill process: ... (Operation not permitted)` and the workers keep the old code. With the rule, `release.sh` and `rollback.sh` send the TERM through Supervisor; Horizon finishes its running jobs and stops, and Supervisor starts it again from `current`. Without it they fall back to `horizon:terminate` and the deploy log shows the warning "Horizon not restarted".

- Supervisor runs Horizon and Reverb from `current`, systemd runs the scheduler (see "Processes" below).

### GitHub, once per environment

In the repository: Settings → Environments → `development` and `production`. Give `production` **required reviewers**, so every production run waits for an approval, and limit it to the `production` branch.

| Kind | Name | Value |
|---|---|---|
| Secret | `DEPLOY_SSH_KEY` | The deploy user's private key (`ssh-keygen -t ed25519 -f cafm-deploy -N ''`; the `.pub` goes in `/home/deploy/.ssh/authorized_keys`) |
| Secret | `DEPLOY_KNOWN_HOSTS` | The server's host key line. Get it with `ssh-keyscan -t ed25519 <server>` and compare its fingerprint (`ssh-keygen -lf -`) with `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub` run on the server itself. The workflow never scans: a server with another key is refused |
| Variable | `DEPLOY_HOST`, `DEPLOY_USER` | The server's address (as SSH reaches it) and `deploy` |
| Variable | `DEPLOY_PORT`, `DEPLOY_PATH` | Only if not `22` and `/var/www/cafm` |
| Variable | `VITE_BASE_URL`, `VITE_LICENSE_KEY` | The web app's build settings for that environment |
| Variable | `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST` | The websocket key (`REVERB_APP_KEY` in the server's `.env`) and host. Without a host the web app connects to the server it was loaded from; a build never reaches another server |
| Variable | `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME` | Only for an internal server without TLS: `80` and `http`. Leave unset behind Cloudflare (443, https) |
| Variable | `HEALTH_URLS` | URLs that must answer 200 after a deploy, for example the web app's address and the API's `https://<api-host>/health` |

The firewall admits SSH only from the admin addresses (`firewall/cloudflare-only.sh`). GitHub's runners aren't among them: either add the addresses the workflow uses, or run the workflow on a self-hosted runner inside the company network.

### A deploy

Actions → **Deploy** → Run workflow: the branch, the environment, `deploy`, and **maintenance** only when the release has a migration the live code can't work with (a dropped or renamed column, for example). The workflow:

1. runs the full CI (the same checks as a pull request);
2. builds the backend with production dependencies and the web app with the environment's variables;
3. uploads one archive and runs `deploy/release.sh` on the server, which links `shared/.env` and `shared/storage`, builds Laravel's caches, and **when migrations are pending** takes a database backup (`cafm-backup --pre-deploy`), enters maintenance mode if asked, and runs `migrate --force --isolated`;
4. switches `current` to the new release in one step, leaves maintenance mode, runs `horizon:terminate` and `reverb:restart` (Supervisor starts both again from the new release), and keeps the newest 5 releases;
5. checks `HEALTH_URLS`.

If a step before the switch fails, the live release is unchanged. A failed migration can leave the database half-migrated: restore the pre-deploy backup (below).

### Rollback

Actions → Deploy → the environment, **rollback**. It switches `current` back to the release deployed before the live one, rebuilds its caches and restarts Horizon and Reverb. By hand on the server: `bash /var/www/cafm/current/deploy/rollback.sh [<release-id>]` (`ls /var/www/cafm/releases`, history in `/var/www/cafm/releases.log`).

Code only: if the newer release changed the schema in a way the older code can't read, also restore the database from the `predeploy/` backup taken just before it (as in "Restore by hand" below).

### Automatic deploys (development)

The server holds a database for each version, one selected at a time: [DEVELOPMENT-DATABASES.md](DEVELOPMENT-DATABASES.md). A release of the version that isn't selected is refused.

A push to `dev` that changes deployable files runs the Deploy workflow into the `development` environment by itself (owner and Arafa, 20 Dec 2026). The development server is on the company network, out of reach of GitHub's runners, so that job runs on a **self-hosted runner installed on the server as the `deploy` user**, with the labels `self-hosted` and `cafm-dev`. It builds the release with the server's PHP 8.3, Composer and the deploy user's Node (`~/.local/node24`), unpacks it into `releases/` and runs `release.sh` locally: no SSH, no inbound port. Rollback for `development` runs there too. Production stays manual, over SSH, with required reviewers.

Install the runner once, on the server, as the `deploy` user. The registration token comes from the repository's Settings → Actions → Runners → New self-hosted runner (an admin's, valid one hour; never commit it):

```sh
sudo install -d -o deploy -g deploy /opt/actions-runner
cd /opt/actions-runner
# Download the Linux x64 runner named on that page, check its SHA-256 as the page shows, then:
sudo -u deploy tar -xzf actions-runner-linux-x64-<version>.tar.gz
sudo ./bin/installdependencies.sh
sudo -u deploy ./config.sh --url https://github.com/<owner>/<repo> --token <registration-token> \
    --name <server-name> --labels cafm-dev --work _work --unattended
# SELinux: systemd may only start the runner from files labelled bin_t.
sudo semanage fcontext -a -t bin_t '/opt/actions-runner/runsvc\.sh'
sudo semanage fcontext -a -t bin_t '/opt/actions-runner/bin(/.*)?'
sudo restorecon -R /opt/actions-runner
sudo ./svc.sh install deploy && sudo ./svc.sh start
```

The `development` environment needs no SSH secrets. Its variables: `VITE_BASE_URL` (the server's web address), `VITE_REVERB_APP_KEY` (`REVERB_APP_KEY` from `shared/.env`), `VITE_REVERB_HOST` (the server's host or IP), `VITE_REVERB_PORT=80` and `VITE_REVERB_SCHEME=http` (no TLS on the internal server), `HEALTH_URLS` (`http://<host>/health http://<host>/login`). Allow `dev` in the development environment for the cutover. Retire the old branch allowances after the first `dev` deployment passes.

## Processes

```sh
sudo cp ~/deploy/supervisor/cafm-horizon.ini ~/deploy/supervisor/cafm-reverb.ini /etc/supervisord.d/
sudo supervisorctl reread && sudo supervisorctl update
sudo cp ~/deploy/systemd/cafm-scheduler.service ~/deploy/systemd/cafm-scheduler.timer /etc/systemd/system/
sudo systemctl daemon-reload && sudo systemctl enable --now cafm-scheduler.timer
```

Horizon is the only queue consumer: remove any older `queue:work` program. Check the deploy's restart right as the deploy user: `sudo -u deploy sudo -n supervisorctl signal TERM cafm-horizon` (Horizon restarts: `supervisorctl status cafm-horizon` shows an uptime of a few seconds) and `sudo -u deploy sudo -n supervisorctl stop cafm-horizon` (refused: the rule allows the signal only). Its `default` and `exports` supervisors are in `config/horizon.php` (Track A). Check: `sudo supervisorctl status` shows both programs `RUNNING`; `systemctl list-timers cafm-scheduler.timer` shows the next run within a minute; `journalctl -u cafm-scheduler -n 20` shows `schedule:run` finishing.

## Backups

Nightly: the database (`mysqldump --single-transaction --routines --triggers`) and the uploads (`shared/storage/app`), each compressed and encrypted, checked by decrypting again, and copied **off the server** with rclone. Kept: 7 daily, 4 weekly, 12 monthly, and the last 10 pre-deploy dumps. A failure or a suspiciously small dump posts to `ALERT_URL`; a good run pings `HEALTHCHECK_URL`, so a missing run is noticed too. Monthly, the newest backup is restored into a scratch database and compared with the live one. `.env` isn't in the backups: it lives in the secrets vault.

### Install

```sh
sudo dnf install -y rclone
sudo install -m 0750 ~/deploy/backup/cafm-backup.sh /usr/local/sbin/cafm-backup
sudo install -m 0750 ~/deploy/backup/cafm-restore-test.sh /usr/local/sbin/cafm-restore-test
sudo install -d -m 0700 /etc/cafm /var/backups/cafm
sudo install -m 0600 ~/deploy/backup/backup.env.example /etc/cafm/backup.env     # then fill it in
sudo sh -c 'umask 077; openssl rand -base64 48 > /etc/cafm/backup.pass'          # copy it to the vault
sudo rclone config                                                                # the off-server remote
sudo cp ~/deploy/systemd/cafm-backup.* ~/deploy/systemd/cafm-restore-test.* /etc/systemd/system/
sudo systemctl daemon-reload && sudo systemctl enable --now cafm-backup.timer cafm-restore-test.timer
```

`/etc/cafm/backup.my.cnf` holds the `cafm_admin` user (see `backup.env.example`). If the off-server storage supports it, give the remote's key write access without delete, or turn on object versioning or lock, so someone who gets into the server can't wipe the copies.

### Check

| Check | Command | Expected |
|---|---|---|
| A backup runs | `sudo systemctl start cafm-backup && journalctl -u cafm-backup -n 20` | `nightly backup ... done (daily ...)` |
| Copies are off the server | `sudo rclone lsl cafm-offsite:cafm-backups/daily` | Today's `cafm-db-*` and `cafm-files-*` |
| They are encrypted | `sudo head -c 64 /var/backups/cafm/cafm-db-*.gpg \| xxd \| head -2` | Binary, no SQL text |
| A restore works | `sudo systemctl start cafm-restore-test && journalctl -u cafm-restore-test -n 20` | `restored: N tables, ...` with N equal to the live database's |
| Alerts reach you | Set `MIN_DB_BYTES` very high in `/etc/cafm/backup.env`, run a backup, then set it back | An alert arrives at `ALERT_URL` |
| Timers are on | `systemctl list-timers 'cafm-*'` | The backup tonight, the restore test on the 1st |

### Restore by hand

```sh
sudo rclone copy cafm-offsite:cafm-backups/predeploy/<file>.sql.gz.gpg /tmp/        # or daily/
sudo gpg --batch --pinentry-mode loopback --passphrase-file /etc/cafm/backup.pass -d /tmp/<file>.sql.gz.gpg | gunzip > /tmp/restore.sql
```

Then, with writes and workers paused (`php artisan down`, `sudo supervisorctl stop cafm-horizon`), load `/tmp/restore.sql` into the app's database with the `cafm_admin` user, bring the app back up, and delete `/tmp/restore.sql`. Uploads: decrypt a `cafm-files-*` archive the same way and extract it into a staging folder before replacing `shared/storage/app`.
