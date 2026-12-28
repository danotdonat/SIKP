#!/usr/bin/env bash
set -e

cd /var/www/html

# Pastikan direktori storage dan izin tulis siap saat volume baru dipasang
mkdir -p storage/app/private storage/app/public storage/app/backups \
         storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Jalankan cache Laravel hanya pada container utama php-fpm agar worker/scheduler tidak balapan
if [ "${1:-}" = "php-fpm" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
fi

exec "$@"
