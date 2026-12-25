#!/bin/sh
set -e


# Ensure storage directories exist and have proper permissions
mkdir -p /var/www/storage/framework/sessions \
         /var/www/storage/framework/views \
         /var/www/storage/framework/cache \
         /var/www/storage/logs \
         /var/www/bootstrap/cache
chmod -R 777 /var/www/storage /var/www/bootstrap/cache

# Auto-generate APP_KEY if not provided
if [ -z "$APP_KEY" ]; then
    echo "Generating APP_KEY..."
    php artisan key:generate --force || true
fi

# Run migrations
echo "Running migrations..."
php artisan migrate --force

# Run seeders only when explicitly enabled (local / staging)
RUN_SEEDERS=${RUN_SEEDERS:-false}
if [ "$RUN_SEEDERS" = "true" ]; then
    echo "RUN_SEEDERS=true: seeding database..."
    php artisan db:seed --force
else
    echo "Skipping seeders (RUN_SEEDERS=$RUN_SEEDERS)."
fi

# Cache Laravel configuration, routes and views for production performance
echo "Caching Laravel config, routes and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Start server on Render port (defaults to 10000 or 8000)
PORT=${PORT:-8000}
echo "Starting Laravel server on port $PORT..."
exec php artisan serve --host=0.0.0.0 --port=$PORT
