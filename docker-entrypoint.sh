#!/bin/sh
set -e

if [ ! -f /var/www/html/vendor/autoload.php ]; then
    echo "Installing Composer dependencies..."
    git config --global --add safe.directory /var/www/html 2>/dev/null || true
    composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-req=php
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

exec "$@"
