#!/bin/sh
set -e
cd /var/www/html
[ -f .env ] || cp .env.example .env
composer install --no-interaction --prefer-dist --no-progress   # a no-op when vendor/ is up to date
mkdir -p storage/cache storage/logs storage/db storage/uploads
chown -R www-data:www-data storage 2>/dev/null || true
# An empty database is built from database/schema.sql; an old one gets the new tables and columns.
php bin/console db:upgrade || true
exec "$@"
