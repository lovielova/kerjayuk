# syntax=docker/dockerfile:1

# ---------- Stage 1: build (install dependency + dev tools) ----------
FROM composer:2 AS build
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --optimize



# ---------- Stage 2: test (dijalankan Jenkins: --target test) ----------
FROM build AS test
RUN cp .env.example .env && php artisan key:generate \
 && php artisan test

# ---------- Stage 3: dependency produksi (tanpa dev tools) ----------
FROM build AS prod-vendor
RUN composer install --no-dev --no-interaction --no-scripts --optimize-autoloader
RUN rm -f bootstrap/cache/*.php
# ---------- Stage 4: runtime ----------
FROM php:8.3-apache AS runtime
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    /etc/apache2/conf-available/*.conf
COPY docker/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
WORKDIR /var/www/html
COPY --from=prod-vendor /app /var/www/html
RUN mkdir -p storage/app/private storage/framework/cache storage/framework/sessions \
             storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
