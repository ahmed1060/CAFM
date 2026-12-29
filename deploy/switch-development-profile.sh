#!/usr/bin/env bash
# Switch the shared paths on a prepared development server. Stop CAFM services
# and wait for deployment and backup jobs first. See DEVELOPMENT-DATABASES.md.
set -euo pipefail

profile="${1:-}"
case "$profile" in
    facility | industrial) ;;
    *) echo "Usage: CAFM_ROOT=<development-root> $0 facility|industrial" >&2; exit 2 ;;
esac

: "${CAFM_ROOT:?Set CAFM_ROOT to the development deployment root}"
shared="$CAFM_ROOT/shared"
profiles_root="${CAFM_PROFILE_ROOT:-/etc/cafm/development-profiles}"
target="profiles/$profile"

if [ ! -f "$profiles_root/.cafm-development-profiles" ] ||
    [ "$(readlink "$shared/.env" || true)" != "$profiles_root/active/.env" ] ||
    [ "$(readlink "$shared/storage" || true)" != "$profiles_root/active/storage" ]; then
    echo "Development profiles are not configured at this root." >&2
    exit 1
fi

for candidate in facility industrial; do
    directory="$profiles_root/profiles/$candidate"
    if [ ! -d "$directory/storage/app" ] || [ ! -s "$directory/.env" ] ||
        [ ! -s "$directory/backup.env" ]; then
        echo "The $candidate profile needs .env, storage/app and backup.env." >&2
        exit 1
    fi
done

# Serialize operator invocations. A rename within the profile directory is atomic.
exec 9>"$profiles_root/.profile-switch.lock"
flock 9
case "$(readlink "$profiles_root/active" || true)" in
    profiles/facility | profiles/industrial) ;;
    *) echo "The active profile link is invalid." >&2; exit 1 ;;
esac

if [ "$(readlink "$profiles_root/active")" = "$target" ]; then
    printf 'Development profile already selected: %s\n' "$profile"
    exit 0
fi

temporary="$(mktemp -d "$profiles_root/.profile-switch.XXXXXX")"
trap 'rm -f -- "$temporary/active"; rmdir -- "$temporary"' EXIT
ln -s "$target" "$temporary/active"
mv -Tf -- "$temporary/active" "$profiles_root/active"
printf 'Development profile selected: %s\n' "$profile"
