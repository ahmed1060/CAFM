#!/usr/bin/env bash
# Switches a prepared development server between the Facility and the Industrial profile (A5):
# database, uploads, Redis names and backup settings together. See DEVELOPMENT-DATABASES.md.
# Install as /usr/local/sbin/cafm-switch-profile (root:root 0750) and run as root:
#
#   cafm-switch-profile facility|industrial                 keep the live release
#   cafm-switch-profile facility|industrial <release-id>    and go to that release
#   cafm-switch-profile industrial --before-first-release   Industrial's own copy of the database,
#                                                           still served by the Facility release
#
# Steps: check -> pause the timers, workers and PHP -> back up the profile being left -> select the
# profile (and the release) -> rebuild its caches -> check the database it reaches -> start again.
# If a step fails, the previous profile and release come back and the services start again.
set -euo pipefail

usage() { echo "Usage: $0 facility|industrial [<release-id>|--before-first-release]" >&2; exit 2; }

profile="${1:-}"
case "$profile" in
    facility | industrial) ;;
    *) usage ;;
esac
release=''
before_first=false
case "${2:-}" in
    '') ;;
    --before-first-release) [ "$profile" = industrial ] || usage; before_first=true ;;
    */* | .* | -*) usage ;;
    *) release="$2" ;;
esac

CAFM_ROOT="${CAFM_ROOT:-/var/www/cafm}"
PHP="${PHP:-php}"
SYSTEMCTL="${CAFM_SYSTEMCTL:-systemctl}"
SUPERVISORCTL="${CAFM_SUPERVISORCTL:-supervisorctl}"
PHP_FPM="${CAFM_PHP_FPM:-php-fpm}"
CAFM_SWITCH_BACKUP_CMD="${CAFM_SWITCH_BACKUP_CMD:-/usr/local/sbin/cafm-backup}"
# artisan runs as the deploy user, who owns the releases. Empty in the tests.
CAFM_AS_DEPLOY="${CAFM_AS_DEPLOY-sudo -u deploy -H}"
shared="$CAFM_ROOT/shared"
profiles_root="${CAFM_PROFILE_ROOT:-/etc/cafm/development-profiles}"
target="profiles/$profile"

log() { echo "[profile] $*"; }
die() { echo "$*" >&2; exit 1; }
# The version a release was built from. Releases made before deploy/version existed are Facility.
version_of() { if [ -e "$1" ]; then cat "$1"; else echo facility; fi; }

if [ ! -f "$profiles_root/.cafm-development-profiles" ] ||
    [ "$(readlink "$shared/.env" || true)" != "$profiles_root/active/.env" ] ||
    [ "$(readlink "$shared/storage" || true)" != "$profiles_root/active/storage" ] ||
    [ "$(readlink "$shared/version" || true)" != "$profiles_root/active/version" ]; then
    die "Development profiles are not configured at this root."
fi

for candidate in facility industrial; do
    directory="$profiles_root/profiles/$candidate"
    if [ ! -d "$directory/storage/app" ] || [ ! -s "$directory/.env" ] ||
        [ ! -s "$directory/backup.env" ] || [ "$(cat "$directory/version" 2> /dev/null)" != "$candidate" ]; then
        die "The $candidate profile needs .env, storage/app, backup.env and version (the word $candidate)."
    fi
done

# One switch at a time.
exec 9> "$profiles_root/.profile-switch.lock"
flock 9
previous="$(readlink "$profiles_root/active" || true)"
case "$previous" in
    profiles/facility | profiles/industrial) ;;
    *) die "The active profile link is invalid." ;;
esac
previous_release="$(readlink "$CAFM_ROOT/current")"
next_release="$previous_release"
[ -z "$release" ] || next_release="releases/$release"
[ -d "$CAFM_ROOT/$next_release/Website/Backend" ] || die "No release at $CAFM_ROOT/$next_release"

release_version="$(version_of "$CAFM_ROOT/$next_release/deploy/version")"
if [ "$before_first" = true ]; then
    [ "$release_version" = facility ] || die "--before-first-release is for a live Facility release; $next_release is $release_version."
elif [ "$release_version" != "$profile" ]; then
    die "$next_release is the $release_version version, so it can't run on the $profile database. Name a $profile release (see $CAFM_ROOT/releases.log)."
fi

if [ "$previous" = "$target" ] && [ "$previous_release" = "$next_release" ]; then
    log "already selected: $profile"
    exit 0
fi

timers=()
programs=()
fpm=false
changed=false

point() { # <directory> <link name> <target>: replaces a link in one step
    ln -sfn "$3" "$1/.$2.next"
    mv -Tf -- "$1/.$2.next" "$1/$2"
}
artisan() { (cd "$CAFM_ROOT/current/Website/Backend" && $CAFM_AS_DEPLOY "$PHP" artisan "$@"); }
rebuild() { artisan config:cache && artisan route:cache; }
still_running() {
    case "$($SYSTEMCTL show -p ActiveState --value "$1.service")" in
        active | activating | deactivating) return 0 ;;
        *) return 1 ;;
    esac
}
start_services() {
    if [ "$fpm" = true ]; then $SYSTEMCTL start "$PHP_FPM"; fi
    if [ "${#programs[@]}" -gt 0 ]; then $SUPERVISORCTL start "${programs[@]}"; fi
    if [ "${#timers[@]}" -gt 0 ]; then $SYSTEMCTL start "${timers[@]}"; fi
}
on_exit() {
    local status=$?
    trap - EXIT
    [ "$status" -ne 0 ] || exit 0
    set +e
    if [ "$changed" = true ]; then
        point "$profiles_root" active "$previous"
        point "$CAFM_ROOT" current "$previous_release"
        if ! rebuild; then
            echo "FAILED, and the caches of $previous_release couldn't be rebuilt: the services stay stopped. Fix that before starting them." >&2
            exit "$status"
        fi
    fi
    start_services
    echo "FAILED (exit $status). Still on ${previous#profiles/} with $previous_release; the services were started again." >&2
    exit "$status"
}
trap on_exit EXIT
trap 'exit 130' INT TERM

log "pausing the timers, the workers and PHP"
for name in cafm-scheduler cafm-backup cafm-restore-test; do
    if $SYSTEMCTL is-active --quiet "$name.timer"; then
        timers+=("$name.timer")
        $SYSTEMCTL stop "$name.timer"
    fi
    # A run that already started finishes first.
    while still_running "$name"; do sleep 2; done
done
for name in cafm-horizon cafm-reverb; do
    if $SUPERVISORCTL status "$name" | grep -q RUNNING; then
        programs+=("$name")
        $SUPERVISORCTL stop "$name"
    fi
done
if $SYSTEMCTL is-active --quiet "$PHP_FPM"; then
    fpm=true
    $SYSTEMCTL stop "$PHP_FPM"
fi

log "backing up ${previous#profiles/} (database and uploads)"
$CAFM_SWITCH_BACKUP_CMD

log "selecting $profile with $next_release"
changed=true
point "$profiles_root" active "$target"
point "$CAFM_ROOT" current "$next_release"
rebuild

# The app signs in to the database with the new settings, and it is the one the backups copy.
# shellcheck source=/dev/null
expected="$(. "$profiles_root/$target/backup.env" && printf '%s' "$DB_NAME")"
reached="$(artisan tinker --execute="echo DB::selectOne('SELECT DATABASE() AS db')->db;" | tail -n 1 | tr -d '\r')"
[ "$reached" = "$expected" ] || die "The app reaches the database '$reached', but the $profile backup settings name '$expected'."

if [ "$previous_release" != "$next_release" ]; then
    echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) ${next_release#releases/} rollback-from=${previous_release#releases/}" >> "$CAFM_ROOT/releases.log"
fi
start_services
log "done: $profile with $next_release. Open /health and sign in before using it."
