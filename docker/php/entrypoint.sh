#!/bin/sh
set -e

cd /var/www/html

if [ "${RUN_SETUP:-false}" = "true" ]; then
    rm -f /tmp/app-ready

    if [ ! -f .env ]; then
        echo "[setup] .env no existe, copiando desde .env.example"
        cp .env.example .env
    fi

    echo "[setup] Instalando dependencias de Composer"
    composer install --no-interaction --prefer-dist

    if ! grep -q '^APP_KEY=base64:' .env; then
        echo "[setup] Generando APP_KEY"
        php artisan key:generate --force
    fi

    echo "[setup] Ejecutando migraciones"
    php artisan migrate --force

    echo "[setup] Cargando datos de demo (solo si la base esta vacia)"
    php artisan db:seed --force

    echo "[setup] Ajustando permisos de storage y bootstrap/cache"
    chown -R www-data:www-data storage bootstrap/cache
    chmod -R ug+rwX storage bootstrap/cache

    touch /tmp/app-ready
fi

exec docker-php-entrypoint "$@"
