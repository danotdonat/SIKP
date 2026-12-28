FROM php:8.4-fpm-alpine

# Dependensi sistem minimum + postgresql-client untuk perintah sikp:backup (pg_dump)
RUN apk add --no-cache \
    bash \
    curl \
    postgresql-client \
    libzip-dev \
    libpq-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    icu-dev \
    oniguruma-dev

# Ekstensi PHP yang dibutuhkan Laravel 13, PostgreSQL, DomPDF, XLSX ZipArchive, dan Queue Worker
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions \
    pdo_pgsql \
    pgsql \
    zip \
    gd \
    mbstring \
    bcmath \
    intl \
    pcntl \
    opcache && \
    rm -f /usr/local/bin/install-php-extensions

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Batas upload 15M (cukup untuk impor Excel 10 MB dan lampiran berkas 5 MB)
RUN printf "upload_max_filesize=15M\npost_max_size=16M\nmemory_limit=256M\nmax_execution_time=120\n" \
    > /usr/local/etc/php/conf.d/sikp.ini

WORKDIR /var/www/html

# Pasang dependensi Composer produksi terlebih dulu agar memanfaatkan cache layer Docker
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts

# Salin kode backend
COPY backend/ ./
RUN composer dump-autoload --optimize --no-dev && \
    mkdir -p storage/app/private storage/app/public storage/app/backups \
             storage/framework/cache/data storage/framework/sessions storage/framework/views \
             storage/logs bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache

COPY docker/backend/entrypoint.sh /usr/local/bin/sikp-entrypoint.sh
RUN chmod +x /usr/local/bin/sikp-entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["sikp-entrypoint.sh"]
CMD ["php-fpm"]
