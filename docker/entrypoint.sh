#!/bin/sh
# Pastikan folder uploads (persistent volume Coolify) boleh ditulis oleh Apache
set -e
mkdir -p /var/www/html/uploads
chown -R www-data:www-data /var/www/html/uploads
exec docker-php-entrypoint "$@"
