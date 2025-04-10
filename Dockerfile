#FROM php:8.3-fpm

## Installation des dépendances système
#RUN apt-get update && apt-get install -y \
#    libpng-dev \
#    libjpeg-dev \
#    libfreetype6-dev \
#    git \
#    unzip \
#    libpq-dev \
#    && docker-php-ext-configure gd --with-freetype --with-jpeg \
#    && docker-php-ext-install gd pdo pdo_pgsql
#
## Copier les fichiers de l'application
#WORKDIR /app
#COPY . .
#
## Installer Composer
#COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
