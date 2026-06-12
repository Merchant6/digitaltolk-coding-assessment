#!/bin/sh
set -eu

: "${APP_NAME:=Translation Management Service}"
: "${APP_ENV:=local}"
: "${APP_DEBUG:=true}"
: "${APP_KEY:=}"
: "${APP_URL:=http://localhost:8000}"
: "${ASSET_URL:=}"
: "${DB_CONNECTION:=sqlite}"
: "${DB_DATABASE:=/var/www/html/database/database.sqlite}"
: "${CACHE_STORE:=database}"
: "${SESSION_DRIVER:=database}"
: "${QUEUE_CONNECTION:=database}"

if [ ! -f .env ]; then
    cat > .env <<EOF
APP_NAME="${APP_NAME}"
APP_ENV=${APP_ENV}
APP_KEY=${APP_KEY}
APP_DEBUG=${APP_DEBUG}
APP_URL=${APP_URL}
ASSET_URL=${ASSET_URL}

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=debug

DB_CONNECTION=${DB_CONNECTION}
DB_DATABASE=${DB_DATABASE}

CACHE_STORE=${CACHE_STORE}
SESSION_DRIVER=${SESSION_DRIVER}
QUEUE_CONNECTION=${QUEUE_CONNECTION}
EOF
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

mkdir -p database storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

if [ "${DB_CONNECTION}" = "sqlite" ]; then
    touch "${DB_DATABASE}"
fi

php artisan migrate --force

exec "$@"
