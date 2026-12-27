#!/usr/bin/env bash
set -e

# Cache config/routes/views using runtime environment variables
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations & idempotent Porsi seeder
php artisan migrate --force
php artisan db:seed --class=PorsiSeeder --force

# Start Laravel HTTP server on Railway's assigned PORT
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
