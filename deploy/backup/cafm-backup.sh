#!/usr/bin/env bash
# Encrypted backups of the V2 database and uploads, copied off the server (P1-37, PROD-09, OPS-02).
# Installed as /usr/local/sbin/cafm-backup (root:root 0750), run by root:
#
#   cafm-backup               nightly (cafm-backup.timer): database + uploads -> daily/, and
#                             weekly/ on Sundays, monthly/ on the 1st
#   cafm-backup --pre-deploy  database only -> predeploy/ (release.sh runs it before migrations)
#
# Settings: /etc/cafm/backup.env (deploy/backup/backup.env.example). Each file is gzip-compressed
# and encrypted (gpg, AES256, passphrase in PASSPHRASE_FILE, a copy kept in the secrets vault),
# checked by decrypting it again, copied to RCLONE_REMOTE, and old copies are pruned
# (KEEP_DAILY / KEEP_WEEKLY / KEEP_MONTHLY / KEEP_PREDEPLOY). A failure, or a database dump
# smaller than MIN_DB_BYTES, posts an alert to ALERT_URL; success pings HEALTHCHECK_URL, so a
# backup that never ran is noticed too.
set -Eeuo pipefail
umask 0077

CONFIG="${CAFM_BACKUP_CONFIG:-/etc/cafm/backup.env}"
# shellcheck source=/dev/null
. "$CONFIG"

: "${DB_NAME:?}" "${MYSQL_DEFAULTS_FILE:?}" "${APP_STORAGE:?}" "${BACKUP_DIR:?}" "${PASSPHRASE_FILE:?}" "${RCLONE_REMOTE:?}"
MIN_DB_BYTES="${MIN_DB_BYTES:-100000}"
KEEP_DAILY="${KEEP_DAILY:-7}"
KEEP_WEEKLY="${KEEP_WEEKLY:-4}"
KEEP_MONTHLY="${KEEP_MONTHLY:-12}"
KEEP_PREDEPLOY="${KEEP_PREDEPLOY:-10}"
KEEP_LOCAL="${KEEP_LOCAL:-2}"

mode=nightly
[ "${1:-}" = "--pre-deploy" ] && mode=predeploy

stamp="$(date -u +%Y%m%dT%H%M%SZ)"
host="$(hostname -s)"

alert() {
    echo "cafm-backup: $*" >&2
    logger -t cafm-backup -p user.err -- "$*" || true
    if [ -n "${ALERT_URL:-}" ]; then
        curl -fsS -m 15 -X POST -H 'Content-Type: text/plain' --data "CAFM backup on $host ($mode): $*" "$ALERT_URL" > /dev/null || true
    fi
}
trap 'alert "failed at line $LINENO (exit $?)"' ERR

encrypt() {
    gpg --batch --yes --quiet --pinentry-mode loopback --passphrase-file "$PASSPHRASE_FILE" \
        --symmetric --cipher-algo AES256 --output "$1"
}

decrypt() {
    gpg --batch --quiet --pinentry-mode loopback --passphrase-file "$PASSPHRASE_FILE" --decrypt "$1"
}

mkdir -p "$BACKUP_DIR"

db="$BACKUP_DIR/cafm-db-$stamp.sql.gz.gpg"
mysqldump --defaults-extra-file="$MYSQL_DEFAULTS_FILE" --single-transaction --quick \
    --routines --triggers --events --no-tablespaces --set-gtid-purged=OFF "$DB_NAME" \
    | gzip -6 | encrypt "$db"

size="$(stat -c %s "$db")"
if [ "$size" -lt "$MIN_DB_BYTES" ]; then
    alert "database dump is only $size bytes (expected at least $MIN_DB_BYTES): kept, but check it"
    exit 1
fi
decrypt "$db" | gunzip -t

files=()
files+=("$db")
if [ "$mode" = nightly ]; then
    up="$BACKUP_DIR/cafm-files-$stamp.tar.gz.gpg"
    tar -C "$(dirname "$APP_STORAGE")" -czf - "$(basename "$APP_STORAGE")" | encrypt "$up"
    decrypt "$up" | gunzip -t
    files+=("$up")
fi

targets=()
if [ "$mode" = predeploy ]; then
    targets+=(predeploy)
else
    targets+=(daily)
    [ "$(date -u +%u)" = 7 ] && targets+=(weekly)
    [ "$(date -u +%d)" = 01 ] && targets+=(monthly)
fi

for dir in "${targets[@]}"; do
    for f in "${files[@]}"; do
        rclone copyto --quiet "$f" "$RCLONE_REMOTE/$dir/$(basename "$f")"
    done
done

prune_remote() {
    # $1 folder, $2 how many of each kind (db, files) to keep
    local dir="$1" keep="$2" kind listing old
    listing="$(rclone lsf --files-only "$RCLONE_REMOTE/$dir" 2> /dev/null || true)"
    for kind in cafm-db- cafm-files-; do
        # Names sort by their UTC timestamp, so all but the last $keep are the old ones.
        for old in $(printf '%s\n' "$listing" | { grep "^$kind" || true; } | sort | head -n "-$keep"); do
            rclone deletefile "$RCLONE_REMOTE/$dir/$old"
        done
    done
}

if [ "$mode" = predeploy ]; then
    prune_remote predeploy "$KEEP_PREDEPLOY"
else
    prune_remote daily "$KEEP_DAILY"
    prune_remote weekly "$KEEP_WEEKLY"
    prune_remote monthly "$KEEP_MONTHLY"
fi

# Local copies: the newest KEEP_LOCAL of each kind.
for kind in cafm-db- cafm-files-; do
    for old in $(find "$BACKUP_DIR" -maxdepth 1 -name "$kind*.gpg" -printf '%f\n' | sort | head -n "-$KEEP_LOCAL"); do
        rm -f "${BACKUP_DIR:?}/$old"
    done
done

if [ -n "${HEALTHCHECK_URL:-}" ] && [ "$mode" = nightly ]; then
    curl -fsS -m 15 "$HEALTHCHECK_URL" > /dev/null || true
fi
echo "cafm-backup: $mode backup $stamp done (${targets[*]})"
