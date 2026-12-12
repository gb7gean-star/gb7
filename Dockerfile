FROM php:7.4-apache

# Apache rewrite (o .htaccess do CodeIgniter depende dele)
RUN a2enmod rewrite

# O Debian bullseye foi para o arquivo: os espelhos normais retornam 404.
# Aponta o apt para archive.debian.org e ignora a validade do Release.
RUN sed -i 's|http://deb.debian.org|http://archive.debian.org|g; s|http://security.debian.org|http://archive.debian.org/debian-security|g' /etc/apt/sources.list \
    && sed -i '/bullseye-updates/d' /etc/apt/sources.list \
    && apt-get update -o Acquire::Check-Valid-Until=false && apt-get install -y \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libcurl4-openssl-dev \
        ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install mysqli pdo_mysql gd mbstring curl zip intl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# PHP 7.4 com limites generosos para uploads do painel
# (mídia única até 45 MB e upload em lote da fila automática do VIP BOT)
RUN echo "upload_max_filesize = 50M" >> /usr/local/etc/php/conf.d/painel.ini \
    && echo "post_max_size = 250M" >> /usr/local/etc/php/conf.d/painel.ini \
    && echo "memory_limit = 512M" >> /usr/local/etc/php/conf.d/painel.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/painel.ini \
    && echo "max_file_uploads = 50" >> /usr/local/etc/php/conf.d/painel.ini

COPY . /var/www/html/

# Pastas que o painel precisa escrever (cache e uploads)
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/app/cache /var/www/html/assets/uploads

EXPOSE 80
