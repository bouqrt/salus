FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci --ignore-scripts
COPY resources resources
COPY *.config.js ./
RUN npm run build

FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends unzip libpq-dev libonig-dev libsqlite3-dev \
    && docker-php-ext-install pdo_mysql pdo_pgsql mbstring opcache \
    && a2enmod rewrite headers \
    && sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' '<Directory /var/www/html/public>' 'AllowOverride All' 'Options -Indexes' '</Directory>' 'Header always set X-Content-Type-Options nosniff' 'Header always set X-Frame-Options SAMEORIGIN' > /etc/apache2/conf-enabled/salus.conf \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=frontend /app/public/build public/build
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync
RUN mkdir -p storage/framework/cache/data storage/framework/views storage/framework/sessions storage/logs storage/app/private bootstrap/cache \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 80
CMD ["sh","docker/start.sh"]
