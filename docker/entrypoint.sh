#!/bin/sh
set -e

# Hanya dipakai oleh Dockerfile.worker. APP_ROLE: worker | scheduler.
case "${APP_ROLE:-worker}" in
    worker)
        exec php artisan queue:work --tries=3 --timeout=120 --max-time=3600 --sleep=3
        ;;
    scheduler)
        exec php artisan schedule:work
        ;;
    *)
        echo "APP_ROLE tidak dikenal: ${APP_ROLE}" >&2
        exit 1
        ;;
esac
