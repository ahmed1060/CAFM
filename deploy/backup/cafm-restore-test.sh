#!/usr/bin/env bash
# Monthly restore test (P1-37, PROD-09): takes the newest off-server database backup, decrypts it,
# loads it into a scratch database and compares it with the live one. Alerts if any step fails.
# Installed as /usr/local/sbin/cafm-restore-test (root:root 0750), run by cafm-restore-test.timer.
# Same settings file as cafm-backup.
set -Eeuo pipefail
umask 0077

CONFIG="${CAFM_BACKUP_CONFIG:-/etc/cafm/backup.env}"
# shellcheck source=/dev/null
. "$CONFIG"

: "${DB_NAME:?}" "${MYSQL_DEFAULTS_FILE:?}" "${PASSPHRASE_FILE:?}" "${RCLONE_REMOTE:?}"
SCRATCH_DB="${RESTORE_TEST_DB:-cafm_restore_test}"
host="$(hostname -s)"
work="$(mktemp -d)"

alert() {
    echo "cafm-restore-test: $*" >&2
    logger -t cafm-restore-test -p user.err -- "$*" || true
    if [ -n "${ALERT_URL:-}" ]; then
        curl -fsS -m 15 -X POST -H 'Content-Type: text/plain' --data "CAFM restore test on $host: $*" "$ALERT_URL" > /dev/null || true
    fi
}
mysql_() { mysql --defaults-extra-file="$MYSQL_DEFAULTS_FILE" --batch --skip-column-names "$@"; }
cleanup() {
    mysql_ -e "DROP DATABASE IF EXISTS \`$SCRATCH_DB\`" || true
    rm -rf "$work"
}
trap 'alert "failed at line $LINENO (exit $?)"' ERR
trap cleanup EXIT

latest="$(rclone lsf --files-only "$RCLONE_REMOTE/daily" | { grep '^cafm-db-' || true; } | sort | tail -n 1)"
if [ -z "$latest" ]; then
    alert "no database backup found in $RCLONE_REMOTE/daily"
    exit 1
fi

rclone copyto --quiet "$RCLONE_REMOTE/daily/$latest" "$work/$latest"

mysql_ -e "DROP DATABASE IF EXISTS \`$SCRATCH_DB\`; CREATE DATABASE \`$SCRATCH_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
gpg --batch --quiet --pinentry-mode loopback --passphrase-file "$PASSPHRASE_FILE" --decrypt "$work/$latest" \
    | gunzip | mysql_ "$SCRATCH_DB"

count_tables() {
    mysql_ -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$1'"
}
live_tables="$(count_tables "$DB_NAME")"
restored_tables="$(count_tables "$SCRATCH_DB")"
restored_users="$(mysql_ "$SCRATCH_DB" -e 'SELECT COUNT(*) FROM users')"
restored_migrations="$(mysql_ "$SCRATCH_DB" -e 'SELECT COUNT(*) FROM migrations')"

if [ "$restored_tables" -ne "$live_tables" ] || [ "$restored_users" -lt 1 ] || [ "$restored_migrations" -lt 1 ]; then
    alert "restored $latest has $restored_tables tables (live: $live_tables), $restored_users users, $restored_migrations migrations"
    exit 1
fi

if [ -n "${HEALTHCHECK_RESTORE_URL:-}" ]; then
    curl -fsS -m 15 "$HEALTHCHECK_RESTORE_URL" > /dev/null || true
fi
echo "cafm-restore-test: $latest restored: $restored_tables tables, $restored_users users, $restored_migrations migrations"
