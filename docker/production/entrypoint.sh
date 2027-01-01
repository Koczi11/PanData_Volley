#!/bin/sh
set -eu

export PORT="${PORT:-8080}"

envsubst '${PORT}' < /etc/nginx/http.d/pandata.conf.template > /etc/nginx/http.d/default.conf

mkdir -p /app/public/uploads/avatars /app/public/uploads/clubs /app/storage/logs /run/nginx
chown -R www-data:www-data /app/public/uploads /app/storage

if [ "${DB_AUTO_INIT:-false}" = "true" ] && [ -n "${DATABASE_URL:-}" ]; then
    echo "[entrypoint] Running idempotent database/init.sql..."
    psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -f /app/database/init.sql
fi

php-fpm -D
exec nginx -g 'daemon off;'
