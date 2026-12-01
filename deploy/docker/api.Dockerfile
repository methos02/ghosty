# syntax=docker/dockerfile:1

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM dunglas/frankenphp:1-php8.3 AS runtime
RUN install-php-extensions pdo_mysql intl bcmath opcache pcntl \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && useradd --uid 1000 --create-home ghosty
COPY --from=docker api-php.ini "$PHP_INI_DIR/conf.d/zz-ghosty.ini"
COPY --from=docker api.Caddyfile /etc/ghosty/Caddyfile
COPY --from=docker --chmod=0755 api-entrypoint.sh /usr/local/bin/api-entrypoint

WORKDIR /app
COPY --from=vendor --chown=ghosty:ghosty /app /app
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R ghosty:ghosty storage bootstrap/cache /config /data

USER ghosty
RUN php artisan package:discover --ansi

ARG GHOSTY_APP_VERSION
RUN test -n "$GHOSTY_APP_VERSION" && printf '%s\n' "$GHOSTY_APP_VERSION" > /app/RELEASE_VERSION
ENV GHOSTY_RELEASE_VERSION_FILE=/app/RELEASE_VERSION

EXPOSE 8080
ENTRYPOINT ["api-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/ghosty/Caddyfile", "--adapter", "caddyfile"]
