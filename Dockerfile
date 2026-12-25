FROM php:8.2-fpm

# Nginx + ekstensi PHP yang dipakai aplikasi (cURL untuk MikroTik REST API)
RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx curl libcurl4-openssl-dev \
    && docker-php-ext-install curl \
    && rm -rf /var/lib/apt/lists/*

# Konfigurasi PHP: zona waktu & proteksi dasar
RUN { \
        echo 'date.timezone = Asia/Jakarta'; \
        echo 'expose_php = Off'; \
        echo 'display_errors = Off'; \
        echo 'log_errors = On'; \
        echo 'session.use_strict_mode = 1'; \
        echo 'session.cookie_httponly = 1'; \
    } > /usr/local/etc/php/conf.d/mikreman.ini

# Salin aplikasi
COPY . /var/www/html

# Folder config (tempat database SQLite mikreman.sqlite dibuat saat runtime)
RUN mkdir -p /var/www/html/config \
    && chown -R www-data:www-data /var/www/html \
    && chmod 700 /var/www/html/config

# Data runtime harus di volume persisten, bukan di layer container
VOLUME ["/var/www/html/config"]

# Ganti konfigurasi nginx default
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
RUN rm -f /etc/nginx/sites-enabled/default

EXPOSE 80

# Jalankan PHP-FPM (daemon) lalu nginx di foreground
CMD ["sh", "-c", "php-fpm -D && exec nginx -g 'daemon off;'"]
