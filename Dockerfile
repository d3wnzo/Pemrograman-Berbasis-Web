FROM php:8.2-apache

# Aktifkan mod_rewrite & instal ekstensi MySQL + Intl + unzip/git untuk Composer
RUN a2enmod rewrite \
    && apt-get update && apt-get install -y libicu-dev unzip git curl \
    && docker-php-ext-install mysqli pdo_mysql intl \
    && rm -rf /var/lib/apt/lists/*

# Instal Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Ubah DocumentRoot ke folder public/ CodeIgniter 4
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Salin seluruh kode proyek ke dalam container
COPY . /var/www/html/

# Instal dependensi vendor jika composer.json tersedia
RUN if [ -f /var/www/html/composer.json ]; then composer install --no-interaction --prefer-dist --optimize-autoloader; fi

# Atur izin folder writable dan vendor
RUN chown -R www-data:www-data /var/www/html/writable /var/www/html/vendor