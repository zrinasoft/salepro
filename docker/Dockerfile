FROM php:8.2.0-fpm

# Update System
RUN apt update -y && apt upgrade -y

# Install required system dependencies
RUN apt install -y libicu-dev libjpeg-dev libpng-dev libfreetype6-dev zip unzip libzip-dev

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd intl zip pdo_mysql

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php && mv composer.phar /usr/local/bin/composer

# Set working directory
WORKDIR /var/www/html

EXPOSE 9000
