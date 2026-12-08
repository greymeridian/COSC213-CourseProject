FROM php:8.5-apache

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite

RUN php -r 'exit(extension_loaded("curl") ? 0 : 1);'

RUN printf '%s\n' \
    '<Directory /var/www/html>' \
    '    AllowOverride All' \
    '    Options -Indexes' \
    '</Directory>' \
    > /etc/apache2/conf-available/bbx.conf \
    && a2enconf bbx
