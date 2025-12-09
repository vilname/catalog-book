FROM php:8.2-fpm-alpine

WORKDIR /var/www

RUN apk update && apk add --no-cache \
    mysql-client \
    git \
    curl


RUN docker-php-ext-install pdo pdo_mysql mysqli opcache

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Копируем только файлы, необходимые для composer install
COPY composer.json composer.lock ./

# Устанавливаем зависимости Composer
RUN composer install --no-interaction --no-scripts --no-autoloader --optimize-autoloader

# Копируем остальные файлы проекта
COPY . .

## Генерируем автозагрузку
#RUN composer dump-autoload --optimize

# Устанавливаем правильные права
RUN chown -R www-data:www-data /var/www

# Указываем пользователя
USER www-data

EXPOSE 9000
CMD ["php-fpm"]