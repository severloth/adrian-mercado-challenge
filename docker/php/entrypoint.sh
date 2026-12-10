#!/bin/sh
set -e

cd /var/www/html

if [ "${RUN_SETUP:-false}" = "true" ]; then
    if [ ! -f .env ]; then
        echo "[setup] .env no existe, copiando desde .env.example"
        cp .env.example .env
    fi

    if [ ! -f vendor/autoload.php ]; then
        echo "[setup] Instalando dependencias de Composer"
        composer install --no-interaction --prefer-dist
    fi

    if ! grep -q '^APP_KEY=base64:' .env; then
        echo "[setup] Generando APP_KEY"
        php artisan key:generate --force
    fi

    echo "[setup] Ejecutando migraciones"
    php artisan migrate --force

    echo "[setup] Ajustando permisos de storage y bootstrap/cache"
    chown -R www-data:www-data storage bootstrap/cache
    chmod -R ug+rwX storage bootstrap/cache
fi

exec docker-php-entrypoint "$@"