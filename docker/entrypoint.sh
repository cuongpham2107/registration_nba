#!/usr/bin/env sh
set -e

mkdir -p /app/storage/framework/cache/data \
         /app/storage/framework/sessions \
         /app/storage/framework/views \
         /app/storage/logs \
         /app/storage/app/public \
         /app/bootstrap/cache

chown -R www-data:www-data /app/storage /app/bootstrap/cache || true
chmod -R ug+rwX /app/storage /app/bootstrap/cache || true

if [ ! -L /app/public/storage ]; then
    php /app/artisan storage:link --no-interaction || true
fi

if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    php /app/artisan config:cache --no-interaction
    php /app/artisan view:cache --no-interaction
    php /app/artisan filament:cache-components --no-interaction || true
fi

exec "$@"
