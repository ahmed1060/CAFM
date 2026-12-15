#!/usr/bin/env bash
# Switches the V2 server back to an earlier release (P1-37, OPS-02).
# Run by the Deploy workflow ("rollback") or by hand as the deploy user:
#
#   bash $CAFM_ROOT/current/deploy/rollback.sh            # the release before the live one
#   bash $CAFM_ROOT/current/deploy/rollback.sh <id>       # a named release
#
# It switches code only. Migrations that the newer release ran stay in the database: when a
# release changed the schema in a way the older code can't read, restore the pre-deploy backup
# as well (deploy/README.md, "Rollback").
set -euo pipefail
umask 0027

CAFM_ROOT="${CAFM_ROOT:-/var/www/cafm}"
PHP="${PHP:-php}"

live="$(basename "$(readlink "$CAFM_ROOT/current")")"

if [ -n "${1:-}" ]; then
    target="$1"
else
    # The release deployed just before the live one (rollbacks don't count as deploys, so a
    # second rollback goes one further back, not forward again).
    target="$(awk -v live="$live" '
        !/rollback-from=/ { ids[++n] = $2 }
        END {
            for (i = n; i > 0; i--) if (ids[i] == live) {
                for (j = i - 1; j > 0; j--) if (ids[j] != live) { print ids[j]; exit }
                exit
            }
        }' "$CAFM_ROOT/releases.log")"
fi

case "$target" in
    */* | .* | '') echo "No earlier release to go back to." >&2; exit 1 ;;
esac
[ -d "$CAFM_ROOT/releases/$target/Website/Backend" ] || { echo "Release $target is no longer on the server." >&2; exit 1; }
[ "$target" != "$live" ] || { echo "Release $target is already live." >&2; exit 1; }

backend="$CAFM_ROOT/releases/$target/Website/Backend"
artisan() { (cd "$backend" && "$PHP" artisan "$@"); }

echo "[rollback] $live -> $target"
# Rebuild the caches: .env may have changed since that release was live.
artisan config:cache
artisan route:cache

ln -sfn "releases/$target" "$CAFM_ROOT/current.next"
mv -Tf "$CAFM_ROOT/current.next" "$CAFM_ROOT/current"
echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) $target rollback-from=$live" >> "$CAFM_ROOT/releases.log"

artisan horizon:terminate
artisan reverb:restart
echo "[rollback] done: $target is live"
