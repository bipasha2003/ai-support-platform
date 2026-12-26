# syntax=docker/dockerfile:1

FROM dunglas/frankenphp:1-php8.4 AS base
RUN install-php-extensions intl opcache pcntl pdo_pgsql zip
WORKDIR /app

FROM base AS dev
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
ARG UID=1000
ARG GID=1000
RUN groupadd --gid "$GID" --non-unique app \
    && useradd --uid "$UID" --gid "$GID" --non-unique --create-home app \
    && chown -R "$UID:$GID" /app /config /data
USER app
