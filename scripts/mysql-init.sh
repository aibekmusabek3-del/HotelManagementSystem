#!/bin/sh
set -eu
# MySQL official image executes this script only for a new volume.
if [ "${HOTEL_APP_ENV:-local}" = local ]; then
  MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot <<'SQL'
CREATE DATABASE IF NOT EXISTS hotel_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON hotel_management_test.* TO 'hotel_app'@'%';
SQL
fi
