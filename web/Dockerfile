FROM php:8.0-apache

# Install dependencies for mbstring
RUN apt-get update && apt-get install -y libonig-dev && \
    docker-php-ext-install pdo pdo_mysql mbstring

# Increase upload limits
RUN echo "upload_max_filesize = 100M" > /usr/local/etc/php/conf.d/uploads.ini && \
    echo "post_max_size = 110M" >> /usr/local/etc/php/conf.d/uploads.ini && \
    echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/uploads.ini

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Set permissions for uploads
RUN mkdir -p /var/www/html/uploads/videos && \
    chmod -R 777 /var/www/html/uploads

# Set working directory
WORKDIR /var/www/html
