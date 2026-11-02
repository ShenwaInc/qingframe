FROM php:7.4-fpm

# composer.json 要求：curl gd json libxml openssl pdo simplexml zip zlib
# README_SETUP.md 要求：fileinfo exif（fileinfo/json/openssl 等已内置于官方镜像）
# Debian bullseye 已过 LTS（2026-08），仅保留 archive.debian.org 的 main 源
# （security/updates 源已失效；所需 -dev 包均在 main 中）
RUN sed -i -e 's|deb.debian.org|archive.debian.org|g' \
        -e '/debian-security/d' \
        -e '/bullseye-updates/d' /etc/apt/sources.list \
    && apt-get update -o Acquire::Check-Valid-Until=false \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        mbstring \
        mysqli \
        opcache \
        pdo_mysql \
        zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
