FROM composer:2 AS composer

FROM php:8.4-apache

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    APP_RUNTIME_OPTIONS='{"disable_dotenv":true}' \
    DEFAULT_URI=http://localhost:10000 \
    PORT=10000

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libpq-dev unzip \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql \
    && php --ri 'Zend OPcache' >/dev/null \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && : > /etc/apache2/ports.conf \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY composer.json composer.lock symfony.lock ./
COPY bin/console bin/console
COPY config/ config/
COPY migrations/ migrations/
COPY public/ public/
COPY src/ src/
COPY templates/ templates/

RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-scripts --no-interaction --prefer-dist \
    && composer check-platform-reqs --no-dev \
    && test -f vendor/autoload_runtime.php \
    && php bin/console assets:install public --no-interaction \
    && install -d -o www-data -g www-data var/cache var/log \
    && chown -R www-data:www-data var/cache var/log

EXPOSE 10000

CMD ["apache2-foreground"]
