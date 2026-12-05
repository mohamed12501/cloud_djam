#!/bin/sh
set -e

cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERROR: APP_KEY is not set. Generate one locally with 'php artisan key:generate --show' and add it to the Render environment." >&2
    exit 1
fi

mkdir -p storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

php artisan package:discover --ansi --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Additive, non-destructive migrations only (never migrate:fresh / db:wipe).
php artisan migrate --force --no-interaction

# Optional, opt-in seeding (Render Free has no shell access). Both seeders are idempotent:
# they only insert missing rows (firstOrCreate) and never update or delete existing data.
#   SEED_ADMIN_ON_BOOT=true  -> create the admin from ADMIN_NAME/ADMIN_EMAIL/ADMIN_PASSWORD if missing
#   SEED_DEMO_DATA_ON_BOOT=true -> also insert the sample departments and announcements if missing
if [ "$SEED_ADMIN_ON_BOOT" = "true" ]; then
    php artisan db:seed --class='Database\Seeders\AdminUserSeeder' --force --no-interaction
fi
if [ "$SEED_DEMO_DATA_ON_BOOT" = "true" ]; then
    php artisan db:seed --class='Database\Seeders\DepartmentSeeder' --force --no-interaction
    php artisan db:seed --class='Database\Seeders\AnnouncementSeeder' --force --no-interaction
fi

# Caches above were written as root; hand ownership to the PHP-FPM user.
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

PORT="${PORT:-8080}"
export PORT
envsubst '${PORT}' < /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

php-fpm -D
exec nginx -g 'daemon off;'
