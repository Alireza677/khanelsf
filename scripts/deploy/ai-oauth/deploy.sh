#!/usr/bin/env bash
# Operator-run update only. No tests, builds, dependency installation or Git operations.
set -Eeuo pipefail
umask 077
BUNDLE=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)
: "${KING_APP_ROOT:?Set the deployed application root}"
: "${KING_APP_USER:?Set the existing PHP-FPM application user}"
: "${KING_PHP_BIN:?Set the existing PHP CLI binary}"
: "${KING_FPM_SERVICE:?Set the existing PHP-FPM service}"
: "${KING_BACKUP_ROOT:?Set a private backup directory outside the web root}"
KING_COMPOSER_BIN=${KING_COMPOSER_BIN:-/usr/local/bin/composer}
KING_DUMP_BIN=${KING_DUMP_BIN:-mysqldump}
[[ $EUID -eq 0 ]] || { echo 'Run with sudo; application commands run as KING_APP_USER.' >&2; exit 1; }
APP=$(realpath -e -- "$KING_APP_ROOT")
[[ $APP != / && -f $APP/artisan && -f $APP/.env ]] || exit 1
[[ $KING_FPM_SERVICE =~ ^[a-zA-Z0-9@_.-]+$ ]] || exit 1
[[ ! -e $APP/storage/framework/down ]] || { echo 'Application was already in maintenance; stop here.' >&2; exit 1; }
BACKUP_ROOT=$(realpath -m -- "$KING_BACKUP_ROOT")
[[ $BACKUP_ROOT = /* && $BACKUP_ROOT != / && $BACKUP_ROOT != "$APP" && $BACKUP_ROOT != "$APP/"* && $APP != "$BACKUP_ROOT/"* ]] || exit 1
install -d -m 0700 -- "$BACKUP_ROOT"
BACKUP=$(mktemp -d "$BACKUP_ROOT/ai-oauth-$(date -u +%Y%m%dT%H%M%SZ)-XXXXXX")
exec 9>"$APP/storage/framework/king-ai-oauth-deploy.lock"
flock -n 9 || { echo 'Another OAuth deployment is in progress.' >&2; exit 1; }
artisan() { (cd -- "$APP" && sudo -u "$KING_APP_USER" -- "$KING_PHP_BIN" artisan "$@"); }
autoload() { (cd -- "$APP" && sudo -u "$KING_APP_USER" -- "$KING_PHP_BIN" "$KING_COMPOSER_BIN" dump-autoload --no-dev --optimize --no-scripts); }
cleanup() { rm -f -- "$BACKUP/mysql-client.cnf" "$BACKUP/database-name.txt"; }
trap cleanup EXIT
trap 'echo "Update stopped. If maintenance was started, it remains enabled. Backup: $BACKUP" >&2' ERR
cd -- "$BUNDLE"
sha256sum --check SHA256SUMS
"$KING_PHP_BIN" "$BUNDLE/ops/files.php" verify "$APP" "$BUNDLE"
"$KING_PHP_BIN" "$BUNDLE/ops/files.php" snapshot "$APP" "$BUNDLE" "$BACKUP"
printf '%s\n' "$APP" > "$BACKUP/app-root.txt"
# Credentials are read from the existing Laravel configuration, never shell arguments/output.
"$KING_PHP_BIN" "$BUNDLE/ops/database.php" prepare "$APP" "$BACKUP"
artisan down --retry=60
IFS= read -r DATABASE_NAME < "$BACKUP/database-name.txt"
"$KING_DUMP_BIN" --defaults-extra-file="$BACKUP/mysql-client.cnf" \
    --single-transaction --quick --hex-blob --routines --triggers --events --no-tablespaces \
    "$DATABASE_NAME" | gzip > "$BACKUP/database.sql.gz"
[[ -s $BACKUP/database.sql.gz ]] || exit 1
cleanup
# New payload directories receive explicit 0755/app-user ownership despite umask 077.
"$KING_PHP_BIN" "$BUNDLE/ops/files.php" install "$APP" "$BUNDLE" "$KING_APP_USER"
autoload
artisan config:clear
artisan route:clear
artisan view:clear
artisan filament:clear-cached-components
# Only the new additive migration; no seed, fresh, rollback or unrelated pending migrations.
artisan migrate --force --path=database/migrations/2026_12_14_000001_create_king_ai_oauth_tables.php
# Add this installation's canonical APP_URL to the explicit allowlist, preserving other origins.
"$KING_PHP_BIN" "$BUNDLE/ops/files.php" enable "$APP" "$BUNDLE" "$BACKUP/oauth-environment.json"
artisan config:cache
artisan route:cache
systemctl reload "$KING_FPM_SERVICE"
artisan up
echo "OAuth source installed. Private backup: $BACKUP"
echo 'Open /admin/ai-integrations and perform your manual Codex acceptance.'
