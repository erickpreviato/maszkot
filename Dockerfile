FROM php:8.2-apache

# 1. Habilita o módulo rewrite do Apache (obrigatório para as rotas do CodeIgniter)
RUN a2enmod rewrite

# 2. Instala dependências do sistema e extensões PHP
RUN apt-get update && apt-get install -y \
    libicu-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-install intl pdo_mysql mysqli zip

# 3. Instala o Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 4. Configura o DocumentRoot do Apache para apontar para a pasta /public do CodeIgniter 4
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf
RUN sed -ri -e 's!/var/www/html!/var/www/html/public!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 5. Define o diretório de trabalho
WORKDIR /var/www/html

# 6. Ajusta as permissões das pastas storage/writable do CodeIgniter 4
# RUN chown -R www-data:www-data /var/www/html/writable \
#     && chmod -R 775 /var/www/html/writable

# 7. Expõe a porta 80
EXPOSE 80