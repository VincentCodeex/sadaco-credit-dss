# Stage 1: Build Tailwind CSS 4 & Vite production assets
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# Stage 2: PHP 8.4-FPM + Nginx + Internal Python FastAPI (XGBoost + SHAP)
FROM php:8.4-fpm-bookworm

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    PORT=10000

RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    supervisor \
    gettext-base \
    git \
    unzip \
    libzip-dev \
    libpq-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libicu-dev \
    libonig-dev \
    libgomp1 \
    python3 \
    python3-venv \
    python3-pip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo_pgsql pdo_mysql mbstring zip gd intl bcmath opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copy Laravel application & compiled Vite assets
COPY . .
COPY --from=assets /app/public/build ./public/build

# Run package discovery and ensure writable directories
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

# Install internal Python FastAPI ML service (bound strictly to 127.0.0.1:8001)
RUN python3 -m venv /var/www/html/sadaco-ml/.venv \
    && /var/www/html/sadaco-ml/.venv/bin/python -m pip install --no-cache-dir --upgrade pip \
    && /var/www/html/sadaco-ml/.venv/bin/python -m pip install --no-cache-dir -r /var/www/html/sadaco-ml/requirements.txt \
    && mkdir -p /var/www/html/sadaco-ml/artifacts \
    && chown -R www-data:www-data /var/www/html/sadaco-ml/artifacts

# Copy Nginx, Supervisor, and entrypoint configs
COPY docker/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/supervisord.conf /etc/supervisor/conf.d/sadaco.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
