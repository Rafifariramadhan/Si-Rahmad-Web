FROM php:8.2-apache

# Install PDO MySQL extension and enable mod_rewrite
RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite

# Configure AllowOverride All so .htaccess rules (e.g., uploads/.htaccess) are enforced
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Copy application source
COPY . /var/www/html/

# Ensure upload directories exist and are writable by Apache
RUN mkdir -p /var/www/html/uploads/attachments /var/www/html/uploads/equipment \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

# Default container base URL is root domain (override via env var if deploying in a subfolder)
ENV APP_BASE_URL=""
ENV APP_TIMEZONE="Asia/Jakarta"

EXPOSE 80

# Bind Apache dynamically to $PORT when provided by platforms like Railway/Render
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
