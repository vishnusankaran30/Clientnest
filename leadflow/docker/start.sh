#!/bin/sh
# Container entrypoint on Render: prepare Laravel, then run PHP-FPM + nginx.
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
    exit 1
fi

if [ "${DB_CONNECTION:-}" = "pgsql" ] && [ -z "${DB_URL:-}" ] && [ -z "${DATABASE_URL:-}" ] && [ -z "${DB_HOST:-}" ]; then
    echo "DB_URL is not set. Paste the Neon connection string (it ends in ?sslmode=require)." >&2
    exit 1
fi

# Render tells us which port to listen on.
sed "s/__PORT__/${PORT:-10000}/g" /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

php artisan storage:link --force || true

# A free database can take a few seconds to wake up, so retry before giving up.
attempt=1
# Migrations use Neon's direct (unpooled) connection when DB_URL_UNPOOLED is set;
# the app itself runs on the pooled DB_URL.
until DB_URL="${DB_URL_UNPOOLED:-${DB_URL:-}}" php artisan migrate --force; do
    if [ "$attempt" -ge 5 ]; then
        echo "Migrations failed after $attempt attempts." >&2
        exit 1
    fi
    echo "Database not ready (attempt $attempt/5). Retrying in 5 seconds..." >&2
    attempt=$((attempt + 1))
    sleep 5
done

# Public demo: fill an empty database with demo data (direct connection, like the
# migrations). --if-empty never wipes and never adds a second batch, so restarts and
# redeploys leave existing data alone. Only the daily 03:00 scheduler job resets.
if [ "${DEMO_MODE:-false}" = "true" ]; then
    echo "DEMO_MODE is on: checking whether demo data needs seeding..." >&2
    # No PHP time limit: seeding can take a few minutes over the network.
    if DB_URL="${DB_URL_UNPOOLED:-${DB_URL:-}}" php -d max_execution_time=0 artisan demo:reset --if-empty; then
        echo "Demo data is ready." >&2
    else
        echo "DEMO SEEDING FAILED (see the error above). The app will start, but the demo login will not work." >&2
    fi
else
    echo "DEMO_MODE is '${DEMO_MODE:-unset}' (must be exactly: true), so no demo data is seeded." >&2
fi

# Cache after the environment is final. They are rebuilt on every start.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Artisan ran as root: let the PHP workers (www-data) own what it wrote.
chown -R www-data:www-data storage bootstrap/cache

php-fpm -D
exec nginx -g 'daemon off;'
