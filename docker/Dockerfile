# jttends — image locale : PHP 8.3 + Apache (proche de l'hébergement Hostinger)
FROM php:8.3-apache

# Extensions : PDO MySQL, GD (JPEG/PNG/WebP), EXIF (orientation des photos). mbstring et fileinfo sont incluses.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd exif \
    && rm -rf /var/lib/apt/lists/*

# Apache : racine web = public/, .htaccess actif (réécriture d'URL)
RUN a2enmod rewrite headers expires \
    && sed -ri 's#DocumentRoot /var/www/html#DocumentRoot /var/www/app/public#' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/app/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/jttends.conf \
    && a2enconf jttends

COPY docker/php.ini /usr/local/etc/php/conf.d/jttends.ini

WORKDIR /var/www/app
