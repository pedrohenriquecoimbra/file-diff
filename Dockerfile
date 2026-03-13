# Use Alpine Linux for minimal size
FROM php:8.2-fpm-alpine

# Install nginx and git
RUN apk add --no-cache nginx git curl

# Create app directory
RUN mkdir -p /var/www/html

# Copy application files (HTML only)
COPY index.html diff.php /var/www/html/
COPY static/ /var/www/html/static/

# Set proper permissions
RUN chown -R www-data:www-data /var/www/html && \
    chmod -R 755 /var/www/html

# Create socket directory
RUN mkdir -p /var/run/php

# Copy nginx config
COPY nginx.conf /etc/nginx/nginx.conf

# Copy PHP-FPM config
COPY php-fpm.conf /usr/local/etc/php-fpm.d/www.conf

# Expose port
EXPOSE 80

# Start nginx only
ENTRYPOINT [ "sh", "-c", "php-fpm -F & nginx -g 'daemon off;'"]