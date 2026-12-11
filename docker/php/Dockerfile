FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-cinema.ini
COPY app/ /var/www/html/

RUN chown -R www-data:www-data /var/www/html/assets/uploads
