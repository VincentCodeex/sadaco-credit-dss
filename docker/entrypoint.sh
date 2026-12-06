#!/usr/bin/env bash
set -euo pipefail

export PORT="${PORT:-10000}"

# Render Nginx config with Render's dynamic $PORT
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf

# Ensure runtime directories are owned by www-data
mkdir -p /var/www/html/storage/framework/{cache/data,sessions,views} \
         /var/www/html/storage/logs \
         /var/www/html/storage/app/private \
         /var/www/html/sadaco-ml/artifacts
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/sadaco-ml/artifacts

# Train initial clearly-labeled dev synthetic artifact if none exists yet
if [ ! -f /var/www/html/sadaco-ml/artifacts/active.json ]; then
    echo "[entrypoint] Training initial development-only XGBoost+SHAP artifact..."
    su -s /bin/sh www-data -c "cd /var/www/html/sadaco-ml && /var/www/html/sadaco-ml/.venv/bin/python -m app.train_cli --synthetic-dev --samples 400 >/dev/null"
fi

# Run migrations and idempotent default seeders with brief PostgreSQL cold-boot retry
if [ "${RUN_MIGRATIONS_ON_BOOT:-true}" = "true" ]; then
    echo "[entrypoint] Running Laravel migrations and idempotent seeders..."
    for attempt in 1 2 3 4 5; do
        if php /var/www/html/artisan migrate --force --no-interaction; then
            break
        fi
        echo "[entrypoint] Database not ready yet (attempt ${attempt}/5); retrying in 3s..."
        sleep 3
    done
    php /var/www/html/artisan db:seed --force --no-interaction
fi

# Optimize Laravel caches for production
php /var/www/html/artisan config:cache
php /var/www/html/artisan route:cache
php /var/www/html/artisan view:cache

echo "[entrypoint] Starting PHP-FPM, Internal FastAPI (127.0.0.1:8001), and Nginx on port ${PORT}..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/sadaco.conf
