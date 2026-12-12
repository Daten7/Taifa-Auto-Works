# syntax=docker/dockerfile:1
# Taifa Auto Works: production image (PHP 8.6 + Apache, Debian bookworm)

# ---- 1. Dependencies -------------------------------------------------------
FROM php:8.6-apache-bookworm AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist
COPY src ./src
RUN composer dump-autoload --no-dev --classmap-authoritative

# ---- 2. Runtime ------------------------------------------------------------
FROM php:8.6-apache-bookworm

# pdo_sqlite ships with the base image, and OPcache is built into PHP since 8.5
# (installing it again fails). Add MySQL/MariaDB support only.
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers expires deflate \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-carekar.ini"
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/carekar-entrypoint

WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN chmod 755 /var/www/html \
    && mkdir -p storage/database storage/logs storage/sessions \
    && chown -R www-data:www-data storage \
    && chmod +x /usr/local/bin/carekar-entrypoint

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SEED_DEMO_DATA=false

VOLUME ["/var/www/html/storage"]
EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -fsS http://127.0.0.1/health || exit 1

ENTRYPOINT ["carekar-entrypoint"]
CMD ["apache2-foreground"]
