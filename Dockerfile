FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_mysql mysqli

RUN a2enmod rewrite
RUN a2enmod headers

RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

RUN echo 'SetEnvIf X-API-Key "(.*)" HTTP_X_API_KEY=$1' >> /etc/apache2/conf-available/custom-headers.conf
RUN echo 'RequestHeader set X-API-Key "%{HTTP_X_API_KEY}e" env=HTTP_X_API_KEY' >> /etc/apache2/conf-available/custom-headers.conf
RUN a2enconf custom-headers

WORKDIR /var/www/html

COPY app/ .

RUN chown -R www-data:www-data /var/www/html
RUN chmod -R 755 /var/www/html
