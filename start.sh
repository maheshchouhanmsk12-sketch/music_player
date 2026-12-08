#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's dynamic $PORT
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Enable AllowOverride All so .htaccess works inside /var/www/html
if grep -q "<Directory /var/www/>" /etc/apache2/apache2.conf; then
    sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf
fi

# Reverse proxy fix: prevent Apache from appending internal port (e.g. :10000) on redirects
cat <<'EOF' > /etc/apache2/conf-available/render-proxy.conf
ServerName localhost
UseCanonicalName Off
UseCanonicalPhysicalPort Off
EOF
a2enconf render-proxy >/dev/null 2>&1 || true

# Ensure media upload directories remain writable
mkdir -p /var/www/html/audio /var/www/html/images
chown -R www-data:www-data /var/www/html/audio /var/www/html/images
chmod -R 775 /var/www/html/audio /var/www/html/images

exec apache2-foreground
