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
    echo "${2:-facility}" > "$CAFM_ROOT/releases/$1/deploy/version"  # whichever version this repository is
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

# 8. Two versions (A5). A release goes only to its own version's server, the first one after a
#    change of version enters maintenance mode by itself, and the last live release of the other
#    version is never pruned.
shared="$CAFM_ROOT/shared"
release_of() { bash "$CAFM_ROOT/releases/$1/deploy/release.sh" "$1"; }

if compgen -G "$repo/Website/Backend/database/migrations/*production_lines*" > /dev/null; then
    [ "$(cat "$repo/deploy/version")" = industrial ] || fail "this code has the Industrial tables: deploy/version must say industrial"
else
    [ "$(cat "$repo/deploy/version")" = facility ] || fail "this code has no Industrial tables: deploy/version must say facility"
fi

mv "$CAFM_ROOT/releases/r5/deploy/version" "$work/unused"    # a release older than the file: Facility
: > "$calls"
make_release i1 industrial
if release_of i1 > /dev/null 2>&1; then fail "an Industrial release went to a Facility server"; fi
[ "$(live)" = r5 ] || fail "a refused release changed the live one"
[ ! -s "$calls" ] || fail "a refused release ran something: $(cat "$calls")"

echo industrial > "$shared/version"
make_release f1 facility
if release_of f1 > /dev/null 2>&1; then fail "a Facility release went to an Industrial server"; fi
touch "$work/pending"
: > "$calls"
release_of i1 > /dev/null
[ "$(live)" = i1 ] || fail "i1 is not live"
order="$(grep -nE 'backup-taken|down --retry=60|migrate --force --isolated| up$' "$calls" | cut -d: -f2- | tr '\n' '|')"
[ "$order" = "backup-taken|i1 down --retry=60|i1 migrate --force --isolated|i1 up|" ] || fail "first Industrial release without maintenance mode: $order"
: > "$calls"
make_release i2 industrial
release_of i2 > /dev/null
! called "i2 down --retry=60" || fail "maintenance mode between two releases of one version"
rm -f "${work:?}/pending"
make_release i3 industrial
release_of i3 > /dev/null
[ -d "$CAFM_ROOT/releases/r5" ] || fail "the last live Facility release was pruned: $(ls -1 "$CAFM_ROOT/releases" | tr '\n' ' ')"
[ ! -d "$CAFM_ROOT/releases/i1" ] || fail "i1 should have been pruned"
if bash "$CAFM_ROOT/current/deploy/rollback.sh" r5 > /dev/null 2>&1; then fail "rolled back to Facility code on the Industrial database"; fi
[ "$(live)" = i3 ] || fail "a refused rollback changed the live release"
ln -sfn "$work/not-there" "$shared/version"
if release_of i2 > /dev/null 2>&1; then fail "went on with an unreadable version file"; fi

# 9. The profile switch (A5), with stubs for systemctl and supervisorctl.
export CAFM_PROFILE_ROOT="$work/profiles-root"
export CAFM_SYSTEMCTL="$work/systemctl" CAFM_SUPERVISORCTL="$work/supervisorctl"
export CAFM_SWITCH_BACKUP_CMD="$work/switch-backup" CAFM_AS_DEPLOY=""
cat > "$CAFM_SYSTEMCTL" <<STUB
#!/usr/bin/env bash
case "\$1" in
    is-active) [ "\$3" != cafm-restore-test.timer ] ;;
    show) echo inactive ;;
    *) echo "systemctl \$*" >> "$calls" ;;
esac
STUB
cat > "$CAFM_SUPERVISORCTL" <<STUB
#!/usr/bin/env bash
if [ "\$1" = status ]; then echo "\$2 RUNNING pid 1"; else echo "supervisorctl \$*" >> "$calls"; fi
STUB
cat > "$CAFM_SWITCH_BACKUP_CMD" <<STUB
#!/usr/bin/env bash
[ ! -e "$work/fail-backup" ] || exit 1
echo "backup of \$(cat "$CAFM_ROOT/shared/version")" >> "$calls"
STUB
# The php stub again, now answering the database question from the release's own .env.
cat > "$PHP" <<STUB
#!/usr/bin/env bash
shift
echo "\$(basename "\$(readlink "$CAFM_ROOT/current")") \$1" >> "$calls"
if [ "\$1" = tinker ]; then
    if [ -e "$work/wrong-database" ]; then echo elsewhere; else sed -n 's/^DB_DATABASE=//p' "$CAFM_ROOT/current/Website/Backend/.env"; fi
fi
STUB
chmod +x "$CAFM_SYSTEMCTL" "$CAFM_SUPERVISORCTL" "$CAFM_SWITCH_BACKUP_CMD" "$PHP"

