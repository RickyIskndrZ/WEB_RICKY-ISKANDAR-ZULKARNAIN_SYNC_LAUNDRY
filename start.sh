#!/usr/bin/env bash
set -e

# Sesuaikan port Apache dengan $PORT yang diberikan Render
sed -i "s/80/${PORT:-80}/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

# Optimasi cache Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Jalankan migrasi database otomatis
php artisan migrate --force

# Jalankan Apache di foreground
exec apache2-foreground