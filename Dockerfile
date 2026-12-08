FROM composer:2.11.3 AS composer_bin
FROM php:8.5.13-fpm-trixie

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
COPY --chown=www-data:www-data ./house-backend /app/house-backend
RUN mkdir -p storage/app/public storage/app/private storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
