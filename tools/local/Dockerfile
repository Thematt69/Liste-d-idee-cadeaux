FROM composer:2 AS composer-bin

FROM composer-bin AS analysis
RUN composer --no-interaction --no-plugins --no-scripts require phpstan/phpstan:2.1.33

FROM php:8.2.35-apache-bookworm AS runtime
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev msmtp python3 openssl ca-certificates \
    && docker-php-ext-install pdo_mysql mbstring && a2enmod ssl headers rewrite \
    && rm -rf /var/lib/apt/lists/*
COPY tools/local/apache.conf /etc/apache2/sites-enabled/000-default.conf
COPY tools/local/local.ini /usr/local/etc/php/conf.d/local.ini
COPY tools/local/msmtprc /etc/msmtprc
ENV LIC_CONFIG_FILE=/run/lic/application.private.json
WORKDIR /opt/source

FROM runtime AS package
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY . /opt/source/
RUN --network=none export COMPOSER_DISABLE_NETWORK=1 \
    && composer validate --no-check-publish --no-interaction --no-plugins --no-scripts \
    && composer install --no-dev --no-interaction --no-plugins --no-scripts --no-progress \
    && composer check-platform-reqs --no-dev --no-interaction --no-plugins --no-scripts \
    && php -r 'exit(extension_loaded("pdo_mysql") && extension_loaded("mbstring") ? 0 : 1);' \
    && mkdir /artifact \
    && cp -a index.php .htaccess css js images pages scripts widgets src templates build /artifact/ \
    && mkdir -p /artifact/tools/mail /artifact/tools/migrations /artifact/tools/maintenance \
    && cp tools/mail/retry.php /artifact/tools/mail/ \
    && cp tools/migrations/*.sql /artifact/tools/migrations/ \
    && cp tools/maintenance/retention.php /artifact/tools/maintenance/ \
    && test -f /artifact/tools/migrations/005_retention.sql \
    && test -f /artifact/tools/migrations/006_notification_submissions.sql \
    && test -f /artifact/scripts/session/lifetime.php \
    && php -l /artifact/tools/maintenance/retention.php \
    && php -l /artifact/tools/mail/retry.php \
    && php -r 'require "/artifact/build/phase3-vendor/autoload.php"; exit(class_exists("App\\Service\\RetentionMaintenance") ? 0 : 1);' \
    && test -f /artifact/src/Service/MailOutbox.php \
    && diff -qr pages /artifact/pages \
    && diff -qr scripts /artifact/scripts \
    && diff -qr src /artifact/src \
    && diff -qr templates /artifact/templates \
    && php -r 'require "/artifact/build/phase3-vendor/autoload.php"; exit(class_exists("App\\Controller\\IdeaListController") ? 0 : 1);' \
    && php -r 'require "/artifact/build/phase3-vendor/autoload.php"; exit(class_exists("App\\Controller\\ListIndexController") ? 0 : 1);' \
    && php -r 'require "/artifact/build/phase3-vendor/autoload.php"; exit(class_exists("App\\Controller\\ListFormController") && class_exists("App\\Controller\\IdeaFormController") ? 0 : 1);' \
    && php -r 'require "/artifact/build/phase3-vendor/autoload.php"; exit(class_exists("App\\Controller\\ProfileController") ? 0 : 1);' \
    && php -r 'require "/artifact/build/phase3-vendor/autoload.php"; exit(class_exists("App\\Security\\Password") && class_exists("App\\Security\\AttemptLimiter") ? 0 : 1);' \
    && test -f /artifact/templates/modif-listes/index.php \
    && test -f /artifact/templates/modif-idees/index.php \
    && test -f /artifact/templates/connexion/index.php \
    && test -f /artifact/templates/inscription/index.php \
    && test -f /artifact/templates/compte/index.php \
    && test -f /artifact/templates/admin/index.php \
    && test -f /artifact/templates/reset-password/index.php \
    && php -r 'require "/artifact/build/phase3-vendor/autoload.php"; exit(class_exists("App\\Repository\\AccessibleListRepository") ? 0 : 1);'

FROM scratch AS artifact
COPY --from=package /artifact/ /

FROM runtime AS web
COPY --from=analysis /usr/bin/composer /usr/local/bin/composer
COPY . /opt/source/
RUN COMPOSER_DISABLE_NETWORK=1 composer dump-autoload --no-interaction --no-plugins --no-scripts
RUN python3 /opt/source/tools/local/snapshot.py /opt/source /var/www/html

FROM runtime AS checks
COPY --from=analysis /app/vendor/phpstan/phpstan/phpstan.phar /opt/phpstan.phar
COPY --from=analysis /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends chromium chromium-driver python3-selenium poppler-utils \
    && rm -rf /var/lib/apt/lists/*
COPY . /opt/source/
RUN COMPOSER_DISABLE_NETWORK=1 composer dump-autoload --no-interaction --no-plugins --no-scripts
