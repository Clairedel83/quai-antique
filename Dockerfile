FROM php:8.5-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev unzip \
    && docker-php-ext-install pdo_mysql intl \
    && rm -rf /var/lib/apt/lists/*

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Rend les variables du conteneur accessibles à Symfony sous Apache.
RUN printf '%s\n' 'variables_order = "EGPCS"' \
    > "$PHP_INI_DIR/conf.d/zz-environment.ini"

COPY --from=composer/composer:2-bin /composer /usr/local/bin/composer
COPY --from=ghcr.io/symfony-cli/symfony-cli:latest /usr/local/bin/symfony /usr/local/bin/symfony

RUN sed -i \
        's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' \
        /etc/apache2/sites-available/000-default.conf \
    && sed -i \
        '/DocumentRoot \/var\/www\/html\/public/a\    FallbackResource /index.php' \
        /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Copie le code Symfony dans l’image et prépare un dossier var accessible à Apache.
COPY --chown=www-data:www-data ./app/ /var/www/html/
RUN mkdir -p var && chown www-data:www-data var

USER www-data

# Installe les dépendances de production à partir de composer.lock.
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Prépare les ressources publiques dans l’image de production.
RUN export APP_ENV=prod APP_DEBUG=0 \
    # Copie dans public/ les ressources fournies par les bundles Symfony
    && php bin/console assets:install public \
    # Télécharge les dépendances JavaScript déclarées dans importmap.php
    && php bin/console importmap:install \
    # Génère les fichiers CSS et JS versionnés dans public/assets/ pour qu’Apache puisse les servir en production
    && php bin/console asset-map:compile