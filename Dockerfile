FROM php:8.2-apache-bookworm

RUN docker-php-ext-install mysqli

WORKDIR /var/www/html
COPY . .
RUN mkdir -p librarian/books_image \
    && chown -R www-data:www-data librarian/books_image

EXPOSE 80
