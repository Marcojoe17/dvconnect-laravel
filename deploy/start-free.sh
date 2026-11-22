#!/bin/sh
set -eu
: "${APP_KEY:?Set a new APP_KEY in Render Environment before deploying}"
: "${DEMO_ADMIN_PASSWORD:?Set DEMO_ADMIN_PASSWORD in Render Environment before deploying}"
if [ -z "${APP_URL:-}" ]; then
    : "${RENDER_EXTERNAL_HOSTNAME:?Set APP_URL or run this on Render}"
    export APP_URL="https://${RENDER_EXTERNAL_HOSTNAME}"
fi
# Free hosting intentionally uses disposable test data, never the computer's database.
export ONLINE_DEMO=true MAIL_MAILER=log DB_CONNECTION=sqlite
php deploy/prepare-free.php
php artisan config:cache
php artisan route:cache
php artisan view:cache
exec apache2-foreground
