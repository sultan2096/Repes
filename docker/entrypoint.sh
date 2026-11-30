#!/bin/sh
set -e
if [ -z "$APP_KEY" ]; then php artisan key:generate --force; fi
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link || true
mkdir -p storage/framework/cache/laravel-excel storage/app/reports
chown -R www-data:www-data storage bootstrap/cache
php artisan config:cache
php artisan route:cache
php artisan view:cache
exec apache2-foreground
