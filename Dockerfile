FROM php:8.2-apache

# Sistem paketleri ve GD (WebP destekli) + PDO MySQL eklentileri
RUN apt-get update && apt-get install -y \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_mysql \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Apache mod_rewrite aktif et
RUN a2enmod rewrite

# Çalışma dizini
WORKDIR /var/www/html

# Proje dosyalarını konteynere kopyala
COPY . /var/www/html/

# Yükleme klasörü izinlerini ayarla
RUN mkdir -p /var/www/html/uploads/listings \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

EXPOSE 80