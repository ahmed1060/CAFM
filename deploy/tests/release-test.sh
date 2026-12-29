#!/usr/bin/env bash
# Tests deploy/release.sh and deploy/rollback.sh in a scratch directory, with a stub `php`
# that records the artisan commands instead of running them. Runs in CI (Linux).
#
#   bash deploy/tests/release-test.sh
set -euo pipefail

repo="$(cd "$(dirname "$0")/../.." && pwd)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

export CAFM_ROOT="$work/cafm"
export CAFM_KEEP_RELEASES=2
export CAFM_BACKUP_CMD="$work/backup"
export PHP="$work/php"
export CAFM_HORIZON_SIGNAL_CMD="$work/sctl"
calls="$work/calls"

# Stub php: `php artisan <args>` appends "<release> <args>" to $calls. `migrate --pretend`
# reports pending migrations while $work/pending exists. `migrate --isolated` fails while
# $work/fail-migrate exists.
cat > "$PHP" <<EOF
#!/usr/bin/env bash
shift
release="\$(basename "\$(dirname "\$(dirname "\$PWD")")")"
echo "\$release \$*" >> "$calls"
if [ "\$*" = "migrate --force --pretend" ]; then
    if [ -e "$work/pending" ]; then echo "CreateSomething: create table ..."; else echo "INFO  Nothing to migrate."; fi
fi
if [ "\$*" = "migrate --force --isolated" ] && [ -e "$work/fail-migrate" ]; then exit 1; fi
if [ "\$*" = "horizon:terminate" ] && [ -e "$work/kill-refused" ]; then echo "Failed to kill process: 123 (Operation not permitted)"; fi
exit 0
EOF
chmod +x "$PHP"
# Stub for "sudo -n supervisorctl signal TERM cafm-horizon": records the call, and is refused
# while $work/no-sudo exists (no sudo rule on the server yet).
cat > "$CAFM_HORIZON_SIGNAL_CMD" <<EOF
#!/usr/bin/env bash
if [ -e "$work/no-sudo" ]; then echo "sudo: a password is required" >&2; exit 1; fi
echo horizon-signal >> "$calls"
EOF
chmod +x "$CAFM_HORIZON_SIGNAL_CMD"
cat > "$CAFM_BACKUP_CMD" <<EOF
#!/usr/bin/env bash
echo backup-taken >> "$calls"
EOF
chmod +x "$CAFM_BACKUP_CMD"

fail() { echo "FAIL: $*" >&2; exit 1; }
live() { basename "$(readlink "$CAFM_ROOT/current")"; }
called() { grep -qx -- "$1" "$calls"; }

make_release() {
    mkdir -p "$CAFM_ROOT/releases/$1/Website/Backend/public" "$CAFM_ROOT/releases/$1/Website/Backend/storage"
    cp -r "$repo/deploy" "$CAFM_ROOT/releases/$1/deploy"
    sleep 1  # distinct modification times for pruning
}

mkdir -p "$CAFM_ROOT/shared/storage/app/public"
touch "$CAFM_ROOT/shared/.env"

# 1. First release, no pending migrations: linked, cached, live, workers restarted, no backup.
: > "$calls"
make_release r1
bash "$CAFM_ROOT/releases/r1/deploy/release.sh" r1 > /dev/null
[ "$(live)" = r1 ] || fail "r1 is not live"
[ "$(readlink "$CAFM_ROOT/releases/r1/Website/Backend/.env")" = "$CAFM_ROOT/shared/.env" ] || fail ".env not linked"
[ "$(readlink "$CAFM_ROOT/releases/r1/Website/Backend/storage")" = "$CAFM_ROOT/shared/storage" ] || fail "storage not linked"
[ "$(readlink "$CAFM_ROOT/releases/r1/Website/Backend/public/storage")" = ../storage/app/public ] || fail "public/storage not linked"
called "r1 config:cache" || fail "config not cached"
called "horizon-signal" || fail "Horizon not restarted through Supervisor"
! called "r1 horizon:terminate" || fail "horizon:terminate ran although Supervisor restarted Horizon"
called "r1 reverb:restart" || fail "Reverb not restarted"
! grep -q backup-taken "$calls" || fail "backup taken with nothing to migrate"
! grep -q "migrate --force --isolated" "$calls" || fail "migrated with nothing to migrate"

# 2. Pending migrations with --maintenance: backup, down, migrate, switch, up, in that order.
: > "$calls"
touch "$work/pending"
make_release r2
bash "$CAFM_ROOT/releases/r2/deploy/release.sh" r2 --maintenance > /dev/null
[ "$(live)" = r2 ] || fail "r2 is not live"
order="$(grep -nE 'backup-taken|down --retry=60|migrate --force --isolated| up$|horizon-signal' "$calls" | cut -d: -f2- | tr '\n' '|')"
[ "$order" = "backup-taken|r2 down --retry=60|r2 migrate --force --isolated|r2 up|horizon-signal|" ] || fail "wrong order: $order"

# 3. A failing migration leaves the live release unchanged and the app up.
: > "$calls"
touch "$work/fail-migrate"
make_release r3
if bash "$CAFM_ROOT/releases/r3/deploy/release.sh" r3 --maintenance > /dev/null 2>&1; then fail "r3 should have failed"; fi
[ "$(live)" = r2 ] || fail "live changed after a failed migration"
called "r3 up" || fail "app left in maintenance mode"
rm -f "$work/fail-migrate" "$work/pending"

