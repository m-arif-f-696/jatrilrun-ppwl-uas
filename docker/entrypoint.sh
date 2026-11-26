#!/bin/sh
set -e

# Satu image untuk tiga service Railway. Peran dipilih lewat variable APP_ROLE (web | worker | scheduler).
# 'exec' dipakai agar proses tetap menjadi PID 1 (syarat s6-overlay milik image serversideup).
case "${APP_ROLE:-web}" in
    worker)
        exec php artisan queue:work --tries=3 --timeout=120 --max-time=3600 --sleep=3
        ;;
    scheduler)
        exec php artisan schedule:work
        ;;
    *)
        exec /init "$@"
        ;;
esac
