# syntax=docker/dockerfile:1.7

FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY public ./public
COPY vite.config.js ./
RUN npm run build

FROM php:8.3-cli-bookworm AS vendor
WORKDIR /app
RUN apt-get update && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev libicu-dev libonig-dev libzip-dev libxml2-dev \
    && docker-php-ext-install -j1 bcmath curl intl mbstring pdo_mysql xml zip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader

FROM php:8.3-fpm-bookworm AS runtime
ENV APP_RUNTIME=/var/www/html
WORKDIR ${APP_RUNTIME}

RUN apt-get update && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev libicu-dev libonig-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libxml2-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j1 bcmath curl exif gd intl mbstring opcache pcntl pdo_mysql xml zip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.conf
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN rm -f .env \
    && mkdir -p storage/app/public storage/app/private storage/framework/cache storage/framework/sessions \
       storage/framework/views storage/logs bootstrap/cache \
    && ln -s /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && find . -path './storage' -prune -o -path './bootstrap/cache' -prune -o -type f -exec chmod 0644 {} \; \
    && chmod -R ug+rwX storage bootstrap/cache

USER www-data
EXPOSE 9000
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 CMD php-fpm -t -y /usr/local/etc/php-fpm.conf || exit 1
CMD ["php-fpm", "-F"]

FROM nginx:1.27-alpine AS web
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY --from=runtime /var/www/html /var/www/html
RUN rm -f /etc/nginx/conf.d/default.conf \
    && mkdir -p /tmp/nginx/client_temp /tmp/nginx/fastcgi_temp /tmp/nginx/proxy_temp /var/cache/nginx /var/run \
    && chown -R nginx:nginx /tmp/nginx /var/cache/nginx /var/run
USER nginx
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 CMD wget -q -O /dev/null http://127.0.0.1:8080/up || exit 1
