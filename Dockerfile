FROM php:8.3-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libonig-dev libxml2-dev libcurl4-openssl-dev \
    mariadb-client qrencode curl ca-certificates openssl util-linux \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring zip gd curl dom \
 && rm -rf /var/lib/apt/lists/*
WORKDIR /opt/fp360
COPY src/ src/
COPY public/ public/
COPY database/ database/
COPY scripts/ scripts/
COPY tests/ tests/
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/fp360.ini
COPY docker/entrypoint.sh /usr/local/bin/fp360-entrypoint
RUN chmod 755 /usr/local/bin/fp360-entrypoint \
 && find src public scripts -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null \
 && for t in tests/*_test.php; do php "$t" || exit 1; done
EXPOSE 80
ENTRYPOINT ["/usr/local/bin/fp360-entrypoint"]
