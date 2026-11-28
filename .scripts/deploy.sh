#!/bin/bash
set -e

# The app requires PHP 8.5; the server's default `php` is older.
PHP="${PHP_BIN:-php8.5}"

echo "Deployment started ..."

# Enter maintenance mode or return true
# if already is in maintenance mode
echo "The app is being (quickly!) updated. Please try again in a minute."
("$PHP" artisan down) || true

# Pull the latest version of the app
git fetch origin main
git reset --hard origin/main
git pull origin main

# Compile npm assets
npm install && npm run build

# Install composer dependencies
COMPOSER_ALLOW_SUPERUSER=1 "$PHP" "$(command -v composer)" install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Clear the old cache
"$PHP" artisan clear-compiled
"$PHP" artisan route:clear
"$PHP" artisan cache:clear
"$PHP" artisan config:clear
"$PHP" artisan view:clear

# Recreate cache
"$PHP" artisan config:cache
"$PHP" artisan optimize

# Run database migrations
"$PHP" artisan migrate --force

# Exit maintenance mode
"$PHP" artisan up

echo "Deployment finished!"
