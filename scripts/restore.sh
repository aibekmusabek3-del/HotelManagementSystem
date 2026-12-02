#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
path=${1:?Usage: scripts/restore.sh backups/TIMESTAMP --verify|--apply}
mode=${2:---verify}
(cd "$path"; sha256sum -c SHA256SUMS)
tar -tzf "$path/files.tar.gz" >/dev/null
# Verification restores to a disposable schema, not the live database.
if [ "$mode" = --verify ]; then
  target="hotel_verify_$(date +%s)_$$"
  docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "CREATE DATABASE \`$1\`"' sh "$target"
  cleanup(){ docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE \`$1\`"' sh "$target"; }
  trap cleanup EXIT
  docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot "$1"' sh "$target" < "$path/database.sql"
  docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot "$1" -e "SELECT COUNT(*) AS rooms FROM rooms; SELECT COUNT(*) AS bookings FROM bookings; SELECT COUNT(*) AS histories FROM histories;"' sh "$target"
  docker compose exec -T backend sh -ec 'd=$(mktemp -d); trap "rm -rf \"$d\"" EXIT; tar -xzf - -C "$d"; test -d "$d/app/private"' < "$path/files.tar.gz"
  echo 'Database and file restore verification passed.'
elif [ "$mode" = --apply ]; then
  [ "${CONFIRM_RESTORE:-}" = yes ] || { echo 'Set CONFIRM_RESTORE=yes to replace live data'; exit 1; }
  docker compose stop nginx queue backend
  docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE hotel_management; CREATE DATABASE hotel_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"'
  docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot hotel_management' < "$path/database.sql"
  docker compose run --rm --no-deps --entrypoint sh backend -ec 'rm -rf /var/www/hotel/storage/app/private; tar -xzf - -C /var/www/hotel/storage; chown -R www-data:www-data /var/www/hotel/storage/app/private' < "$path/files.tar.gz"
  docker compose up -d backend queue nginx
else
  echo 'Unknown mode'; exit 2
fi
