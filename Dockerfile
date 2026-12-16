FROM php:8.2-apache

# Aktifkan mod_rewrite & instal ekstensi MySQL + Intl
RUN a2enmod rewrite \
    && apt-get update && apt-get install -y libicu-dev \
    && docker-php-ext-install mysqli pdo_mysql intl \
    && rm -rf /var/lib/apt/lists/*

# Ubah DocumentRoot ke folder public/ CodeIgniter 4
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf

# Salin seluruh kode proyek ke dalam container
COPY . /var/www/html/

# Atur izin folder writable
RUN chown -R www-data:www-data /var/www/html/writable