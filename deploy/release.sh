#!/usr/bin/env bash
# Activates one release on the V2 server (P1-37, OPS-02, OPS-05, OPS-07).
# The Deploy workflow (.github/workflows/deploy.yml) unpacks the release into
# $CAFM_ROOT/releases/<id> and runs this script from there as the deploy user:
#
#   bash $CAFM_ROOT/releases/<id>/deploy/release.sh <id> [--maintenance]
#
# Layout (deploy/README.md, "Deploys"):
#   $CAFM_ROOT/releases/<id>/   one directory per release, never changed after it is live
#   $CAFM_ROOT/shared/.env      the app's settings, kept across releases
#   $CAFM_ROOT/shared/storage/  uploads, logs, cache, sessions, kept across releases
#   $CAFM_ROOT/shared/version   the version this server's database is for: facility or industrial
#                               (no file: facility)
#   $CAFM_ROOT/current          symlink to the live release, switched in one step
#
# Two versions of the system share this script (docs/v2/BRANCHING.md); deploy/version in the release
# says which one it is. A release of the other version is refused before anything changes, and the
# first release after a change of version always enters maintenance mode.
#
# Steps: link shared files -> build caches -> if migrations are pending, back up the database
# (and, with --maintenance, put the app in maintenance mode) -> migrate -> switch the symlink ->
# restart Horizon and Reverb -> keep the newest $CAFM_KEEP_RELEASES releases.
set -euo pipefail
umask 0027

CAFM_ROOT="${CAFM_ROOT:-/var/www/cafm}"
CAFM_KEEP_RELEASES="${CAFM_KEEP_RELEASES:-5}"
CAFM_BACKUP_CMD="${CAFM_BACKUP_CMD:-sudo -n /usr/local/sbin/cafm-backup --pre-deploy}"
CAFM_HORIZON_SIGNAL_CMD="${CAFM_HORIZON_SIGNAL_CMD:-sudo -n supervisorctl signal TERM cafm-horizon}"
PHP="${PHP:-php}"

id="${1:?Usage: release.sh <release-id> [--maintenance]}"
maintenance=false
[ "${2:-}" = "--maintenance" ] && maintenance=true

case "$id" in
    */* | .* | '') echo "Bad release id: $id" >&2; exit 2 ;;
esac

release="$CAFM_ROOT/releases/$id"
backend="$release/Website/Backend"
shared="$CAFM_ROOT/shared"

log() { echo "[release $id] $*"; }

[ -d "$backend" ] || { echo "No release at $release" >&2; exit 1; }
[ -f "$shared/.env" ] || { echo "Missing $shared/.env (see deploy/README.md, first deploy)" >&2; exit 1; }
[ -d "$shared/storage" ] || { echo "Missing $shared/storage (see deploy/README.md, first deploy)" >&2; exit 1; }

# A version file that is there but can't be read is an error, not "facility".
version_of() { if [ -e "$1" ] || [ -L "$1" ]; then cat "$1"; else echo facility; fi; }
version="$(version_of "$release/deploy/version")"
server_version="$(version_of "$shared/version")"
if [ "$version" != "$server_version" ]; then
    echo "::error title=Wrong version for this server::This release is the $version version, and this server is set to the $server_version database. Nothing was changed. See deploy/DEVELOPMENT-DATABASES.md." >&2
    exit 1
fi
if [ -d "$CAFM_ROOT/current" ] && [ "$(version_of "$CAFM_ROOT/current/deploy/version")" != "$version" ]; then
    log "the live release is another version: this one goes in with maintenance mode"
    maintenance=true
fi

log "linking shared .env and storage"
rm -rf "$backend/storage"
ln -sfn "$shared/storage" "$backend/storage"
ln -sfn "$shared/.env" "$backend/.env"
mkdir -p "$backend/bootstrap/cache"
# public/storage -> storage/app/public (what `php artisan storage:link` makes), relative so it
# follows the release.
ln -sfn ../storage/app/public "$backend/public/storage"

artisan() { (cd "$backend" && "$PHP" artisan "$@"); }

# Horizon runs as nginx under Supervisor, so the deploy user can't signal it itself:
# `horizon:terminate` fails with "Operation not permitted" and the old workers keep running.
# Supervisor (root) sends the TERM instead, through one sudo rule (deploy/README.md,
# "Server, once"): Horizon finishes the jobs it is running and stops, and Supervisor starts it
# again from `current`. Without the rule, fall back to horizon:terminate and warn if it fails.
restart_horizon() {
    local out
    if out="$($CAFM_HORIZON_SIGNAL_CMD 2>&1)"; then
        log "Horizon: TERM sent through Supervisor, it starts again from the new release"
        return 0
    fi
    log "Horizon: Supervisor not reachable through sudo (${out:-no output}), trying horizon:terminate"
    if ! out="$(artisan horizon:terminate 2>&1)"; then
        echo "$out"
        return 1
    fi
    echo "$out"
    if grep -q 'Failed to kill' <<< "$out"; then
        echo "::warning title=Horizon not restarted::The queue workers still run the previous code. Add the sudo rule in deploy/README.md (Server, once), or run: sudo supervisorctl restart cafm-horizon"
    fi
}

log "building caches"
artisan optimize:clear > /dev/null
artisan config:cache
artisan route:cache
artisan view:cache
artisan event:cache

down=false
bring_up() {
    if [ "$down" = true ]; then
        log "leaving maintenance mode"
        artisan up || true
        down=false
    fi
}
on_exit() {
    local status=$?
    if [ "$status" -ne 0 ]; then
        bring_up
        echo "[release $id] FAILED (exit $status). The live release is unchanged unless the symlink was switched; see deploy/README.md, Rollback." >&2
    fi
}
trap on_exit EXIT

if artisan migrate --force --pretend 2>&1 | grep -q 'Nothing to migrate'; then
    log "no pending migrations"
else
    log "pending migrations: backing up the database first"
    $CAFM_BACKUP_CMD

    if [ "$maintenance" = true ]; then
        log "entering maintenance mode"
        artisan down --retry=60
        down=true
    fi

    log "migrating"
    artisan migrate --force --isolated
fi

log "switching current -> releases/$id"
ln -sfn "releases/$id" "$CAFM_ROOT/current.next"
mv -Tf "$CAFM_ROOT/current.next" "$CAFM_ROOT/current"
echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) $id" >> "$CAFM_ROOT/releases.log"

bring_up

log "restarting Horizon and Reverb"
restart_horizon
artisan reverb:restart

log "pruning old releases (keeping $CAFM_KEEP_RELEASES)"
live="$(readlink "$CAFM_ROOT/current")"
# Newest first, by modification time of the release directory.
mapfile -t all < <(ls -1t "$CAFM_ROOT/releases")
kept=0
# The last live release of the other version stays too, so that the server can go back to it with
# its own database (deploy/DEVELOPMENT-DATABASES.md).
other=''
while read -r _ name _; do
    if [ -d "$CAFM_ROOT/releases/$name" ] && [ "$(version_of "$CAFM_ROOT/releases/$name/deploy/version")" != "$version" ]; then
        other="$name"
    fi
done < "$CAFM_ROOT/releases.log"
for name in "${all[@]}"; do
    if [ "releases/$name" = "$live" ] || [ "$name" = "$other" ] || [ "$kept" -lt "$CAFM_KEEP_RELEASES" ]; then
        kept=$((kept + 1))
        continue
    fi
    rm -rf "${CAFM_ROOT:?}/releases/$name"
    log "removed releases/$name"
done

log "done"
