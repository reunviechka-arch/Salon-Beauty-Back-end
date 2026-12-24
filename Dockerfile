FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
        nginx \
        postgresql-dev \
        libzip-dev \
        oniguruma-dev \
        icu-dev \
        curl \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        mbstring \
        bcmath \
        intl \
        opcache \
        zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .

RUN composer dump-autoload --optimize \
    && mkdir -p /run/nginx /var/log/nginx \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod +x /var/www/html/docker/start.sh

COPY docker/nginx.conf /etc/nginx/http.d/default.conf

ENV PORT=10000
EXPOSE 10000

CMD ["/var/www/html/docker/start.sh"]