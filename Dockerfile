FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && mkdir -p /var/lib/petmatch \
    && chown www-data:www-data /var/lib/petmatch \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html
COPY docker-entrypoint.sh /usr/local/bin/petmatch-entrypoint
RUN chmod 0755 /usr/local/bin/petmatch-entrypoint
EXPOSE 80

ENTRYPOINT ["petmatch-entrypoint"]
CMD ["apache2-foreground"]