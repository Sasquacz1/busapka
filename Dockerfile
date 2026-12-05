# syntax=docker/dockerfile:1.7
#
# BusApka — obrazy produkcyjne.
#   target "app"  : PHP-FPM z kodem (bez narzędzi do budowania, bez root)
#   target "web"  : nginx (bez root) z plikami statycznymi
#   target "dev"  : PHP + composer do pracy lokalnej
#   (kolejność etapów: ostatni jest "web", więc "docker build ." bez --target też nie zbuduje obrazu z root)
#
# Bezpieczeństwo:
#   - Po pierwszym zbudowaniu przypnij obrazy bazowe do skrótu (digest), np.
#     ARG PHP_IMAGE=php:8.5-fpm-alpine@sha256:...  — Dependabot będzie je aktualizował.
#   - Kod w obrazie należy do root i jest tylko do odczytu; www-data zapisuje wyłącznie storage/.

ARG PHP_IMAGE=php:8.5-fpm-alpine
ARG NODE_IMAGE=node:22-alpine
ARG NGINX_IMAGE=nginxinc/nginx-unprivileged:1.30-alpine
ARG COMPOSER_IMAGE=composer:2

# ---------- PHP z rozszerzeniami (wspólna baza) ----------
FROM ${PHP_IMAGE} AS php-base
RUN set -eux; \
    apk add --no-cache icu-libs libpq; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev postgresql-dev linux-headers; \
    docker-php-ext-install -j"$(nproc)" intl pdo_pgsql bcmath pcntl; \
    apk del .build-deps; \
    rm -rf /tmp/* /usr/src/php*
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-busapka.ini
WORKDIR /var/www/html

# ---------- Zależności PHP ----------
FROM ${COMPOSER_IMAGE} AS composer-bin

FROM php-base AS vendor
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader \
    && composer audit --no-dev --abandoned=report

# ---------- Zasoby front-end ----------
FROM ${NODE_IMAGE} AS assets
WORKDIR /build
COPY package.json package-lock.json* .npmrc* ./
RUN if [ -f package-lock.json ]; then npm ci --no-audit --no-fund; else npm install --no-audit --no-fund; fi
COPY vite.config.js ./
COPY resources ./resources
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

# ---------- Środowisko deweloperskie ----------
FROM php-base AS dev
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-busapka.conf
COPY docker/php/php-dev.ini /usr/local/etc/php/conf.d/zzz-dev.ini
USER www-data
CMD ["php-fpm", "-F"]

# ---------- Obraz aplikacji (PHP-FPM) ----------
FROM php-base AS app
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-busapka.conf
COPY --from=vendor /var/www/html/vendor ./vendor
COPY . .
COPY --from=assets /build/public/build ./public/build
RUN set -eux; \
    composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction; \
    rm -f /usr/bin/composer .env; \
    rm -rf tests node_modules docs deploy .github; \
    mkdir -p storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    chown -R root:root /var/www/html; \
    chmod -R a-w /var/www/html; \
    chown -R www-data:www-data storage bootstrap/cache; \
    chmod -R u+rwX,go-rwx storage bootstrap/cache
COPY --chmod=0755 docker/php/entrypoint.sh /usr/local/bin/busapka-entrypoint
USER www-data
ENTRYPOINT ["busapka-entrypoint"]
CMD ["php-fpm", "-F"]

# ---------- Serwer WWW (nginx bez root) ----------
FROM ${NGINX_IMAGE} AS web
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY docker/nginx/security-headers.conf /etc/nginx/snippets/security-headers.conf
COPY docker/nginx/realip-tunnel.conf /etc/nginx/snippets/realip.conf
COPY docker/nginx/fastcgi-https.conf /etc/nginx/snippets/fastcgi-https.conf
COPY --from=app /var/www/html/public /var/www/html/public
RUN rm -f /var/www/html/public/index.php
# nginx-unprivileged działa jako uid 101 — jawnie, żeby nie zależeć od obrazu bazowego.
USER 101
EXPOSE 8080
