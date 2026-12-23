# Running the backend locally (Windows, no VM)

The V7 work runs on each developer's own machine, not on the test VM (owner, 2026-12-09). This is how Moez's machine is set up; Arafa can copy it or use his own PHP 8.3 + MySQL 8.0.

## Tools (portable, nothing installed system-wide)

| Tool | Version | Why this version |
|---|---|---|
| PHP (NTS x64) | 8.3.x | `composer.json` asks for `^8.3` since P1-41, and the V2 server runs 8.3 (`docs/v2/RELEASE-MANUAL.md`). On 8.2, `composer install` stops at the platform check; don't skip it with `--ignore-platform-req` (updated 2026-12-23) |
| Composer | 2.x | |
| MySQL Community (zip, no installer) | 8.0.46 | Same as the live database server. The migrations are MySQL-only (SQLite does not work) |

`php.ini`: start from `php.ini-development` and enable `curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, mysqli, zip, sodium, sockets`. Add **imagick** (the PECL Windows build for PHP 8.3 NTS x64 from downloads.php.net, the one whose name has `8.3-nts`; the 8.2 build doesn't load on 8.3: `php_imagick.dll` into `ext`, the other DLLs next to `php.exe`, then `extension=imagick`): creating an asset renders its QR code through it. Point `sys_temp_dir`, `upload_tmp_dir` and `session.save_path` at a folder of your choice. Set `max_execution_time = 600`: with `QUEUE_CONNECTION=sync` an Excel import runs inside the upload request, and a few hundred assets (each renders its QR code) pass the default 30 seconds (S6, 2026-12-13).

MySQL `my.ini` (example): `port=3307`, `bind-address=127.0.0.1`, `mysqlx=OFF`, `character-set-server=utf8mb4`, `collation-server=utf8mb4_unicode_ci`, `default-time-zone='+02:00'`. Initialise once with `mysqld --defaults-file=my.ini --initialize-insecure` (root without a password, local only), then start it with `mysqld --defaults-file=my.ini --console`. Create two databases: `tameer_v7` (development) and `tameer_test` (tests, the name `phpunit.xml` uses).

## Backend, first time

```
cd Website/Backend
composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix
```

`pcntl` and `posix` don't exist on Windows; only Horizon needs them, and Horizon doesn't run locally.

**Horizon files (BE-01).** `config/app.php` registers `App\Providers\HorizonServiceProvider`, but the file is gitignored, so a fresh checkout can't boot. Locally, copy the package's own stubs (both paths stay gitignored, nothing is committed):

```
copy vendor\laravel\horizon\stubs\HorizonServiceProvider.stub app\Providers\HorizonServiceProvider.php
copy vendor\laravel\horizon\config\horizon.php config\horizon.php
```

`.env`: copy `.env.example`, then set `DB_PORT=3307`, `DB_DATABASE=tameer_v7`, `BROADCAST_CONNECTION=log`, `BROADCAST_DRIVER=log` (no Reverb needed), `QUEUE_CONNECTION=sync`. Then:

```
php artisan key:generate
php artisan migrate:fresh
```

All migrations run from an empty database (checked 2026-12-09 on MySQL 8.0.46).

## Tests

`phpunit.xml` uses the database `tameer_test` on port 3306. With MySQL on another port, set only the port (environment variables win over `phpunit.xml`). **Never set `DB_DATABASE` as an environment variable** (`AGENTS.md`): the tests wipe their database on every run.

```
set DB_PORT=3307
php vendor/bin/phpunit
```

**`DevSeedingTest` when it runs first.** If a run's first database test is in `DevSeedingTest`, one of its cases fails with an empty console output ("0 is identical to 1" or "'' contains production"). The test database is migrated through Laravel's console mock in that first test, and the mock then catches the output that the test reads. It isn't a bug in the app: the case passes in a full run that starts with another test (checked 2026-12-23 on PHP 8.3.6, MySQL 8.0.46: full suite 637 passed; the file alone fails). Run the full suite, or run another database test before it.

**Baseline before any V7 change** (branch `v7-industrial` at its first commit): see `docs/v7/test-baseline.md`. A V7 change must not add a failure to that list.
