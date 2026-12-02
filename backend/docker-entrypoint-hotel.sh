#!/bin/sh
set -eu
cd /var/www/hotel
mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
if [ "${APP_ENV:-local}" = production ]; then
  php artisan config:cache
  php artisan route:cache
  chown -R www-data:www-data bootstrap/cache
fi
if [ "${1:-}" = php-fpm ]; then
  php artisan migrate --force
fi
if [ "${1:-}" = php ] && [ "${2:-}" = artisan ] && [ "${3:-}" = queue:work ]; then
  exec setpriv --reuid=www-data --regid=www-data --init-groups -- "$@"
fi
exec "$@"
