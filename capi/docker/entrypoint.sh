#!/bin/sh
set -eu

console() {
    su-exec www-data php /app/bin/console "$@"
}

if [ "$#" -gt 0 ]; then
    exec "$@"
fi

attempt=0
until console dbal:run-sql -q 'SELECT 1' >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo "capi: database not reachable after 60 s" >&2
        exit 1
    fi
    sleep 1
done

console doctrine:migrations:migrate --no-interaction --allow-no-migration
console app:seed --if-empty

php-fpm --daemonize
exec nginx -g 'daemon off;'
