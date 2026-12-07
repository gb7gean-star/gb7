FROM php:7.4-apache

# Apache rewrite (o .htaccess do CodeIgniter depende dele)
RUN a2enmod rewrite

# Extensoes que o painel usa: MySQL, GD (imagens), zip, intl, curl, mbstring
RUN apt-get update && apt-get install -y \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install mysqli pdo_mysql gd mbstring curl zip intl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# PHP 7.4 com limites generosos para uploads do painel
RUN echo "upload_max_filesize = 20M" >> /usr/local/etc/php/conf.d/painel.ini \
    && echo "post_max_size = 20M" >> /usr/local/etc/php/conf.d/painel.ini \
    && echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/painel.ini \
    && echo "max_execution_time = 120" >> /usr/local/etc/php/conf.d/painel.ini

COPY . /var/www/html/

# Pastas que o painel precisa escrever (cache e uploads)
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/app/cache /var/www/html/assets/uploads

EXPOSE 80
