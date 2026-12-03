# Stage 1: Install PHP dependencies (Composer)
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --ignore-platform-reqs

# Stage 2: Build frontend assets (Vite + Tailwind + Filament theme)
FROM node:20-alpine AS frontend

WORKDIR /app

ENV PUPPETEER_SKIP_DOWNLOAD=true

COPY package.json package-lock.json* ./
RUN npm ci || npm install

COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
COPY public ./public
COPY app ./app
COPY config ./config
COPY routes ./routes
COPY --from=vendor /app/vendor ./vendor

ARG VITE_APP_NAME="ASG"
ARG VITE_REVERB_APP_KEY=""
ARG VITE_REVERB_HOST=""
ARG VITE_REVERB_PORT="8021"
ARG VITE_REVERB_SCHEME="http"
ARG VITE_PUSHER_APP_KEY=""
ARG VITE_PUSHER_HOST=""
ARG VITE_PUSHER_PORT="443"
ARG VITE_PUSHER_SCHEME="https"
ARG VITE_PUSHER_APP_CLUSTER="sa1"

ENV VITE_APP_NAME=${VITE_APP_NAME} \
    VITE_REVERB_APP_KEY=${VITE_REVERB_APP_KEY} \
    VITE_REVERB_HOST=${VITE_REVERB_HOST} \
    VITE_REVERB_PORT=${VITE_REVERB_PORT} \
    VITE_REVERB_SCHEME=${VITE_REVERB_SCHEME} \
    VITE_PUSHER_APP_KEY=${VITE_PUSHER_APP_KEY} \
    VITE_PUSHER_HOST=${VITE_PUSHER_HOST} \
    VITE_PUSHER_PORT=${VITE_PUSHER_PORT} \
    VITE_PUSHER_SCHEME=${VITE_PUSHER_SCHEME} \
    VITE_PUSHER_APP_CLUSTER=${VITE_PUSHER_APP_CLUSTER}

RUN npm run build

# Stage 3: Production runtime with FrankenPHP (PHP 8.3) for Laravel Octane & Reverb
FROM dunglas/frankenphp:1-php8.3

WORKDIR /app

RUN apt-get update && apt-get install -y --no-install-recommends \
    unzip \
    curl \
    libpq-dev \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions \
        pdo_pgsql \
        pgsql \
        intl \
        zip \
        gd \
        bcmath \
        pcntl \
        sockets \
        exif \
        opcache \
        redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Optimize autoloader, discover packages, and publish Filament & Octane assets
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan package:discover --ansi \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan filament:assets --ansi \
    && (test -f config/octane.php || cp vendor/laravel/octane/config/octane.php config/octane.php)

COPY docker/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/cache/data \
                storage/framework/sessions \
                storage/framework/views \
                storage/logs \
                storage/app/public \
                bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8000 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php", "artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000", "--workers=4", "--max-requests=500"]
