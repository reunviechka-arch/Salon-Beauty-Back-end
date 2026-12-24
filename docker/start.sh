#!/bin/sh
set -e

PORT="${PORT:-10000}"
sed -i "s/listen 10000;/listen ${PORT};/g" /etc/nginx/http.d/default.conf

mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ -n "$APP_KEY" ]; then
    php artisan config:clear
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan migrate --force || true
fi

php-fpm -D
exec nginx -g "daemon off;"