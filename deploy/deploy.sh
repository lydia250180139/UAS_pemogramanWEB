#!/usr/bin/env bash
set -euo pipefail

echo "=== Deploying NEXTRACK (Group A) to Production ==="

composer install --no-dev --optimize-autoloader --no-interaction

php artisan down || true

php artisan migrate --force
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan up

echo "=== NEXTRACK Deployment Complete ==="
