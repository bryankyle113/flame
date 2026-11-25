# syntax=docker/dockerfile:1

# ---------- Frontend assets ----------
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# ---------- Runtime ----------
FROM php:8.3-fpm-alpine

RUN apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libzip-dev \
        oniguruma-dev \
        icu-dev \
        libpq-dev \
    && apk add --no-cache \
        nginx \
        supervisor \
        libpng \
        libjpeg-turbo \
        freetype \
        libzip \
        oniguruma \
        icu-libs \
        libpq \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        pdo_pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first so application changes do not bust this layer.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --no-scripts \
        --no-autoloader

COPY . .

COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev --no-interaction --no-scripts \
    && mkdir -p \
        bootstrap/cache \
        storage/app/private \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY docker/render/nginx.conf.template /etc/nginx/flame-nginx.conf.template
COPY docker/render/php.ini /usr/local/etc/php/conf.d/zz-flame.ini
COPY docker/render/supervisord.conf /etc/supervisord.conf
COPY docker/render/start.sh /usr/local/bin/flame-start

RUN sed -i 's/\r$//' /usr/local/bin/flame-start \
    && chmod +x /usr/local/bin/flame-start \
    && sed -i 's/^;clear_env = no$/clear_env = no/' /usr/local/etc/php-fpm.d/www.conf \
    && sed -i 's/^;catch_workers_output = yes$/catch_workers_output = yes/' /usr/local/etc/php-fpm.d/www.conf

EXPOSE 8080

CMD ["/usr/local/bin/flame-start"]
