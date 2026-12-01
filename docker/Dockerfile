FROM php:8.4-fpm

# Extensiones que pide el stack:
# - pdo_pgsql/pgsql: PostgreSQL. intl: Filament (formatos de número, moneda y fecha por idioma).
# - gd/exif: subida de imágenes en Filament. zip: importers/exporters y backups.
# - pcntl: queue:work y schedule:work terminan limpio ante SIGTERM. bcmath: cálculos de montos.
# - redis (PECL): driver phpredis para colas, caché y sesiones.
# - postgresql-client: pg_dump para spatie/laravel-backup (Debian 13 trae la 17, la misma versión del servidor).
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        postgresql-client unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl bcmath zip gd exif pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-starter.ini
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Mismo guard que el resto de la familia: en Mac `id -g` da 20 (staff), que en
# Debian ya existe como `dialout`. Se reutiliza el grupo en vez de crearlo.
ARG UID=1000
ARG GID=1000
RUN set -eux; \
    if getent group "$GID" >/dev/null; then \
        GROUP_NAME=$(getent group "$GID" | cut -d: -f1); \
    else \
        GROUP_NAME=app; \
        groupadd -g "$GID" "$GROUP_NAME"; \
    fi; \
    useradd -u "$UID" -g "$GROUP_NAME" -m app

WORKDIR /var/www/html
USER app
