# Imagen local para probar la app (no se usa en producción).
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev libzip-dev unzip git mariadb-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql gd zip bcmath opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Cliente mysql/mysqldump (para schema:dump y para cargar el esquema en las pruebas).
# La base local no usa SSL.
RUN printf '[client]\nskip-ssl\n' > /etc/mysql/conf.d/zz-local.cnf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# OPcache: en Windows leer el código desde la carpeta compartida es lento
RUN { echo 'opcache.enable=1'; echo 'opcache.validate_timestamps=1'; echo 'opcache.revalidate_freq=2'; echo 'opcache.memory_consumption=192'; echo 'opcache.max_accelerated_files=20000'; } > /usr/local/etc/php/conf.d/opcache-local.ini

# DocumentRoot en public/ y permitir el .htaccess de Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-enabled/servername.conf

COPY entrypoint.sh /usr/local/bin/amglow-entrypoint
RUN chmod +x /usr/local/bin/amglow-entrypoint

WORKDIR /var/www/html
ENTRYPOINT ["amglow-entrypoint"]
CMD ["apache2-foreground"]
