#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Ajusta dinamicamente a porta do Apache conforme a variável PORT injetada pelo Render
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

echo "[entrypoint] Caching Laravel configuration, routes, and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "[entrypoint] Running database migrations and idempotent default categories seeder..."
php artisan migrate --force
php artisan db:seed --class=CategorySeeder --force

echo "[entrypoint] Starting Apache on port ${PORT}..."
exec apache2-foreground
