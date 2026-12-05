# syntax=docker/dockerfile:1
#
# DJAM production image for Render (Docker runtime).
# PHP version MUST match composer.json "require.php" / "config.platform.php" (8.4).
# Symfony 8.x components in composer.lock require PHP >= 8.4.1.

ARG PHP_VERSION=8.4

# ---------------------------------------------------------------------------
# 1. PHP dependencies, installed by the SAME PHP minor version used at runtime
#    so Composer's platform check is real (no --ignore-platform-reqs).
# ---------------------------------------------------------------------------
FROM php:${PHP_VERSION}-cli-alpine AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# The extensions required by composer.lock (ctype, dom, fileinfo, mbstring, openssl,
# tokenizer, xml, ...) are all compiled into the official php image.
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader \
    && composer check-platform-reqs --no-dev
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

# ---------------------------------------------------------------------------
# 2. Front-end assets (Vite + Tailwind). Vendor is needed because Tailwind
#    scans Laravel's pagination views for class names.
# ---------------------------------------------------------------------------
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---------------------------------------------------------------------------
# 3. Runtime: PHP-FPM + Nginx
# ---------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-alpine AS app

RUN apk add --no-cache \
        gettext \
        nginx \
        icu-libs \
        libpq \
    && apk add --no-cache --virtual .build-deps icu-dev postgresql-dev \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        opcache \
        pdo_mysql \
        pdo_pgsql \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-djam.ini

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY docker/nginx.conf.template /etc/nginx/nginx.conf.template

RUN rm -f public/hot \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/testing storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && sed -i 's/\r$//' docker/start.sh \
    && chmod +x docker/start.sh

EXPOSE 8080

CMD ["/bin/sh", "docker/start.sh"]
