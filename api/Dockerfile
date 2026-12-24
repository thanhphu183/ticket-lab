# One image, three roles: web (default), worker and scheduler. Compose/K8s only change the command.
FROM dunglas/frankenphp:1-php8.4-alpine AS base
# extra_ca is empty on a normal network. Behind a proxy that inspects HTTPS it holds the
# proxy's CA, trusted only while this step runs and never stored in the image.
RUN --mount=type=secret,id=extra_ca,target=/run/extra-ca.pem \
    cp /etc/ssl/certs/ca-certificates.crt /tmp/ca.orig \
    && cat /run/extra-ca.pem >> /etc/ssl/certs/ca-certificates.crt \
    && install-php-extensions pdo_pgsql gd intl zip bcmath pcntl \
    && cat /tmp/ca.orig > /etc/ssl/certs/ca-certificates.crt && rm /tmp/ca.orig
WORKDIR /app

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
# Dependencies first, source later: code changes do not reinstall packages.
RUN --mount=type=secret,id=extra_ca,target=/run/extra-ca.pem \
    cat /run/extra-ca.pem >> /etc/ssl/certs/ca-certificates.crt \
    && composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && php artisan filament:assets

FROM base
RUN adduser -D -u 1000 app \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo "expose_php=0" > "$PHP_INI_DIR/conf.d/security.ini" \
    && setcap -r /usr/local/bin/frankenphp \
    && mkdir -p /data/caddy /config/caddy && chown -R app:app /data /config
COPY --from=vendor --chown=app:app /app /app
USER app
ENV SERVER_NAME=:8000 LOG_CHANNEL=stderr
EXPOSE 8000
CMD ["frankenphp", "php-server", "--root", "/app/public", "--listen", ":8000"]
