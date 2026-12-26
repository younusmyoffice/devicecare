FROM node:24-alpine AS frontend
WORKDIR /src
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:8.3-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 gd intl zip pdo_mysql bcmath exif pcntl \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /srv/demo
COPY --chown=www-data:www-data . .
COPY --from=frontend /src/public/build public/build
RUN mkdir -p vendor bootstrap/cache storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data vendor storage bootstrap/cache
USER www-data
ENV APP_ENV=local XDG_CONFIG_HOME=/tmp/config COMPOSER_HOME=/tmp/composer
RUN composer install --prefer-dist --no-interaction --no-progress && php artisan storage:link
ENTRYPOINT ["sh", "docker/demo.sh"]
