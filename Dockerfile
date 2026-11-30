FROM php:8.2-apache

# Instala lo que necesita tu proyecto para la base de datos
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Instala Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copia todo el proyecto
COPY . .

# Instala las dependencias (Ratchet)
RUN composer install --no-dev --optimize-autoloader

# Le dice a Apache que tu página está en la carpeta público/
ENV APACHE_DOCUMENT_ROOT /var/www/html/público
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Le dice a Apache que escuche en el puerto que le da Render
RUN sed -i 's/80/${PORT}/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

EXPOSE 80