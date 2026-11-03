FROM composer:2 AS composer

FROM php:8.4-fpm-alpine AS base

RUN apk add --no-cache nginx postgresql-libs su-exec tzdata \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql opcache \
    && apk del .build-deps \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php/app.ini $PHP_INI_DIR/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /app

FROM base AS vendor

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist

FROM base AS app

ENV APP_ENV=prod \
    APP_DEBUG=0

COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN composer dump-autoload --optimize --no-interaction \
    && mkdir -p var \
    && CAPI_API_KEY=build PRICE_SERVICE_API_KEY=build DATABASE_URL='postgresql://build:build@127.0.0.1:5432/build?serverVersion=17' \
       php bin/console cache:warmup \
    && chown -R www-data:www-data var

COPY docker/entrypoint.sh /usr/local/bin/capi-entrypoint
RUN chmod +x /usr/local/bin/capi-entrypoint

EXPOSE 8000

HEALTHCHECK --interval=5s --timeout=3s --start-period=30s --retries=10 \
    CMD wget -qO- http://127.0.0.1:8000/api/health >/dev/null || exit 1

ENTRYPOINT ["capi-entrypoint"]
