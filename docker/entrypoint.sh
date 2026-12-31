#!/bin/sh
set -e

# ==============================================================================
# Entrypoint SIPENDAMPING — dijalankan saat container pertama kali start
# ==============================================================================

echo "[entrypoint] Starting SIPENDAMPING..."

# Pastikan direktori storage ada dan punya permission benar
mkdir -p storage/framework/sessions \
         storage/framework/views \
         storage/framework/cache/data \
         storage/app/public/eggs \
         storage/app/public/visits \
         storage/logs \
         bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# Pastikan symlink public/storage tersedia untuk bukti foto
if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction 2>/dev/null || true
fi

# Optimize Laravel (cache config, routes, views)
echo "[entrypoint] Optimizing Laravel..."
php artisan config:cache --no-interaction
php artisan route:cache  --no-interaction
php artisan view:cache   --no-interaction

# Jalankan migrasi database secara otomatis
echo "[entrypoint] Running database migrations..."
php artisan migrate --force --no-interaction

echo "[entrypoint] Starting services via supervisord..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
