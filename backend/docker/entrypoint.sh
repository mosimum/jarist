#!/bin/sh
set -e

# Cache Laravel configuration at container start so runtime environment
# variables (database, Redis, provider keys) are actually used.
php artisan package:discover --ansi || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