# 4. Pruning keeps CAFM_KEEP_RELEASES releases, the live one included.
make_release r4
bash "$CAFM_ROOT/releases/r4/deploy/release.sh" r4 > /dev/null
[ "$(live)" = r4 ] || fail "r4 is not live"
[ "$(ls -1 "$CAFM_ROOT/releases" | wc -l)" -eq 2 ] || fail "pruning kept $(ls -1 "$CAFM_ROOT/releases" | tr '\n' ' ')"
[ -d "$CAFM_ROOT/releases/r4" ] && [ -d "$CAFM_ROOT/releases/r3" ] || fail "wrong releases kept: $(ls -1 "$CAFM_ROOT/releases" | tr '\n' ' ')"

# 5. Rollback goes to the release deployed before the live one (r2 is gone, so it fails),
#    and a named release works.
: > "$calls"
if bash "$CAFM_ROOT/current/deploy/rollback.sh" > /dev/null 2>&1; then fail "rollback to a pruned release should fail"; fi
[ "$(live)" = r4 ] || fail "failed rollback changed the live release"
make_release r5
bash "$CAFM_ROOT/releases/r5/deploy/release.sh" r5 > /dev/null
bash "$CAFM_ROOT/current/deploy/rollback.sh" > /dev/null
[ "$(live)" = r4 ] || fail "rollback from r5 should go to r4, got $(live)"
called "r4 config:cache" || fail "rollback didn't rebuild the config cache"
[ "$(grep -cx horizon-signal "$calls")" -eq 2 ] || fail "rollback didn't restart Horizon"
bash "$CAFM_ROOT/current/deploy/rollback.sh" r5 > /dev/null
[ "$(live)" = r5 ] || fail "named rollback to r5 failed"

# 6. Release ids can't climb out of releases/.
if bash "$CAFM_ROOT/current/deploy/release.sh" ../x > /dev/null 2>&1; then fail "accepted ../x"; fi

# 7. No sudo rule yet: falls back to horizon:terminate, and warns when the kill is refused.
touch "$work/no-sudo" "$work/kill-refused"
: > "$calls"
make_release r6
out="$(bash "$CAFM_ROOT/releases/r6/deploy/release.sh" r6)"
[ "$(live)" = r6 ] || fail "r6 is not live"
called "r6 horizon:terminate" || fail "no fallback to horizon:terminate"
grep -q '::warning title=Horizon not restarted::' <<< "$out" || fail "no warning when Horizon can't be restarted"
! called "horizon-signal" || fail "signal recorded although sudo was refused"
rm -f "$work/kill-refused"
out="$(bash "$CAFM_ROOT/current/deploy/rollback.sh" r5)"
! grep -q '::warning' <<< "$out" || fail "warning without a refused kill"
called "r5 horizon:terminate" || fail "rollback: no fallback to horizon:terminate"
rm -f "$work/no-sudo"

# 8. A5: the profile selector rejects an unprepared root and keeps both profiles intact.
export CAFM_PROFILE_ROOT="$work/profiles-root"
switch_profile() { bash "$repo/deploy/switch-development-profile.sh" "$@"; }
if switch_profile industrial > /dev/null 2>&1; then fail "switched an unprepared root"; fi

shared="$CAFM_ROOT/shared"
mkdir -p "$CAFM_PROFILE_ROOT/profiles/facility" "$CAFM_PROFILE_ROOT/profiles/industrial" "$shared/industrial-storage/app"
mv "$shared/storage" "$shared/facility-storage"
ln -s "$shared/facility-storage" "$CAFM_PROFILE_ROOT/profiles/facility/storage"
ln -s "$shared/industrial-storage" "$CAFM_PROFILE_ROOT/profiles/industrial/storage"
mv "$shared/.env" "$CAFM_PROFILE_ROOT/profiles/facility/.env"
for version in facility industrial; do
    printf 'DB_DATABASE=fixture_%s\n' "$version" > "$CAFM_PROFILE_ROOT/profiles/$version/.env"
    printf 'DB_NAME=fixture_%s\n' "$version" > "$CAFM_PROFILE_ROOT/profiles/$version/backup.env"
    printf '%s\n' "$version" > "$CAFM_PROFILE_ROOT/profiles/$version/storage/app/fixture"
done
touch "$CAFM_PROFILE_ROOT/.cafm-development-profiles"
ln -s profiles/facility "$CAFM_PROFILE_ROOT/active"
ln -s "$CAFM_PROFILE_ROOT/active/.env" "$shared/.env"
ln -s "$CAFM_PROFILE_ROOT/active/storage" "$shared/storage"

logged_release="$CAFM_ROOT/current/Website/Backend"
rm "$CAFM_PROFILE_ROOT/profiles/industrial/backup.env"
if switch_profile industrial > /dev/null 2>&1; then fail "accepted incomplete profile"; fi
[ "$(readlink "$CAFM_PROFILE_ROOT/active")" = profiles/facility ] || fail "incomplete profile changed active link"
printf 'DB_NAME=fixture_industrial\n' > "$CAFM_PROFILE_ROOT/profiles/industrial/backup.env"
if switch_profile '../industrial' > /dev/null 2>&1; then fail "accepted invalid profile name"; fi

verify_profile() {
    grep -qx "DB_DATABASE=fixture_$1" "$logged_release/.env" || fail "wrong database settings for $1"
    grep -qx "$1" "$logged_release/storage/app/fixture" || fail "wrong storage for $1"
    grep -qx "DB_NAME=fixture_$1" "$CAFM_PROFILE_ROOT/active/backup.env" || fail "wrong backup settings for $1"
}
verify_profile facility
switch_profile industrial > /dev/null
verify_profile industrial
switch_profile industrial > /dev/null
verify_profile industrial
switch_profile facility > /dev/null
verify_profile facility

echo "release-test: all checks passed"
