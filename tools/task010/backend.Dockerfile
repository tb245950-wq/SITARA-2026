FROM composer:2@sha256:af98f42dfff7c68ba8d53c2164fd9fde1087b7d449514baa38c418b1f6bc4bac AS composer
FROM php:8.5.13-fpm-alpine@sha256:51414d5291758fe27f58a64c7e8a078465d32cc7dcef7bda803f5b36019802e0
RUN apk add --no-cache libpq libzip oniguruma \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS libpq-dev libzip-dev oniguruma-dev linux-headers \
    && docker-php-ext-install pdo_pgsql mbstring zip pcntl \
    && pecl install redis-6.3.0 \
    && docker-php-ext-enable redis \
    && apk del .build-deps
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN addgroup -g 1000 sitara && adduser -D -u 1000 -G sitara sitara
WORKDIR /app
RUN chown sitara:sitara /app
COPY infrastructure/docker/php.ini /usr/local/etc/php/conf.d/sitara.ini
COPY infrastructure/docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-sitara.conf
USER sitara
COPY --chown=sitara:sitara backend/composer.json backend/composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader
COPY --chown=sitara:sitara backend/ /app/
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/framework/testing storage/logs storage/app/private storage/app/public \
    && touch .env && composer dump-autoload --optimize --no-interaction
RUN test -f database/migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php \
    && test -f app/Foundation/Admin/DevelopmentDatabaseIdentity.php \
    && test -f app/Foundation/Admin/AdministrativeAudit.php \
    && test -f config/admin_deployment.php \
    && php -l app/Foundation/Admin/AdminController.php \
    && php -l app/Foundation/Admin/ActiveInternalAccount.php
EXPOSE 9000
CMD ["php-fpm", "-F"]
