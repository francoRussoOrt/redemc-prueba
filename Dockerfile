FROM php:8.3-apache

# Extensión para conectarse a MySQL y configuración de producción (no muestra errores en pantalla).
RUN docker-php-ext-install pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Apache sirve solo public/: src/, sql/ y bin/ no son accesibles desde el navegador.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf

# Composer solo se usa para generar el autoload de las clases (no hay paquetes externos).
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html
COPY . .
RUN composer dump-autoload --optimize --no-dev
