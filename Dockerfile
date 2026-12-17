FROM php:8.4-cli

# সিস্টেম প্যাকেজ ও প্রয়োজনীয় PHP এক্সটেনশন ইনস্টল
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libonig-dev \
    && docker-php-ext-install pdo_mysql zip mbstring bcmath \
    && rm -rf /var/lib/apt/lists/*

# Composer ইনস্টল
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

# Composer ডিপেন্ডেন্সি ইনস্টল
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Laravel storage/cache পারমিশন
RUN mkdir -p storage/framework/{sessions,views,cache} bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8000

CMD sh -c "php artisan serve --host=0.0.0.0 --port=${PORT:-8000}"