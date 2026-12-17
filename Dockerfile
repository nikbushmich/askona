FROM php:8.2-fpm

RUN docker-php-ext-install pdo_mysql \
    && echo "expose_php=Off" > /usr/local/etc/php/conf.d/security.ini

COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-env.conf

WORKDIR /var/www/html

COPY . /var/www/html
