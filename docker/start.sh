#!/bin/sh
set -e
cd /app
[ -f .env ] || cp .env.example .env
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database
touch database/database.sqlite
export DB_DATABASE=/app/database/database.sqlite
if [ -z "$APP_KEY" ]; then
  export APP_KEY="$(php artisan key:generate --show)"
fi
php artisan package:discover --ansi
php artisan migrate --seed --force
php artisan storage:link 2>/dev/null || true
exec php -S 0.0.0.0:${PORT:-8000} -t public vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
