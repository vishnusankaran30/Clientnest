# syntax=docker/dockerfile:1
#
# Production image for Render's free web service: nginx + PHP-FPM in one container.
# Build context is this folder (leadflow/ at the repository root; see ../render.yaml).
#   docker build -t clientnest .

# ---------- 1. Front-end assets (Vite + Tailwind) ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
# app.css has an @source line that scans the enum classes for Tailwind class names.
COPY app/Enums ./app/Enums
RUN npm run build

# ---------- 2. PHP dependencies (no dev packages) ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
        --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

# ---------- 3. Runtime ----------
FROM php:8.3-fpm-alpine AS app

COPY --from=ghcr.io/mlocati/php-extensions-installer:latest /usr/bin/install-php-extensions /usr/local/bin/

# pdo_pgsql = production (Aiven PostgreSQL). pdo_mysql keeps the same image usable with MySQL.
# gd + exif: avatar processing. intl/bcmath/zip/mbstring: framework and packages.
RUN apk add --no-cache nginx \
    && install-php-extensions pdo_pgsql pdo_mysql mbstring bcmath gd zip intl exif opcache \
    && rm -rf /var/cache/apk/* /etc/nginx/http.d/default.conf

WORKDIR /var/www/html

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx.conf.template /etc/nginx/nginx.conf.template
COPY docker/start.sh /usr/local/bin/start.sh

COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build

RUN chmod +x /usr/local/bin/start.sh \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

# Render sets PORT at run time (default 10000); start.sh writes it into the nginx config.
ENV PORT=10000
EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
