FROM php:8.4-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libonig-dev libxml2-dev unzip git curl util-linux && docker-php-ext-install pdo_mysql mbstring dom xml xmlwriter zip pcntl bcmath && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/hotel
COPY . .
ARG INSTALL_DEV=true
RUN mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache && if [ "$INSTALL_DEV" = true ]; then composer install --no-interaction --prefer-dist --optimize-autoloader; else composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader; fi && chown -R www-data:www-data storage bootstrap/cache
COPY docker-entrypoint-hotel.sh /usr/local/bin/hotel-entrypoint
RUN chmod +x /usr/local/bin/hotel-entrypoint
RUN touch /var/www/hotel/.env
ENTRYPOINT ["hotel-entrypoint"]
CMD ["php-fpm"]
