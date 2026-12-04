FROM php:8.2-apache-bookworm

# pdo_mysql untuk database, gd (dengan WebP/JPEG) untuk memproses sampul, opcache untuk performa.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd opcache \
    && apt-get purge -y --auto-remove libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && apt-get install -y --no-install-recommends libjpeg62-turbo libpng16-16 libwebp7 \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod headers expires deflate \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-perpusku.ini"
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/perpusku-entrypoint

WORKDIR /var/www/html
COPY . .

RUN sed -i 's/\r$//' /usr/local/bin/perpusku-entrypoint \
    && chmod +x /usr/local/bin/perpusku-entrypoint \
    && mkdir -p storage/covers \
    && chown -R www-data:www-data storage

ENTRYPOINT ["perpusku-entrypoint"]
CMD ["apache2-foreground"]
EXPOSE 80
