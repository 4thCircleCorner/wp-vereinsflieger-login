FROM wordpress:cli-php8.3

USER root

RUN apk add --no-cache git unzip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

USER www-data
