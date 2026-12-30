# Runs the website on Vercel. Everything it saves goes to Postgres, because Vercel keeps no files.
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql opcache \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Vercel refuses requests over 4.5 MB, so uploads stop just below that.
RUN { echo 'expose_php=0'; echo 'upload_max_filesize=4M'; echo 'post_max_size=4300K'; } > "$PHP_INI_DIR/conf.d/skybug.ini" \
 && { echo 'ServerName localhost'; echo 'ServerTokens Prod'; echo 'ServerSignature Off'; } > /etc/apache2/conf-enabled/skybug.conf \
 && sed -i 's!/var/www/html!/var/www/skybug/public_html!' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/skybug
COPY app ./app
COPY config ./config
COPY content ./content
COPY public_html ./public_html

ENV SKYBUG_HOSTED=1
EXPOSE 80
