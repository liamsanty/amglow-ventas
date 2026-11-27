#!/bin/sh
set -e
# vendor/ vive en un volumen de Docker (más rápido que la carpeta de Windows).
# La primera vez, o si cambia composer.lock, se instala aquí dentro.
if [ ! -f vendor/autoload.php ] || ! cmp -s composer.lock vendor/.composer.lock; then
    composer install --no-interaction --prefer-dist --no-progress
    cp composer.lock vendor/.composer.lock
fi

# En un clon nuevo no hay .env: se crea con su llave
if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

# Enlace para que se vean las fotos de productos
[ -e public/storage ] || php artisan storage:link || true

exec docker-php-entrypoint "$@"
