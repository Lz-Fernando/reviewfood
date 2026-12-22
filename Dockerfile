# ==============================================================================
# Stage 1: Compilação dos assets frontend (Tailwind CSS v4 + Vite 8)
# ==============================================================================
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json* ./
RUN npm ci

COPY resources ./resources
COPY public ./public
COPY vite.config.js ./
RUN npm run build

# ==============================================================================
# Stage 2: Runtime PHP 8.4 + Apache Stateless otimizado para Render Free (512 MB)
# ==============================================================================
FROM php:8.4-apache AS app

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libicu-dev \
        libzip-dev \
        unzip \
        git \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        bcmath \
        intl \
        opcache \
        zip \
    && a2enmod rewrite headers \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Ajustes conservadores de memória e OPcache para caber com folga em 512 MB RAM (R-04)
RUN { \
        echo "memory_limit=256M"; \
        echo "upload_max_filesize=6M"; \
        echo "post_max_size=12M"; \
        echo "expose_php=Off"; \
        echo "opcache.enable=1"; \
        echo "opcache.memory_consumption=96"; \
        echo "opcache.interned_strings_buffer=12"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/zz-production.ini

# Configura DocumentRoot do Apache para /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --prefer-dist \
        --optimize-autoloader \
    && if ! composer show league/flysystem-aws-s3-v3 >/dev/null 2>&1; then \
        composer require league/flysystem-aws-s3-v3:"^3.0" --no-interaction --no-scripts --update-no-dev --optimize-autoloader; \
    fi

COPY . .
COPY --from=frontend /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chmod +x docker/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
