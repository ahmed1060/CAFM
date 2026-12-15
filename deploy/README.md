# V2 server configuration

Server configuration for CAFM V2, kept as files so it is reviewed like code (P1-38, plan 1.I steps 2–5 in `docs/review/12-fix-plan-addendum.md`). Nobody applies it automatically: a person with access to the V2 server installs it and runs every check in "Verify". The deploy pipeline and backups are P1-37.

Written for the V2 server as the deployment manual sets it up: AlmaLinux 9, nginx, PHP-FPM 8.2 on `/run/php-fpm/www.sock`, MySQL 8.0, Reverb on `127.0.0.1:8080`, SELinux enforcing, firewalld.

**Placeholders.** The files use `api.cafm.example`, `ws.cafm.example` and `app.cafm.example` for the API, websocket and web hosts, `cafm_v2` for the database and `/var/www/cafm/current` for the release directory. Replace them on the server when you install (commands below). Never commit real host names, IPs or passwords to this repository.

| Folder | What | Closes |
|---|---|---|
| `nginx/` | `api.conf` (PHP only through `index.php`), `ws.conf` (Reverb over `wss://`), `web.conf` (the web app, served from the same server), `00-default.conf` (unknown hosts and the bare IP get nothing), `cloudflare-realip.conf` (real client IPs) | PROD-02, PROD-05, PROD-06 |
| `firewall/` | `cloudflare-only.sh` (443 from Cloudflare only, SSH from admin IPs only, MySQL closed), the Cloudflare range lists, `sshd-keys-only.conf` | PROD-01, PROD-06 |
| `mysql/` | `cafm.cnf` (listen on 127.0.0.1 only), `users.sql` (least-privilege app user, separate admin user) | PROD-01 |
| `update-cloudflare-ips.sh` | Refreshes the range lists and `cloudflare-realip.conf` | PROD-05, PROD-06 |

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
