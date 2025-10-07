# Use official PHP image with Apache
FROM php:8.2-apache

# Set working directory
WORKDIR /var/www/html

# Copy project files into the container
COPY . /var/www/html/

# Enable recommended Apache modules
RUN a2enmod rewrite

# Set proper file permissions (optional)
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Expose the default web port
EXPOSE 80

# Start Apache (handled by the base image)
CMD ["apache2-foreground"]
