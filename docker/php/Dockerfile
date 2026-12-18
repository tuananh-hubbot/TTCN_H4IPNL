FROM composer:2 AS composer
FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev libonig-dev unzip \
    && docker-php-ext-install pdo_mysql gd mbstring \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod headers

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-cinema.ini
COPY app/ /var/www/html/
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN cd /var/www/html && composer install --no-dev --no-interaction --prefer-dist

RUN chown -R www-data:www-data /var/www/html/assets/uploads
