FROM php:8.5-fpm-alpine

SHELL ["/bin/sh", "-euxo", "pipefail", "-c"]

RUN apk add --no-cache \
        git \
        unzip \
        icu-dev \
        libzip-dev \
        postgresql-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" \
        intl \
        pdo_pgsql \
        zip \
    && apk del $PHPIZE_DEPS \
    && rm -rf /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/conf.d/ /usr/local/etc/php/conf.d/

WORKDIR /var/www/html

RUN git config --global --add safe.directory /var/www/html

ENV COMPOSER_ALLOW_SUPERUSER=1
