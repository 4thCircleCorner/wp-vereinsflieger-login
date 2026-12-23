FROM wordpress:cli-php8.3

USER root

RUN apk add --no-cache bash git rsync unzip zip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

USER www-data
