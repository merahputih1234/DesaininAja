#!/usr/bin/env sh
set -e

PORT="${PORT:-80}"
echo "[entrypoint] Configuring Apache on port ${PORT}..."
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

echo "[entrypoint] Caching config and routes..."
php artisan config:cache
php artisan route:cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "[entrypoint] Running database migrations..."
    php artisan migrate --force
fi

echo "[entrypoint] Starting Apache..."
exec apache2-foreground
