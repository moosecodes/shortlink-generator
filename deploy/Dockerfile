# The Shortlinks production image: Laravel on FrankenPHP (PHP 8.3 with Caddy built
# in), running as an unprivileged user. Built from the repo root by
# deploy/compose.production.yaml; the same image runs the web server, the
# scheduler and one-off commands such as migrations.
#
# VITE_* values are compiled into the JavaScript bundle, so they're build
# arguments. They're public by nature (the Maps key is restricted by domain).

# ------------------------------------------------------- PHP dependencies
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# No scripts yet: package discovery needs the application code.
RUN --mount=type=cache,target=/tmp/cache composer install \
      --no-dev --no-interaction --no-progress --prefer-dist \
      --no-scripts --no-autoloader --ignore-platform-reqs

# ------------------------------------------------------------- frontend
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund
# app.js imports Ziggy from vendor/, and Tailwind scans Jetstream's views there.
COPY --from=vendor /app/vendor ./vendor
COPY vite.config.js tailwind.config.js postcss.config.js jsconfig.json ./
COPY resources ./resources
ARG VITE_APP_NAME=Shortlinks
ARG VITE_GOOGLE_MAPS_API_KEY=
ENV VITE_APP_NAME=$VITE_APP_NAME VITE_GOOGLE_MAPS_API_KEY=$VITE_GOOGLE_MAPS_API_KEY
# Client bundle only: the app doesn't run an Inertia SSR server.
RUN npx vite build

# -------------------------------------------------------------- runtime
FROM dunglas/frankenphp:1-php8.3-bookworm

RUN install-php-extensions pdo_mysql bcmath intl zip opcache pcntl exif gd \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 # The binary carries cap_net_bind_service (to bind :80). This container listens
 # on 8080 with every capability dropped and no-new-privileges, where the kernel
 # refuses to exec a binary with file capabilities: remove it.
 && (setcap -r /usr/local/bin/frankenphp 2>/dev/null || true) \
 && groupadd --system --gid 10001 app \
 && useradd --system --uid 10001 --gid app --home-dir /app --shell /usr/sbin/nologin app

COPY deploy/php.ini "$PHP_INI_DIR/conf.d/zz-shortlinks.ini"
COPY deploy/Caddyfile /etc/caddy/Caddyfile
COPY deploy/entrypoint.sh /usr/local/bin/shortlinks-entrypoint

WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

# Autoloader and package discovery, now that the code is here. public/storage
# points at the storage volume (profile photos).
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
 && php artisan package:discover --ansi \
 && rm -f public/hot /usr/bin/composer \
 && ln -sfn ../storage/app/public public/storage \
 && chmod +x /usr/local/bin/shortlinks-entrypoint

# The release name (vX.Y.Z-<sha>), served at /version.txt.
ARG RELEASE=dev
RUN printf '%s\n' "$RELEASE" > public/version.txt

# Code stays root-owned and read-only to the app user. storage/ and
# bootstrap/cache/ are mounted writable by compose.
USER 10001:10001
EXPOSE 8080
ENTRYPOINT ["shortlinks-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
HEALTHCHECK --interval=30s --timeout=3s --start-period=20s --retries=3 \
  CMD curl -fsS http://127.0.0.1:8080/up >/dev/null || exit 1
