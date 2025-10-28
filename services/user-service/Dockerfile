# Multi-stage build for Laravel 12 User Service
FROM php:8.2-fpm-alpine AS base

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libxml2-dev \
    zip \
    unzip \
    oniguruma-dev \
    libzip-dev \
    postgresql-dev \
    icu-dev \
    freetype-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    libxpm-dev \
    imagemagick-dev \
    imagemagick

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp --with-xpm \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        mbstring \
        xml \
        ctype \
        json \
        bcmath \
        intl \
        zip \
        gd \
        pcntl

# Install ImageMagick extension
RUN apk add --no-cache $PHPIZE_DEPS \
    && pecl install imagick \
    && docker-php-ext-enable imagick

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy composer files
COPY composer.json composer.lock ./

# Install PHP dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Copy application code
COPY . .

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache

# Production stage
FROM base AS production

# Install additional production dependencies
RUN apk add --no-cache \
    nginx \
    supervisor \
    redis \
    rabbitmq-c \
    elasticsearch

# Copy nginx configuration
COPY docker/nginx.conf /etc/nginx/nginx.conf

# Copy supervisor configuration
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Copy PHP-FPM configuration
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf

# Copy PHP configuration
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini

# Create necessary directories
RUN mkdir -p /var/log/nginx \
    && mkdir -p /var/log/php-fpm \
    && mkdir -p /var/log/supervisor \
    && mkdir -p /var/run/nginx \
    && mkdir -p /var/run/php-fpm \
    && mkdir -p /var/www/html/storage/app/public \
    && mkdir -p /var/www/html/storage/app/avatars

# Set permissions
RUN chown -R www-data:www-data /var/log \
    && chown -R www-data:www-data /var/run \
    && chown -R www-data:www-data /var/www/html/storage

# Expose port
EXPOSE 8002

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 \
    CMD curl -f http://localhost:8002/health || exit 1

# Start supervisor
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

# Development stage
FROM base AS development

# Install development dependencies
RUN composer install --optimize-autoloader --no-interaction --no-progress

# Install Xdebug
RUN apk add --no-cache $PHPIZE_DEPS \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug

# Copy development PHP configuration
COPY docker/php-dev.ini /usr/local/etc/php/conf.d/xdebug.ini

# Expose port
EXPOSE 8002

# Start PHP development server
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8002"]

# Testing stage
FROM base AS testing

# Install testing dependencies
RUN composer install --optimize-autoloader --no-interaction --no-progress

# Install testing tools
RUN apk add --no-cache \
    postgresql-client \
    curl \
    jq \
    elasticsearch

# Copy testing configuration
COPY docker/php-test.ini /usr/local/etc/php/conf.d/testing.ini

# Set up testing environment
RUN php artisan key:generate --env=testing

# Run tests
CMD ["php", "artisan", "test"]
