#!/bin/sh
# Entrypoint for every Shortlinks container (web, scheduler, one-off commands).
# The environment comes from /opt/shortlinks/shared/shortlinks.env via compose;
# there is no .env file in the image.
set -e
cd /app

# storage/ is a host directory that starts empty on the first deploy.
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs

# Cache config, routes, views and events into bootstrap/cache (a tmpfs).
php artisan optimize --no-ansi >/dev/null

exec "$@"
