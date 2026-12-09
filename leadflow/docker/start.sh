#!/bin/sh
# Container entrypoint on Render: prepare Laravel, then run PHP-FPM + nginx.
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
    exit 1
fi

# Render tells us which port to listen on.
sed "s/__PORT__/${PORT:-10000}/g" /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

php artisan storage:link --force || true

# A free database can take a few seconds to wake up, so retry before giving up.
attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 5 ]; then
        echo "Migrations failed after $attempt attempts." >&2
        exit 1
    fi
    echo "Database not ready (attempt $attempt/5). Retrying in 5 seconds..." >&2
    attempt=$((attempt + 1))
    sleep 5
done

# Public demo: fill an empty database with demo data. Never wipes existing data.
if [ "${DEMO_MODE:-false}" = "true" ]; then
    php artisan demo:reset --if-empty || echo "Demo seeding failed; continuing." >&2
fi

# Cache after the environment is final. They are rebuilt on every start.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Artisan ran as root: let the PHP workers (www-data) own what it wrote.
chown -R www-data:www-data storage bootstrap/cache

php-fpm -D
exec nginx -g 'daemon off;'
