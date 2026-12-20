#!/bin/sh
set -eu
if [ "${SALUS_DEMO:-false}" = true ]; then
    export DB_CONNECTION=demo
    export BCRYPT_ROUNDS=5
    touch database/demo.sqlite
    if [ -z "${APP_KEY:-}" ]; then
        export APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
    fi
elif [ -z "${APP_KEY:-}" ]; then
    echo 'APP_KEY required for persistent installations' >&2
    exit 1
fi
if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then export APP_URL="$RENDER_EXTERNAL_URL"; fi
php artisan migrate --force
if [ "${SALUS_DEMO:-false}" = true ]; then
    php artisan db:seed --class=DemoSeeder --force
    chmod 444 database/demo.sqlite
fi
chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
