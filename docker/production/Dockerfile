FROM php:8.3-fpm-alpine

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

RUN apk add --no-cache \
        nginx \
        gettext \
        postgresql-client \
        zlib \
        libzip \
        libpng \
        libjpeg-turbo \
        postgresql-libs \
    && apk add --no-cache --virtual .build-deps \
        zlib-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        postgresql-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        opcache \
        zip \
        gd \
        bcmath \
        pgsql \
        pdo_pgsql \
    && (php -m | grep -iq '^fileinfo$' || docker-php-ext-install -j"$(nproc)" fileinfo) \
    && apk del .build-deps

RUN { \
      echo 'expose_php = Off'; \
      echo 'memory_limit = 256M'; \
      echo 'upload_max_filesize = 16M'; \
      echo 'post_max_size = 20M'; \
      echo 'max_file_uploads = 20'; \
      echo 'opcache.enable = 1'; \
      echo 'opcache.validate_timestamps = 0'; \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
    } > /usr/local/etc/php/conf.d/pandata.ini

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

COPY . .

RUN composer dump-autoload --no-dev --optimize \
    && rm -f /etc/nginx/http.d/default.conf \
    && cp /app/docker/production/nginx.conf.template /etc/nginx/http.d/pandata.conf.template \
    && tr -d '\r' < /app/docker/production/entrypoint.sh > /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /app/public/uploads/avatars /app/public/uploads/clubs /app/storage/logs /run/nginx \
    && chown -R www-data:www-data /app/public/uploads /app/storage

ENV PORT=8080
ENV APP_ENV=production
EXPOSE 8080

CMD ["/usr/local/bin/entrypoint.sh"]
