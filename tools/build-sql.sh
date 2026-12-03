#!/usr/bin/env bash
# Rebuilds database/schema.sql and database/seed.sql from the migrations and the Aurelle seeders,
# using a scratch database (it is dropped and made again). Needs mysql/mysqldump (MySQL 8 or
# MariaDB 10.6+) and a user allowed to create databases.
#
#   DB_USER=root DB_PASS=secret tools/build-sql.sh
set -euo pipefail
cd "$(dirname "$0")/.."

DB=${SQL_BUILD_DB:-aurelle_sql_build}
USER=${DB_USER:-root}
PASS=${DB_PASS:-}
HOST=${DB_HOST:-127.0.0.1}
AUTH=(-h"$HOST" -u"$USER")
[ -n "$PASS" ] && AUTH+=(-p"$PASS")

mysql "${AUTH[@]}" -e "DROP DATABASE IF EXISTS \`$DB\`; CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# A fixed date, so the file only changes when the data does.
DB_DATABASE=$DB DB_USERNAME=$USER DB_PASSWORD=$PASS DB_HOST=$HOST STORE_THEME=aurelle STORE_CURRENCY=USD ADMIN_EMAIL=admin@example.com ADMIN_PASSWORD='Demo-Admin-2026!' \
  APP_ENV=local DEMO_MODE=false php artisan migrate:fresh --seed --force --no-interaction >/dev/null

# Dates written by the seeders → one fixed date.
mysql "${AUTH[@]}" "$DB" -N -e "SELECT table_name FROM information_schema.columns WHERE table_schema='$DB' AND column_name='created_at'" | while read -r t; do
  mysql "${AUTH[@]}" "$DB" -e "UPDATE \`$t\` SET created_at='2026-11-12 09:00:00'" 2>/dev/null || true
  mysql "${AUTH[@]}" "$DB" -e "UPDATE \`$t\` SET updated_at='2026-11-12 09:00:00'" 2>/dev/null || true
done

strip() { sed -e '/enable the sandbox mode/d' -e 's/ AUTO_INCREMENT=[0-9]*//' -e '/^-- Dump completed/d' -e '/^\/\*M!/d'; }

{
  echo "-- Aurelle — database schema (MySQL 8.0+ / MariaDB 10.6+, utf8mb4)"
  echo "-- Creates every table, key and index from an empty database. Same result as: php artisan migrate"
  echo "-- Import: mysql -u USER -p DATABASE < database/schema.sql"
  echo
  echo "SET NAMES utf8mb4;"
  echo "SET FOREIGN_KEY_CHECKS = 0;"
  echo
  mysqldump "${AUTH[@]}" --no-data --skip-comments --skip-add-locks --skip-set-charset --compact --skip-dump-date "$DB" | strip
  echo
  echo "-- Which migrations this schema already contains (so php artisan migrate adds only newer ones)."
  mysqldump "${AUTH[@]}" --no-create-info --skip-comments --compact --skip-extended-insert "$DB" migrations | strip
  echo
  echo "SET FOREIGN_KEY_CHECKS = 1;"
} > database/schema.sql

# Every table the seeders filled, except the bookkeeping ones.
FILLED=""
for t in $(mysql "${AUTH[@]}" "$DB" -N -e "SHOW TABLES" | grep -vE '^(migrations|cache|cache_locks|sessions|jobs|job_batches|failed_jobs|traffic_visits|traffic_bot_counts|audit_logs)$'); do
  n=$(mysql "${AUTH[@]}" "$DB" -N -e "SELECT COUNT(*) FROM \`$t\`")
  [ "$n" -gt 0 ] && FILLED="$FILLED $t"
done

{
  echo "-- Aurelle — demo store data (import after schema.sql)"
  echo "-- Same data as: php artisan db:seed with STORE_THEME=aurelle and STORE_CURRENCY=USD."
  echo "-- Product, banner and page photos are downloaded afterwards with:"
  echo "--   php artisan store:import-aurelle-images"
  echo "-- Demo logins (change them before going live — store:launch-check refuses them):"
  echo "--   Admin    admin@example.com / Demo-Admin-2026!"
  echo "--   Customer customer@example.com / Demo-Shopper-2026!"
  echo
  echo "SET NAMES utf8mb4;"
  echo "SET FOREIGN_KEY_CHECKS = 0;"
  echo
  # shellcheck disable=SC2086
  mysqldump "${AUTH[@]}" --no-create-info --skip-comments --compact --skip-dump-date --complete-insert --skip-triggers "$DB" $FILLED | strip
  echo
  echo "SET FOREIGN_KEY_CHECKS = 1;"
} > database/seed.sql

mysql "${AUTH[@]}" -e "DROP DATABASE \`$DB\`;"
echo "database/schema.sql and database/seed.sql rebuilt."
