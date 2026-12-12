ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-cli-alpine

RUN apk add --no-cache git libpq libzip unzip \
    && apk add --no-cache --virtual .php-build-deps $PHPIZE_DEPS libpq-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql zip \
    && apk del .php-build-deps

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app
