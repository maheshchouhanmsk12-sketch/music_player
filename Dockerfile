FROM php:8.2-apache

# Install system dependencies for gd, zip, and SSL certificates
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql gd zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Increase PHP upload limits for audio files
RUN { \
    echo "upload_max_filesize = 50M"; \
    echo "post_max_size = 55M"; \
    echo "memory_limit = 256M"; \
    echo "max_execution_time = 120"; \
} > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html

# Copy application source into Apache DocumentRoot
COPY music_player/music_player/ /var/www/html/

# Ensure writable media directories
RUN mkdir -p /var/www/html/audio /var/www/html/images \
    && chown -R www-data:www-data /var/www/html/audio /var/www/html/images \
    && chmod -R 775 /var/www/html/audio /var/www/html/images

# Copy and prepare startup script
COPY start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
