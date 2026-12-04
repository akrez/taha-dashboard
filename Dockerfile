FROM serversideup/php:8.2-fpm-nginx
USER root
RUN apt-get update \
    && apt-get install -y --no-install-recommends git \
    && rm -rf /var/lib/apt/lists/*
RUN install-php-extensions gd
USER www-data