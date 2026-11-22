FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libsqlite3-dev libzip-dev unzip git \
    && docker-php-ext-install -j2 mbstring pdo_sqlite sqlite3 zip opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && cp deploy/apache.conf /etc/apache2/sites-available/000-default.conf \
    && cp deploy/apache-mpm.conf /etc/apache2/conf-enabled/dvconnect-mpm.conf \
    && mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && ln -s /var/www/html/storage/app/public public/storage \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/dvconnect.conf \
    && printf 'upload_max_filesize=5M\npost_max_size=64M\nmemory_limit=256M\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/dvconnect.ini \
    && chmod +x deploy/start-free.sh \
    && chown -R www-data:www-data storage bootstrap/cache /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chown www-data:www-data /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf
ENV APP_ENV=production APP_DEBUG=false APP_NAME=DVConnect ONLINE_DEMO=true DB_CONNECTION=sqlite DB_DATABASE=/var/www/html/storage/app/private/demo.sqlite SESSION_DRIVER=database SESSION_ENCRYPT=true SESSION_SECURE_COOKIE=true CACHE_STORE=database QUEUE_CONNECTION=sync LOG_CHANNEL=stderr MAIL_MAILER=log
USER www-data
EXPOSE 10000
CMD ["sh", "deploy/start-free.sh"]
