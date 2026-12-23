FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY _bootstrap.php health.php login.php users.php activity.php schema.sql ./

RUN mkdir -p /var/lib/modfst && chown -R www-data:www-data /var/lib/modfst

# Support dynamic $PORT on platforms like Render / Railway
RUN sed -i 's/Listen 80/Listen ${PORT:-8080}/g' /etc/apache2/ports.conf \
    && sed -i 's/:80/:${PORT:-8080}/g' /etc/apache2/sites-available/000-default.conf

EXPOSE 8080

CMD ["sh", "-c", "export PORT=${PORT:-8080}; apache2-foreground"]
