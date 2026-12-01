FROM composer:2.9 AS composer

FROM node:22.23.5-bookworm-slim AS frontend
WORKDIR /frontend
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts --no-audit --no-fund
COPY vite.config.mjs ./
COPY assets ./assets
RUN npm run build

FROM php:8.3-apache-bookworm AS runtime
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev unzip \
    && docker-php-ext-install -j2 intl opcache pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /app

FROM runtime AS app
COPY docker/site.conf /etc/apache2/sites-available/000-default.conf
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-progress
COPY . .
COPY --from=frontend /frontend/public/build/ public/build/
RUN mkdir -p var/cache var/log public/bundles/easyadmin \
    && cp -a vendor/easycorp/easyadmin-bundle/public/. public/bundles/easyadmin/ \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod headers \
    && printf 'ServerName localhost\n' > /etc/apache2/conf-enabled/mediatheques-server-name.conf \
    && chown -R www-data:www-data var
