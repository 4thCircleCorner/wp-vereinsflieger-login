FROM wordpress:php8.3-apache

RUN pecl install xdebug \
	&& docker-php-ext-enable xdebug

COPY xdebug.ini /usr/local/etc/php/conf.d/zz-xdebug.ini
