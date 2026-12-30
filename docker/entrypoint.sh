#!/bin/sh
set -e

STORAGE_PATH="${LARAVEL_STORAGE_PATH:-/tmp/laravel}"
mkdir -p \
    "$STORAGE_PATH/framework/cache/data" \
    "$STORAGE_PATH/framework/sessions" \
    "$STORAGE_PATH/framework/views" \
    "$STORAGE_PATH/logs" \
    "$STORAGE_PATH/app/private" \
    "$STORAGE_PATH/app/public" \
    "$STORAGE_PATH/views"

if [ -d /app/seed-public-storage ] && [ ! -f "$STORAGE_PATH/app/public/.seeded" ]; then
    cp -a /app/seed-public-storage/. "$STORAGE_PATH/app/public/" || true
    touch "$STORAGE_PATH/app/public/.seeded" || true
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/tmp/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    if [ ! -f "$DB_FILE" ] && [ -f /app/database/seed.sqlite ]; then
        cp /app/database/seed.sqlite "$DB_FILE"
    fi
elif [ "${DB_CONNECTION}" = "pgsql" ]; then
    php artisan migrate --force || true
    USER_COUNT=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); try { echo App\Models\User::count(); } catch (Throwable $e) { echo "0"; }' 2>/dev/null || echo "0")
    if [ "$USER_COUNT" = "0" ]; then
        php artisan db:seed --force || true
    fi
fi

exec frankenphp run --config /app/docker/Caddyfile
