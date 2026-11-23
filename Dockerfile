# Plain Dockerfile syntax only: the Jenkins agent builds with the legacy builder.
# Stages: assets (Vite) -> vendor (Composer) -> test (php artisan test) -> runtime (FrankenPHP, what runs).
FROM docker.io/library/node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM docker.io/dunglas/frankenphp:1-php8.4-alpine AS vendor
COPY --from=docker.io/library/composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction

# docker build --target test .
FROM docker.io/dunglas/frankenphp:1-php8.4-alpine AS test
COPY --from=docker.io/library/composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --no-interaction
RUN cp .env.example .env && php artisan key:generate --no-interaction
CMD ["php", "artisan", "test", "--compact"]

FROM docker.io/dunglas/frankenphp:1-php8.4-alpine AS runtime
# Links the GHCR package to this repository (it then shows under the repo's Packages and inherits its access)
LABEL org.opencontainers.image.source="https://github.com/rizkysiregar/marpokat-web" \
      org.opencontainers.image.description="Marpokat website (Laravel frontend for the Console API)"
# no database, no cache server: the only dynamic thing is the Console API of the Marpokat server
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr SESSION_DRIVER=cookie CACHE_STORE=array QUEUE_CONNECTION=sync \
    SERVER_NAME=:8080 XDG_CONFIG_HOME=/tmp XDG_DATA_HOME=/tmp
# The image gives the binary the right to bind low ports. This one listens on 8080, and with all capabilities dropped
# (as the cluster runs it) a binary that asks for one does not start at all.
RUN apk add --no-cache libcap-utils && setcap -r /usr/local/bin/frankenphp && apk del libcap-utils
WORKDIR /app
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/Caddyfile /etc/caddy/Caddyfile
# Everything that can be prepared is prepared now, so that the running container writes nothing but to /tmp:
# the package manifest, routes, compiled views and events. (A throwaway key: these commands never encrypt anything.)
RUN rm -f .env \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan package:discover --ansi \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan route:cache \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan view:cache \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan event:cache \
    && mkdir -p storage/framework/views storage/framework/cache storage/framework/sessions storage/logs bootstrap/cache \
    && chown -R 10001:10001 storage bootstrap/cache \
    && chmod -R u+rwX storage bootstrap/cache
USER 10001:10001
EXPOSE 8080
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
