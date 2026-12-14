#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
BUNDLE=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)
: "${KING_APP_ROOT:?}" "${KING_APP_USER:?}" "${KING_PHP_BIN:?}" "${KING_FPM_SERVICE:?}" "${KING_ROLLBACK_BACKUP:?}"
KING_COMPOSER_BIN=${KING_COMPOSER_BIN:-/usr/local/bin/composer}
[[ $EUID -eq 0 && $KING_FPM_SERVICE =~ ^[a-zA-Z0-9@_.-]+$ ]] || exit 1
APP=$(realpath -e -- "$KING_APP_ROOT")
BACKUP=$(realpath -e -- "$KING_ROLLBACK_BACKUP")
[[ $APP != / && -f $APP/artisan && -f $BACKUP/snapshot.json ]] || exit 1
[[ $(cat -- "$BACKUP/app-root.txt") = "$APP" ]] || { echo 'Backup belongs to a different root.' >&2; exit 1; }
exec 9>"$APP/storage/framework/king-ai-oauth-deploy.lock"
flock -n 9 || exit 1
artisan() { (cd -- "$APP" && sudo -u "$KING_APP_USER" -- "$KING_PHP_BIN" artisan "$@"); }
artisan down --retry=60
# Revoke only OAuth credentials before restoring the old middleware, preserving legacy Bearer.
# Root opens the helper; the app user need not traverse the private upload/extraction directory.
sudo -u "$KING_APP_USER" -- "$KING_PHP_BIN" /dev/stdin revoke-oauth "$APP" < "$BUNDLE/ops/database.php"
"$KING_PHP_BIN" "$BUNDLE/ops/files.php" disable "$APP" "$BUNDLE"
"$KING_PHP_BIN" "$BUNDLE/ops/files.php" restore "$APP" "$BUNDLE" "$BACKUP"
(cd -- "$APP" && sudo -u "$KING_APP_USER" -- "$KING_PHP_BIN" "$KING_COMPOSER_BIN" dump-autoload --no-dev --optimize --no-scripts)
artisan config:clear
artisan route:clear
artisan view:clear
artisan filament:clear-cached-components
artisan config:cache
artisan route:cache
systemctl reload "$KING_FPM_SERVICE"
artisan up
echo 'Previous source restored; OAuth disabled and revoked. Additive tables retained. No content/DB restore performed.'
