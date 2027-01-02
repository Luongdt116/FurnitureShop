#!/bin/sh
set -eu

LISTEN_PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${LISTEN_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/000-default.conf

if [ -n "${MYSQL_ATTR_SSL_CA:-}" ]; then
    if [ -r "${MYSQL_ATTR_SSL_CA}" ]; then
        tr -d '\r' < "${MYSQL_ATTR_SSL_CA}" > /etc/ssl/certs/aiven-ca.pem
        chmod 644 /etc/ssl/certs/aiven-ca.pem
        export MYSQL_ATTR_SSL_CA=/etc/ssl/certs/aiven-ca.pem
    else
        echo "Warning: MYSQL_ATTR_SSL_CA (${MYSQL_ATTR_SSL_CA}) is not readable; check Render Secret Files." >&2
    fi
fi

php artisan storage:link --force || true
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force --ansi
fi

exec apache2-foreground
