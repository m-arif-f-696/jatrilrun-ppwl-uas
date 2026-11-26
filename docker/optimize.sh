#!/bin/sh
cd /var/www/html || exit 0
su www-data -s /bin/sh -c "php artisan optimize" || echo "optimize gagal, lanjut tanpa cache"