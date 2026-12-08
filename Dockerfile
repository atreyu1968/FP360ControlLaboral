FROM php:8.3-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev mariadb-client qrencode curl \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j2 pdo_mysql zip gd \
    && rm -rf /var/lib/apt/lists/* \
    && php -r 'foreach(["pdo_mysql","mbstring","zip","xml","gd","curl","openssl"] as $e) {if(!extension_loaded($e)) exit(1);}'
WORKDIR /opt/fp360
COPY public/ public/
COPY src/ src/
COPY scripts/ scripts/
COPY database/ database/
COPY docker/ docker/
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN printf '%s\n' 'upload_max_filesize=10M' 'post_max_size=12M' 'display_errors=Off' 'log_errors=On' > /usr/local/etc/php/conf.d/fp360.ini \
    && install -d -m 700 -o www-data -g www-data /var/lib/fp360-control-laboral/documents \
    && apache2ctl configtest
EXPOSE 80
