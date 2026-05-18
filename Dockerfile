FROM php:8.2-fpm

# تثبيت الامتدادات
RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libfreetype6-dev \
    libzip-dev unzip git nginx \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd pdo pdo_mysql zip pcntl posix

# تثبيت Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# نسخ المشروع
COPY . .

# تثبيت الاعتماديات
RUN composer install --optimize-autoloader

# صلاحيات
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Nginx config داخل الحاوية
COPY docker/nginx/app.conf /etc/nginx/conf.d/default.conf

EXPOSE 80

# تشغيل PHP-FPM + Nginx
CMD service nginx start && php-fpm