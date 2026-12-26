#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env
composer install --no-interaction --no-progress
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --ansi
if grep -q '^REVERB_APP_SECRET=$' .env; then
    sed -i "s/^REVERB_APP_SECRET=$/REVERB_APP_SECRET=$(php -r 'echo bin2hex(random_bytes(32));')/" .env
fi
php artisan migrate --force --ansi
