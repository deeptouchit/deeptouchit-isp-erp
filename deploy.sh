#!/bin/bash
# DeepTouch ISP-ERP Automated Deployment Script
# Repository: https://github.com/deeptouchit/deeptouchit-isp-erp.git

set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="${DEPLOY_APP_DIR:-$SCRIPT_DIR}"
BRANCH="${DEPLOY_BRANCH:-main}"

echo "================================================="
echo "🚀 Starting DeepTouch ISP-ERP Deployment: $(date)"
echo "📁 Application Directory: $APP_DIR"
echo "🌿 Branch: $BRANCH"
echo "================================================="

cd "$APP_DIR"

# Serialize deployments before changing code, maintenance mode or permissions.
umask 0022
exec 9>"$APP_DIR/storage/framework/deploy.lock"
flock -w 300 9 || { echo "Deployment lock timed out" >&2; exit 1; }

# Enable maintenance mode during deployment & ensure it comes back up on exit
echo "🚧 Putting application into maintenance mode..."
php artisan down --retry=60 2>/dev/null || true
trap 'php artisan up 2>/dev/null || true' EXIT

# 1. Pull latest changes
echo "📦 Pulling latest commits from GitHub origin/$BRANCH..."
git -c safe.directory="$APP_DIR" fetch --all --prune
git -c safe.directory="$APP_DIR" checkout -f "$BRANCH"
git -c safe.directory="$APP_DIR" reset --hard "origin/$BRANCH"

# 2. Install PHP dependencies
echo "📦 Installing Composer dependencies..."
if command -v composer &> /dev/null; then
    # Keep Composer scripts disabled until Laravel's package manifest is rebuilt.
    if [ -d "$APP_DIR/vendor" ]; then
        find -P "$APP_DIR/vendor" -type d -exec chmod u+rwx {} +
        find -P "$APP_DIR/vendor" -type f -exec chmod u+rw {} +
    fi
    composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader
    composer dump-autoload --no-dev --no-scripts --no-interaction --optimize
    rm -f "$APP_DIR/bootstrap/cache/packages.php" "$APP_DIR/bootstrap/cache/services.php"
    php artisan package:discover --ansi
fi

# 3. Build frontend
echo "⚡ Installing NPM packages & building Vite assets..."
if command -v npm &> /dev/null; then
    npm ci --ignore-scripts --no-audit --no-fund
    npm run build
fi

# 4. Run migrations
echo "🗄️ Running database migrations..."
php artisan migrate --force

# 5. Optimize caches
echo "🧹 Optimizing Laravel caches..."
php artisan optimize:clear
rm -f "$APP_DIR/storage/framework/views"/*.php 2>/dev/null || true

# 6. Storage link
echo "🔗 Ensuring storage link exists..."
php artisan storage:link 2>/dev/null || true

# 7. Update file permissions
echo "🔒 Updating directory permissions..."
# Ownership is established by the server operator; do not change it on every webhook.
# Optional explicit values support deployments run by a provisioning account.
if [ -n "${DEPLOY_OWNER:-}" ] && [ -n "${DEPLOY_GROUP:-}" ]; then
    sudo -n chown -R "$DEPLOY_OWNER:$DEPLOY_GROUP" "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
fi
find "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" -type d -user "$(id -un)" -exec chmod 2770 {} +
find "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" -type f -user "$(id -un)" -exec chmod 0660 {} +

# 8. Reload web services (if root/sudo available)
echo "🔄 Reloading web services..."
sudo -n systemctl reload php8.4-fpm 2>/dev/null || sudo -n systemctl reload php8.3-fpm 2>/dev/null || sudo -n systemctl reload php8.2-fpm 2>/dev/null || true
sudo -n systemctl reload nginx 2>/dev/null || true

# 9. Restart queue workers
php artisan queue:restart 2>/dev/null || true

# 10. Bring application back up
echo "✨ Bringing application out of maintenance mode..."
php artisan up 2>/dev/null || true

echo "================================================="
echo "✅ DeepTouch ISP-ERP deployment completed successfully at $(date)"
echo "================================================="
