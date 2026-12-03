#!/bin/sh
set -eu

port="${PORT:-8080}"
case "$port" in
    ''|*[!0-9]*)
        echo 'PORT must be an integer between 1 and 65535.' >&2
        exit 2
        ;;
esac
if [ "$port" -lt 1 ] || [ "$port" -gt 65535 ]; then
    echo 'PORT must be an integer between 1 and 65535.' >&2
    exit 2
fi

if [ "${AUTO_MIGRATE:-true}" = 'true' ]; then
    php bin/migrate.php
fi

sed -ri "s/^Listen 80$/Listen ${port}/" /etc/apache2/ports.conf
sed -ri "s/\\*:80/\\*:${port}/g" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
