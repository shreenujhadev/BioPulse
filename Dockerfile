FROM php:8.2-apache

# Install mysqli extension (curl is already included in php:8.2-apache)
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli \
    && a2enmod rewrite headers

# Production PHP hardening
RUN printf '%s\n' \
    'expose_php = Off' \
    'display_errors = Off' \
    'log_errors = On' \
    'error_log = /dev/stderr' \
    'session.cookie_httponly = 1' \
    'session.use_strict_mode = 1' \
    'session.use_only_cookies = 1' \
    'upload_max_filesize = 2M' \
    'post_max_size = 4M' \
    > /usr/local/etc/php/conf.d/biopulse-prod.ini

# Copy application source
COPY . /var/www/html/

# Restrict direct HTTP access to internal directories, scripts, docs, SQL, and dotfiles
# and configure branded custom error pages (400, 401, 403, 404, 405, 429, 500, 503).
RUN printf '%s\n' \
    '<DirectoryMatch "^/var/www/html/(config|database|includes|views|scripts|docs)(/|$)">' \
    '    Require all denied' \
    '</DirectoryMatch>' \
    '<FilesMatch "\.(sql|md|log|bak|env|sh|gz)$">' \
    '    Require all denied' \
    '</FilesMatch>' \
    '<FilesMatch "\.(css|js)$">' \
    '    Header set Cache-Control "public, max-age=0, must-revalidate"' \
    '</FilesMatch>' \
    'ErrorDocument 400 /error.php?code=400' \
    'ErrorDocument 401 /error.php?code=401' \
    'ErrorDocument 403 /error.php?code=403' \
    'ErrorDocument 404 /error.php?code=404' \
    'ErrorDocument 405 /error.php?code=405' \
    'ErrorDocument 429 /error.php?code=429' \
    'ErrorDocument 500 /error.php?code=500' \
    'ErrorDocument 503 /error.php?code=503' \
    'ServerTokens Prod' \
    'ServerSignature Off' \
    > /etc/apache2/conf-available/biopulse.conf \
    && a2enconf biopulse

# Ensure Apache serves index.php first
RUN printf '%s\n' 'DirectoryIndex index.php index.html' > /etc/apache2/conf-available/dirindex.conf \
    && a2enconf dirindex

# Startup script: bind Apache to Railway's $PORT, initialize/migrate schema idempotently, start Apache
RUN printf '%s\n' \
    '#!/bin/sh' \
    'set -e' \
    'PORT="${PORT:-80}"' \
    'sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf' \
    'sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf' \
    'php /var/www/html/database/init_db.php || true' \
    'exec apache2-foreground' \
    > /usr/local/bin/biopulse-entrypoint.sh \
    && chmod +x /usr/local/bin/biopulse-entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/biopulse-entrypoint.sh"]
