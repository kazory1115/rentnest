FROM composer:2.11.3 AS composer_bin
FROM php:8.5.13-fpm-trixie AS php-base

COPY --from=composer_bin /usr/bin/composer /usr/local/bin/composer
COPY ./docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

# Refresh Debian security packages and compile only the required PHP extensions.
# Node/npm run in the separate Compose tools service, not in this runtime.
RUN set -eux; \
    savedAptMark="$(apt-mark showmanual)"; \
    apt-get update; \
    apt-get upgrade -y; \
    apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS unzip libicu-dev libzip-dev \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" bcmath gd intl pcntl pdo_mysql zip; \
    apt-mark auto '.*' > /dev/null; \
    apt-mark manual $savedAptMark unzip; \
    find /usr/local -type f -executable -exec ldd '{}' ';' \
        | awk '/=>/ { so = $(NF-1); if (index(so, "/usr/local/") == 1) next; gsub("^/(usr/)?", "", so); printf "*%s\n", so }' \
        | sort -u \
        | xargs -r dpkg-query --search \
        | awk 'sub(":$", "", $1) { print $1 }' \
        | sort -u \
        | xargs -r apt-mark manual; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false; \
    rm -rf /var/lib/apt/lists/*

# Fail the build if required API or test extensions are missing from the image.
RUN php -r 'foreach (["bcmath", "dom", "fileinfo", "gd", "intl", "mbstring", "openssl", "pcntl", "pdo_mysql", "pdo_sqlite", "xml", "xmlwriter", "zip"] as $extension) { if (!extension_loaded($extension)) { fwrite(STDERR, "Missing PHP extension: $extension\n"); exit(1); } }'

WORKDIR /app/house-backend

FROM php-base AS production
COPY house-backend/composer.json house-backend/composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY house-backend/app app
COPY house-backend/bootstrap bootstrap
COPY house-backend/config config
COPY house-backend/database/migrations database/migrations
COPY house-backend/database/factories database/factories
COPY house-backend/database/seeders/CatalogSeeder.php database/seeders/
COPY house-backend/resources/views resources/views
COPY house-backend/public/index.php public/
COPY house-backend/routes routes
COPY house-backend/artisan ./
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && mkdir -p storage/app/public storage/app/private storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache
COPY docker/start-production.sh /usr/local/bin/start-production
USER www-data
ENTRYPOINT ["sh", "/usr/local/bin/start-production"]
CMD ["php-fpm"]

FROM php-base AS development
COPY --chown=www-data:www-data ./house-backend /app/house-backend
RUN mkdir -p storage/app/public storage/app/private storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
