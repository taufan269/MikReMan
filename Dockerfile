FROM php:8.2-apache

# Extensions yang dipakai aplikasi (cURL untuk MikroTik REST API, openssl sudah built-in)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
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

# Folder config (tempat config.json.enc + encryption.key dibuat saat runtime)
RUN mkdir -p /var/www/html/config \
    && chown -R www-data:www-data /var/www/html \
    && chmod 700 /var/www/html/config

# Blokir akses web langsung ke folder config dan file tersembunyi
RUN { \
        echo '<Directory /var/www/html/config>'; \
        echo '    Require all denied'; \
        echo '</Directory>'; \
        echo '<FilesMatch "^\.">'; \
        echo '    Require all denied'; \
        echo '</FilesMatch>'; \
    } > /etc/apache2/conf-available/mikreman.conf \
    && a2enconf mikreman \
    && a2enmod headers \
    && echo 'ServerName localhost' >> /etc/apache2/apache2.conf

EXPOSE 80

# Pastikan folder config di volume tetap bisa ditulis www-data
CMD ["apache2-foreground"]
