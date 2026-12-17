# syntax=docker/dockerfile:1

# Tahap 1: dependensi PHP produksi.
FROM dunglas/frankenphp:php8.5 AS vendor

RUN install-php-extensions pdo_pgsql pgsql gd exif intl zip mbstring opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts

COPY . .
RUN php artisan package:discover --ansi

# Tahap 2: aset Vite dan Wayfinder. Node 22 dan PHP CLI dari Debian trixie
# karena plugin Wayfinder memanggil `php artisan wayfinder:generate`.
FROM node:22-trixie-slim AS assets

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        php8.4-cli \
        php8.4-curl \
        php8.4-intl \
        php8.4-mbstring \
        php8.4-pgsql \
        php8.4-xml \
        php8.4-zip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache storage/app/private storage/app/public
RUN npm run build

# Tahap 3: image aplikasi (FrankenPHP + Caddy).
FROM dunglas/frankenphp:php8.5 AS app

RUN install-php-extensions pdo_pgsql pgsql gd exif intl zip mbstring opcache

# Batas PHP di atas batas aplikasi (config/uploads.php: 5 MB) tetapi tetap di
# bawah batas body request platform Vercel (4.5 MB).
RUN printf '%s\n' \
        'expose_php = Off' \
        'display_errors = Off' \
        'memory_limit = 256M' \
        'upload_max_filesize = 6M' \
        'post_max_size = 8M' \
        'opcache.enable = 1' \
        'opcache.validate_timestamps = 0' \
        'opcache.memory_consumption = 128' \
        > /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /app

COPY --from=vendor /app /app
COPY --from=assets /app/public/build ./public/build

COPY Caddyfile /etc/frankenphp/Caddyfile

RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chmod -R a+rwX storage bootstrap/cache \
    && rm -f public/hot public/fonts-manifest.dev.json \
    && php artisan storage:link

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD ["php", "-r", "exit(@fsockopen('127.0.0.1', 80) ? 0 : 1);"]
