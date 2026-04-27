FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
        git \
        unzip \
        zip \
        libzip-dev \
        libpng-dev \
        default-mysql-client \
    && docker-php-ext-install pdo_mysql bcmath zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

ENV COMPOSER_ALLOW_SUPERUSER=1
RUN curl -sS https://getcomposer.org/installer | php -- \
        --filename=composer \
        --install-dir=/usr/local/bin

COPY ./_docker/app/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY ./_docker/app/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
