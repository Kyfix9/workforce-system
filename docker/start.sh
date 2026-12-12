#!/bin/sh
# Container start-up for hosting platforms such as Railway.
set -e

export PORT="${PORT:-8080}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force

if [ "${RESEED_ON_DEPLOY}" = "true" ]; then
    php artisan migrate:fresh --seed --force
else
    php artisan app:seed-if-empty
fi

exec apache2-foreground
