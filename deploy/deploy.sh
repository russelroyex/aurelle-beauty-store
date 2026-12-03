#!/usr/bin/env bash
# Run after uploading new files to the server:
#   cd /var/www/aurelle && sudo -u www-data bash deploy/deploy.sh
#
# Puts the store in maintenance mode for the few seconds the update takes.

set -euo pipefail
cd "$(dirname "$0")/.."

echo "→ Maintenance mode on"
php artisan down --retry=15 || true

echo "→ PHP packages"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress

echo "→ Front-end build"
npm ci --no-audit --no-fund
npm run build

echo "→ Database updates"
php artisan migrate --force

echo "→ Caches"
php artisan storage:link 2>/dev/null || true
php artisan optimize          # config, routes, views, events
php artisan queue:restart     # workers pick up the new code

echo "→ Maintenance mode off"
php artisan up

php artisan store:launch-check || true
echo "✓ Deployed"
