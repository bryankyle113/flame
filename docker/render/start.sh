#!/bin/sh
set -eu

PORT="${PORT:-8080}"

# Render exposes the public URL. Use it for CLI URL generation before the
# configuration is cached.
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:8080}}"

# Render assigns the public port at runtime, so nginx must listen on it.
sed "s/__PORT__/${PORT}/g" /etc/nginx/flame-nginx.conf.template > /etc/nginx/http.d/default.conf

# Runtime directories may sit on a freshly mounted persistent disk.
mkdir -p \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Rebuild the package manifest in case the image was built without it.
php artisan package:discover --ansi --no-interaction

# Wait for the database, then apply any pending migrations.
attempt=1
until php artisan migrate --force --no-interaction; do
    if [ "$attempt" -ge 12 ]; then
        echo "ERROR: database migrations failed after ${attempt} attempts." >&2
        exit 1
    fi
    echo "Database unavailable (attempt ${attempt}/12); retrying in 5 seconds..." >&2
    attempt=$((attempt + 1))
    sleep 5
done

# Idempotent reference data and the optional initial Officer account.
php artisan db:seed --class=ProductionSeeder --force --no-interaction

# Cache configuration and Blade views. Route caching is skipped because the
# root route uses a closure.
php artisan config:cache --no-interaction
php artisan view:cache --no-interaction

exec /usr/bin/supervisord -c /etc/supervisord.conf
