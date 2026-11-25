#!/usr/bin/env bash
# One-time (idempotent) setup for a Hostinger shared-hosting deploy without SSH.
# Run it from a cron job:  bash /home/USER/domains/DOMAIN/public_html/SITE/deploy/hostinger-setup.sh
# The first run installs dependencies, migrates + seeds, links storage and caches config.
# Later runs only print the setup log, so the cron output shows what happened.
# Delete the cron job once SETUP_FINISHED appears.
set -u
cd "$(dirname "$0")/.." || exit 1

PHP="${PHP_BIN:-/opt/alt/php83/usr/bin/php}"
LOG=storage/logs/setup.log
mkdir -p storage/logs

if [ -f storage/.setup_done ] || [ -f storage/.setup_running ]; then
    echo '--- setup log ---'
    tail -n 80 "$LOG" 2>/dev/null
    exit 0
fi

touch storage/.setup_running
{
    echo "started: $(date)"
    echo "php: $("$PHP" -v | head -1)"

    COMPOSER="$(command -v composer || true)"
    if [ -z "$COMPOSER" ]; then
        curl -sS https://getcomposer.org/installer -o composer-setup.php && "$PHP" composer-setup.php --quiet && rm -f composer-setup.php
        COMPOSER="$(pwd)/composer.phar"
    fi
    echo "composer: $COMPOSER"

    if [ ! -f vendor/autoload.php ]; then
        "$PHP" "$COMPOSER" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts 2>&1 | tail -n 15
        "$PHP" artisan package:discover 2>&1 | tail -n 3
    fi

    "$PHP" artisan migrate --force 2>&1 | tail -n 15
    # Seed only a brand-new database; a redeploy must never re-seed live data.
    USERS="$("$PHP" artisan tinker --execute 'echo \App\Models\User::count();' 2>/dev/null | tail -n 1)"
    if [ "$USERS" = "0" ]; then
        "$PHP" artisan db:seed --force 2>&1 | tail -n 5
    else
        echo "seed skipped: database already has $USERS users"
    fi
    ln -sfn ../storage/app/public public/storage
    "$PHP" artisan optimize 2>&1 | tail -n 8
    "$PHP" artisan app:go-live-check 2>&1 | tail -n 40
    echo "SETUP_FINISHED: $(date)"
} > "$LOG" 2>&1

touch storage/.setup_done
rm -f storage/.setup_running
tail -n 80 "$LOG"
