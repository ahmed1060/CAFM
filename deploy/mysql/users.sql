-- Database users for the V2 server (plan 1.I step 3, PROD-01).
--
-- cafm_app:   the user in the app's .env (DB_USERNAME). Its own database only, enough to run
--             the app and its migrations. No GRANT OPTION, no FILE, no other database.
-- cafm_admin: maintenance by a person (backups, restores, checks) through an SSH tunnel.
--             Never in .env.
--
-- Both connect from the server itself only ('localhost' and '127.0.0.1').
--
-- Before running, replace:
--   cafm_v2           the app's database name (DB_DATABASE)
--   <app-password>    a new random password for cafm_app (keep it in the secrets vault)
--   <admin-password>  a new random password for cafm_admin (keep it in the secrets vault)
-- Run as MySQL's root on the server:  sudo mysql < users.sql
-- Never commit the file with real passwords.

CREATE DATABASE IF NOT EXISTS cafm_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'cafm_app'@'localhost' IDENTIFIED BY '<app-password>';
CREATE USER IF NOT EXISTS 'cafm_app'@'127.0.0.1' IDENTIFIED BY '<app-password>';

GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES
   ON cafm_v2.* TO 'cafm_app'@'localhost', 'cafm_app'@'127.0.0.1';

CREATE USER IF NOT EXISTS 'cafm_admin'@'localhost' IDENTIFIED BY '<admin-password>';
CREATE USER IF NOT EXISTS 'cafm_admin'@'127.0.0.1' IDENTIFIED BY '<admin-password>';

-- Everything on the app's database, plus PROCESS, which mysqldump needs on MySQL 8.
-- Still no FILE, no GRANT OPTION and no other database.
GRANT ALL PRIVILEGES ON cafm_v2.* TO 'cafm_admin'@'localhost', 'cafm_admin'@'127.0.0.1';
GRANT PROCESS ON *.* TO 'cafm_admin'@'localhost', 'cafm_admin'@'127.0.0.1';

-- The scratch database of the monthly restore test (deploy/backup/cafm-restore-test.sh),
-- created and dropped by it.
GRANT ALL PRIVILEGES ON cafm_restore_test.* TO 'cafm_admin'@'localhost', 'cafm_admin'@'127.0.0.1';

FLUSH PRIVILEGES;
