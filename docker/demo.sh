#!/bin/sh
set -eu
if [ "$APP_ENV:$DB_HOST:$DB_DATABASE:$PAYMENT_MODE" != local:db:devicecare_demo:fake ]; then
    echo "Refusing non-demo settings" >&2
    exit 1
fi
key=storage/app/private/demo-key
if [ "$1" = init ]; then
    umask 077
    if [ ! -s "$key" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$key"
    fi
fi
export APP_KEY="$(cat "$key")"
test -n "$APP_KEY"
if [ "$1" = init ]; then
    php artisan migrate --no-interaction
    exit 0
fi
exec php artisan "$@"
