#!/bin/sh
set -e
if [ -z "$APP_KEY" ]; then php artisan key:generate --force; fi
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache
exec apache2-foreground
