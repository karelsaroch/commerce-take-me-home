FROM composer:2 AS composer

FROM php:8.4.26-cli-alpine AS base

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" bcmath opcache \
    && apk del .build-deps \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app

# The contract, served at /openapi.yaml. It lives in the repository's docs/ (outside this build context) and
# comes in as the named build context "docs" (compose additional_contexts, --build-context in the Makefile),
# so there is no copy to drift from it.
COPY --from=docs price-service-openapi.yaml ./openapi.yaml

# Test image: dev dependencies included, runs PHPUnit. Built by `make test`.
FROM base AS test

COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --prefer-dist
COPY . .
CMD ["vendor/bin/phpunit"]

FROM base AS vendor

COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist --classmap-authoritative --no-autoloader

# Runtime image (the default target, used by docker compose).
FROM base AS app

ENV APP_ENV=prod \
    APP_DEBUG=0

COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN rm -rf tests phpunit.dist.xml \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && rm /usr/bin/composer \
    && php bin/console cache:warmup \
    && chown -R www-data:www-data var

USER www-data

EXPOSE 8080

HEALTHCHECK --interval=5s --timeout=3s --start-period=10s --retries=10 \
    CMD wget -qO- http://127.0.0.1:8080/health >/dev/null || exit 1

CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/index.php"]
