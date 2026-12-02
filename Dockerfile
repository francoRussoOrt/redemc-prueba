FROM php:8.3-apache

# Extensión para conectarse a MySQL y configuración de producción (no muestra errores en pantalla).
RUN docker-php-ext-install pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Apache sirve solo public/: src/, sql/ y bin/ no son accesibles desde el navegador.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf

# Endurecimiento (D23). El prefijo "zz-" hace que se carguen últimos y pisen los valores por defecto.
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-seguridad.ini"
COPY docker/apache.conf /etc/apache2/conf-available/zz-seguridad.conf
RUN a2enmod headers && a2enconf zz-seguridad

# Composer genera el autoload de las clases; unzip le permite descargar las herramientas de desarrollo (PHPUnit).
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html
COPY . .
RUN composer dump-autoload --optimize --no-dev
