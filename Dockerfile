FROM php:8.2-apache

# Install mysqli extension (curl is already included in php:8.2-apache)
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli \
    && a2enmod rewrite headers

# Copy application source
COPY . /var/www/html/

# Restrict direct HTTP access to internal PHP directories, SQL files, and dotfiles
RUN printf '%s\n' \
    '<DirectoryMatch "^/var/www/html/(config|database|includes|views)(/|$)">' \
    '    Require all denied' \
    '</DirectoryMatch>' \
    '<FilesMatch "\.(sql|md|log|bak|env)$">' \
    '    Require all denied' \
    '</FilesMatch>' \
    'ServerTokens Prod' \
    'ServerSignature Off' \
    > /etc/apache2/conf-available/biopulse.conf \
    && a2enconf biopulse

# Ensure Apache serves index.php first
RUN printf '%s\n' 'DirectoryIndex index.php index.html' > /etc/apache2/conf-available/dirindex.conf \
    && a2enconf dirindex

# Startup script: bind Apache to Railway's $PORT, initialize schema idempotently, and start Apache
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