switch_profile() { bash "$repo/deploy/switch-development-profile.sh" "$@"; }
if switch_profile industrial > /dev/null 2>&1; then fail "switched an unprepared root"; fi

mkdir -p "$CAFM_PROFILE_ROOT/profiles/facility" "$CAFM_PROFILE_ROOT/profiles/industrial" "$shared/storage-industrial/app"
mv "$shared/storage" "$shared/storage-facility"
for version in facility industrial; do
    directory="$CAFM_PROFILE_ROOT/profiles/$version"
    ln -s "$shared/storage-$version" "$directory/storage"
    printf 'DB_DATABASE=fixture_%s\n' "$version" > "$directory/.env"
    printf 'DB_NAME=fixture_%s\n' "$version" > "$directory/backup.env"
    printf '%s\n' "$version" > "$directory/version"
    printf '%s\n' "$version" > "$directory/storage/app/fixture"
done
touch "$CAFM_PROFILE_ROOT/.cafm-development-profiles"
ln -s profiles/facility "$CAFM_PROFILE_ROOT/active"
for name in .env storage version; do ln -sfn "$CAFM_PROFILE_ROOT/active/$name" "$shared/$name"; done
ln -sfn releases/r5 "$CAFM_ROOT/current"

verify_profile() { # <profile> <release>
    grep -qx "DB_DATABASE=fixture_$1" "$CAFM_ROOT/current/Website/Backend/.env" || fail "wrong database settings for $1"
    grep -qx "$1" "$CAFM_ROOT/current/Website/Backend/storage/app/fixture" || fail "wrong storage for $1"
    grep -qx "DB_NAME=fixture_$1" "$CAFM_PROFILE_ROOT/active/backup.env" || fail "wrong backup settings for $1"
    grep -qx "$1" "$shared/version" || fail "wrong version for $1"
    [ "$(live)" = "$2" ] || fail "$1 runs $(live), not $2"
}
refused() { # <why it is wrong> <arguments>
    local why="$1"
    shift
    : > "$calls"
    if switch_profile "$@" > /dev/null 2>&1; then fail "$why"; fi
    [ ! -s "$calls" ] || fail "$why: refused only after it touched something: $(cat "$calls")"
    verify_profile facility r5
}
verify_profile facility r5
mv "$CAFM_PROFILE_ROOT/profiles/industrial/backup.env" "$work/backup.env"
refused "accepted an incomplete profile" industrial i3
mv "$work/backup.env" "$CAFM_PROFILE_ROOT/profiles/industrial/backup.env"
refused "accepted a bad profile name" ../industrial
refused "accepted a bad release id" industrial ../i3
refused "accepted a release that isn't there" industrial nothing
refused "put Facility code on the Industrial database without being told" industrial
refused "accepted --before-first-release for Facility" facility --before-first-release

# The whole switch, in order, starting again only what was running (the restore test wasn't).
: > "$calls"
switch_profile industrial --before-first-release > /dev/null
verify_profile industrial r5
expected="systemctl stop cafm-scheduler.timer|systemctl stop cafm-backup.timer|supervisorctl stop cafm-horizon|supervisorctl stop cafm-reverb|systemctl stop php-fpm|backup of facility|r5 config:cache|r5 route:cache|r5 tinker|systemctl start php-fpm|supervisorctl start cafm-horizon cafm-reverb|systemctl start cafm-scheduler.timer cafm-backup.timer|"
[ "$(tr '\n' '|' < "$calls")" = "$expected" ] || fail "switch steps: $(tr '\n' '|' < "$calls")"
: > "$calls"
switch_profile industrial --before-first-release > /dev/null
[ ! -s "$calls" ] || fail "switching to the selected profile did something"
switch_profile facility > /dev/null
verify_profile facility r5

# With a release of its own, both ways.
switch_profile industrial i3 > /dev/null
verify_profile industrial i3
if switch_profile facility > /dev/null 2>&1; then fail "put Industrial code on the Facility database"; fi
verify_profile industrial i3
switch_profile facility r5 > /dev/null
verify_profile facility r5

# A failure brings everything back and starts the services.
for failure in fail-backup wrong-database; do
    touch "$work/$failure"
    : > "$calls"
    if switch_profile industrial i3 > /dev/null 2>&1; then fail "went on after $failure"; fi
    verify_profile facility r5
    called "systemctl start php-fpm" || fail "PHP not started again after $failure"
    called "supervisorctl start cafm-horizon cafm-reverb" || fail "workers not started again after $failure"
    rm -f "${work:?}/${failure:?}"
done

echo "release-test: all checks passed"
