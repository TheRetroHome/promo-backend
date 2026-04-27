#!/usr/bin/env bash
set -e

cd /var/www

if [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist --no-progress
fi

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate
fi

mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Ждём БД, чтобы миграции не упали при первом старте
for i in $(seq 1 30); do
    if php -r "new PDO('mysql:host=db;port=3306', 'promo', 'secret');" >/dev/null 2>&1; then
        break
    fi
    echo "waiting for mysql ($i)..."
    sleep 2
done

php artisan migrate --force --graceful || true
php artisan config:cache
php artisan route:cache

exec "$@"
