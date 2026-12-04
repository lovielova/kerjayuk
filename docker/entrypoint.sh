#!/bin/sh
set -e
cd /var/www/html
chown -R www-data:www-data storage/app/private storage/logs bootstrap/cache 2>/dev/null || true
php artisan migrate --force
exec "$@"
