FROM composer:2 AS dependencies

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader

FROM php:8.2-apache

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite headers

WORKDIR /var/www/html
COPY . .
COPY --from=dependencies /app/vendor ./vendor
COPY bin/docker-entrypoint.sh /usr/local/bin/ralahpets-entrypoint

RUN chmod +x /usr/local/bin/ralahpets-entrypoint \
    && mkdir -p storage/logs assets/uploads/media \
    && chown -R www-data:www-data storage assets/uploads

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_TIMEZONE=America/Lima

EXPOSE 80

ENTRYPOINT ["ralahpets-entrypoint"]
CMD ["apache2-foreground"]

