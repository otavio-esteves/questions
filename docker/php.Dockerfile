ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-cli-alpine

RUN apk add --no-cache git libpq libzip libpng libjpeg-turbo libwebp unzip \
    && apk add --no-cache --virtual .php-build-deps $PHPIZE_DEPS libpq-dev libzip-dev libpng-dev libjpeg-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j2 pdo_pgsql zip gd pcntl \
    && apk del .php-build-deps

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/questions.ini ${PHP_INI_DIR}/conf.d/90-questions.ini

WORKDIR /app
