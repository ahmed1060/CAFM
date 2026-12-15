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
exit 0
EOF
chmod +x "$PHP"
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
called "r1 horizon:terminate" || fail "Horizon not restarted"
called "r1 reverb:restart" || fail "Reverb not restarted"
! grep -q backup-taken "$calls" || fail "backup taken with nothing to migrate"
! grep -q "migrate --force --isolated" "$calls" || fail "migrated with nothing to migrate"

# 2. Pending migrations with --maintenance: backup, down, migrate, switch, up, in that order.
: > "$calls"
touch "$work/pending"
make_release r2
bash "$CAFM_ROOT/releases/r2/deploy/release.sh" r2 --maintenance > /dev/null
[ "$(live)" = r2 ] || fail "r2 is not live"
order="$(grep -nE 'backup-taken|down --retry=60|migrate --force --isolated| up$|horizon:terminate' "$calls" | cut -d: -f2- | tr '\n' '|')"
[ "$order" = "backup-taken|r2 down --retry=60|r2 migrate --force --isolated|r2 up|r2 horizon:terminate|" ] || fail "wrong order: $order"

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
called "r4 horizon:terminate" || fail "rollback didn't restart Horizon"
bash "$CAFM_ROOT/current/deploy/rollback.sh" r5 > /dev/null
[ "$(live)" = r5 ] || fail "named rollback to r5 failed"

# 6. Release ids can't climb out of releases/.
if bash "$CAFM_ROOT/current/deploy/release.sh" ../x > /dev/null 2>&1; then fail "accepted ../x"; fi

echo "release-test: all checks passed"
