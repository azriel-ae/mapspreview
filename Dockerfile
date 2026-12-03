FROM php:8.3-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install -j"$(nproc)" mbstring pdo_mysql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/placefolio
COPY app/ app/
COPY public/ public/
COPY database/schema.sql database/schema.sql
COPY bin/ bin/
COPY apache/000-default.conf /etc/apache2/sites-available/000-default.conf

RUN mkdir -p /var/lib/php/sessions /var/www/placefolio/storage \
    && chown -R www-data:www-data /var/lib/php/sessions /var/www/placefolio/storage \
    && printf '%s\n' \
        'expose_php = Off' \
        'display_errors = Off' \
        'log_errors = On' \
        'error_log = /proc/self/fd/2' \
        'session.save_path = "/var/lib/php/sessions"' \
        'session.use_strict_mode = 1' \
        > /usr/local/etc/php/conf.d/placefolio.ini

ENV PORT=8080 \
    APP_ENV=production \
    APP_SESSION_SECURE=true
EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD php -r '$port = getenv("PORT") ?: "8080"; $result = @file_get_contents("http://127.0.0.1:" . $port . "/_health"); exit($result === false ? 1 : 0);'

ENTRYPOINT ["sh", "bin/container-entrypoint.sh"]
