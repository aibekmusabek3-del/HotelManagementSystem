#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p backups
stamp=$(date -u +%Y%m%dT%H%M%SZ)
path="backups/$stamp"
(umask 077; mkdir "$path")
# Password stays in the container environment, not command-line arguments.
docker compose exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump -u "$MYSQL_USER" --single-transaction --no-tablespaces --set-gtid-purged=OFF hotel_management' > "$path/database.sql"
docker compose exec -T backend tar -C /var/www/hotel/storage -czf - app/private > "$path/files.tar.gz"
[ -s "$path/database.sql" ] && [ -s "$path/files.tar.gz" ]
(cd "$path"; sha256sum database.sql files.tar.gz > SHA256SUMS)
printf '%s\n' "$path"
