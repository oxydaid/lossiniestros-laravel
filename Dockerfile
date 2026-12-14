# Stage 1: Build frontend assets with Node 22
FROM node:22-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json* pnpm-lock.yaml* ./
RUN npm ci

COPY resources ./resources
COPY public ./public
COPY vite.config.ts tsconfig.json ./
RUN npm run build

# Stage 2: Production PHP 8.4 + FrankenPHP runtime
FROM dunglas/frankenphp:1-php8.4-alpine

RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    bcmath \
    gd \
    intl \
    zip \
    opcache \
    pcntl \
    redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/app/public/uploads storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && php artisan storage:link --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

ENV SERVER_NAME=:80
ENV FRANKENPHP_CONFIG="worker ./public/index.php"

EXPOSE 80

CMD ["sh", "-c", "php artisan migrate --force && php artisan optimize && frankenphp run --config /etc/caddy/Caddyfile"]
