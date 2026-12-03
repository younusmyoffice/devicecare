#!/usr/bin/env bash
# Builds a clean, upload-ready release zip for Hostinger (shared hosting or VPS).
# Output: storage/releases/devicecare-<version>.zip
# Contents: app code + production vendor + built assets. Excludes .env, tests,
# node_modules, dev tooling, local uploads, logs and caches.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

PHP="${PHP_BIN:-$( [ -x ./bin/php ] && echo ./bin/php || echo php )}"
if [ -n "${COMPOSER_BIN:-}" ]; then COMPOSER="$COMPOSER_BIN";
elif [ -f composer.phar ]; then COMPOSER="$ROOT/$PHP $ROOT/composer.phar";
else COMPOSER="composer"; fi
PHP_ABS="$ROOT/${PHP#./}"; [ "$PHP" = "php" ] && PHP_ABS="php"

VERSION="$(git describe --tags --always --dirty 2>/dev/null || date +%Y%m%d%H%M)"
NAME="devicecare-${VERSION}"
STAGE="$(mktemp -d)/${NAME}"
OUT_DIR="$ROOT/storage/releases"
mkdir -p "$STAGE" "$OUT_DIR"

echo "==> Building frontend assets"
npm run build >/dev/null

echo "==> Copying tracked + new (non-ignored) files"
git ls-files --cached --others --exclude-standard -z \
  | grep -zvE '^(project-ai-kit/|project-ai-kit\.zip$|tests/|node_modules/|\.github/|scripts/|tools/|stubs/|docs/|test-results/|playwright\.config\.ts|phpunit\.xml|phpstan\.neon|composer\.phar|\.env($|\.)|storage/)' \
  | while IFS= read -r -d '' f; do
      [ -e "$f" ] || continue
      mkdir -p "$STAGE/$(dirname "$f")"
      cp -p "$f" "$STAGE/$f"
    done
cp .env.production.example .env.staging.example "$STAGE/" 2>/dev/null || true

echo "==> Source catalog import data"
mkdir -p "$STAGE/docs/business-content"
cp docs/business-content/*.json "$STAGE/docs/business-content/"

mkdir -p "$STAGE/tests/ai-evals"
cp tests/ai-evals/cases.json "$STAGE/tests/ai-evals/"

echo "==> Built assets"
rm -rf "$STAGE/public/build" && cp -R public/build "$STAGE/public/build"
[ -d public/css/filament ] && mkdir -p "$STAGE/public/css" && cp -R public/css/filament "$STAGE/public/css/"
[ -d public/js/filament ] && mkdir -p "$STAGE/public/js" && cp -R public/js/filament "$STAGE/public/js/"
rm -f "$STAGE/public/hot" "$STAGE/public/storage"

echo "==> Empty storage skeleton"
for d in app/public framework/cache/data framework/sessions framework/views logs; do
  mkdir -p "$STAGE/storage/$d"; touch "$STAGE/storage/$d/.gitkeep"
done
rm -f "$STAGE"/bootstrap/cache/*.php

echo "==> Production PHP dependencies"
( cd "$STAGE" && $COMPOSER install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts --quiet )
( cd "$STAGE" && "$PHP_ABS" artisan package:discover --ansi >/dev/null 2>&1 || true )
rm -f "$STAGE"/bootstrap/cache/*.php
rm -f "$STAGE"/storage/logs/*.log

echo "==> Zipping"
ZIP="$OUT_DIR/${NAME}.zip"
rm -f "$ZIP"
( cd "$(dirname "$STAGE")" && zip -qr "$ZIP" "$NAME" )
rm -rf "$(dirname "$STAGE")"

echo "==> Release ready: $ZIP ($(du -h "$ZIP" | cut -f1))"
