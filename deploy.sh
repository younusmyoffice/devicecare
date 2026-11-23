#!/usr/bin/env bash
# DeviceCare deploy script for a VPS / Laravel Forge-style box.
# Usage: ./deploy.sh   (run from the project root as the deploy user)
set -euo pipefail

PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NODE_BIN="${NODE_BIN:-npm}"
BRANCH="${BRANCH:-main}"

echo "==> Pulling ${BRANCH}"
git pull origin "${BRANCH}"

echo "==> Installing PHP dependencies"
"${COMPOSER_BIN}" install --no-dev --prefer-dist --no-interaction --optimize-autoloader

echo "==> Building frontend"
"${NODE_BIN}" ci
"${NODE_BIN}" run build

echo "==> Running migrations"
"${PHP_BIN}" artisan migrate --force

echo "==> Refreshing caches"
"${PHP_BIN}" artisan optimize:clear
"${PHP_BIN}" artisan config:cache
"${PHP_BIN}" artisan route:cache
"${PHP_BIN}" artisan view:cache
"${PHP_BIN}" artisan event:cache

echo "==> Storage link"
"${PHP_BIN}" artisan storage:link || true

echo "==> Restarting queue workers"
"${PHP_BIN}" artisan queue:restart

echo "==> Reloading PHP-FPM (adjust to your distribution)"
if command -v systemctl >/dev/null 2>&1; then
    sudo systemctl reload php8.3-fpm || echo "Reload PHP-FPM manually"
fi

echo "==> Deploy complete. Health: $(curl -fsS https://devicecare.in/up || echo 'check /up manually')"
