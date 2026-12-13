#!/bin/sh
cd /var/www/html || exit 0
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
su -s /bin/sh www-data -c "php artisan storage:link --force 2>/dev/null || true"
su -s /bin/sh www-data -c "php artisan optimize" || echo "optimize gagal, lanjut tanpa cache"