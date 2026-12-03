#!/bin/sh
# Runs before php-fpm (and the scheduler) starts.
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is empty. Generate one: docker compose run --rm app php artisan key:generate --show"
    echo "and paste it into .env as APP_KEY=..., then: docker compose up -d"
fi

# Database updates on start (set AUTO_MIGRATE=false in .env to run them by hand).
if [ "${AUTO_MIGRATE:-true}" = "true" ] && [ "$1" = "php-fpm" ]; then
    php artisan migrate --force --no-interaction || echo "Migrations did not run (is the database ready?)."
fi

# Cache config, routes and views for speed (environment variables are read now).
php artisan optimize --no-interaction || true
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"
