# Gunakan image PHP dengan Apache
FROM php:8.1-apache

# Set working directory
WORKDIR /var/www/html

# Update dan install dependencies yang diperlukan
RUN apt-get update && apt-get install -y \
    git \
    curl \
    wget \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    zlib1g-dev \
    libzip-dev \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions yang diperlukan
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
    gd \
    mysqli \
    pdo \
    pdo_mysql \
    zip \
    curl

# Enable Apache rewrite module (untuk .htaccess)
RUN a2enmod rewrite

# Copy project files
COPY . .

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Expose port 80
EXPOSE 80

# Set environment variables default
ENV MYSQL_HOST=db \
    MYSQL_USER=smartdoor \
    MYSQL_PASSWORD=smartdoor123 \
    MYSQL_DATABASE=smartdoor_db

# Start Apache
CMD ["apache2-foreground"]
