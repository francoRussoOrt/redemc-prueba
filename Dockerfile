FROM php:8.3-apache

# Extensión para conectarse a MySQL y configuración de producción (no muestra errores en pantalla).
RUN docker-php-ext-install pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Apache sirve solo public/: src/, sql/ y bin/ no son accesibles desde el navegador.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf

# Composer genera el autoload de las clases; unzip le permite descargar las herramientas de desarrollo (PHPUnit).
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html
COPY . .
RUN composer dump-autoload --optimize --no-dev
