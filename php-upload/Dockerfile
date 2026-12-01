FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf

COPY db.php upload.php download.php health.php /var/www/html/
COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini

EXPOSE 10000
