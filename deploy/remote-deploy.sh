#!/usr/bin/env bash
# Runs ON THE DROPLET as root, started by deploy/deploy.sh (via sudo):
#
#   sudo bash remote-deploy.sh <release-name> <path-to-release.tar.gz>
#
# 0. Stops before changing anything if the edge Caddy (edge-caddy-1) isn't running,
#    /opt/caddy-sites is missing, or the secrets file is incomplete
# 1. Creates /opt/shortlinks and installs the secrets file when one was uploaded
# 2. Unpacks the release and builds the image
# 3. Starts MySQL, backs up the database (if it has tables) and runs migrations
# 4. Starts web and scheduler, waits for /up on 127.0.0.1:8140, then points
#    `current` at the release (or starts the previous release again if the health
#    check fails; migrations are not rolled back, the backup is kept)
# 5. Keeps the newest 5 releases (plus current and previous), their images and
#    the newest 10 database backups
# 6. If deploy/shortlinks.caddy changed, installs it as /opt/caddy-sites/shortlinks.caddy,
#    validates and reloads Caddy, and puts the previous file back if either fails
#
# Layout:
#   /opt/shortlinks/releases/<release>     unpacked releases, `current` symlink
#   /opt/shortlinks/shared/shortlinks.env  secrets (root, 600)
#   /opt/shortlinks/shared/data/mysql      database files (mysql user)
#   /opt/shortlinks/shared/data/storage    Laravel storage: uploads, sessions (app user)
#   /opt/shortlinks/shared/backups         gzipped mysqldumps taken before migrations
set -euo pipefail

RELEASE_NAME="${1:-}"
TARBALL="${2:-}"
BASE=/opt/shortlinks
OWNER="${SUDO_USER:-deploy}"
UPLOADS="$(getent passwd "$OWNER" | cut -d: -f6)/shortlinks-uploads"
BIND=127.0.0.1               # the edge Caddy uses host networking
PORT=8140
HEALTH_URL="http://$BIND:$PORT/up"
EDGE=edge-caddy-1            # the Caddy container, from /opt/edge
EDGE_CONFIG=/etc/caddy/Caddyfile
SITES_DIR=/opt/caddy-sites   # imported by the edge Caddy
SITE_FILE="$SITES_DIR/shortlinks.caddy"
DOMAIN=shortlinks.moosecodes.net
APP_UID=10001                # the app user in deploy/Dockerfile
MYSQL_UID=999                # the mysql user in mysql:8.4
KEEP=5
KEEP_BACKUPS=10

[ "$(id -u)" -eq 0 ] || { echo "Run with sudo."; exit 1; }
log() { printf '\n==> %s\n' "$*"; }

# The name becomes a directory and an image tag: allow only plain names.
if [[ ! "$RELEASE_NAME" =~ ^[A-Za-z0-9][A-Za-z0-9._-]{0,99}$ ]]; then
  echo "Bad release name: '$RELEASE_NAME'. Nothing was changed."
  exit 1
fi

# ------------------------------------------------------------ 0. preflight
# Nothing below is safe without the edge: the app only listens on 127.0.0.1.
if [ "$(docker inspect -f '{{.State.Running}}' "$EDGE" 2>/dev/null)" != "true" ]; then
  echo "$EDGE isn't running. This app needs the /opt/edge Caddy; start it first."
  echo "Nothing was changed."
  exit 1
fi
[ -d "$SITES_DIR" ] || { echo "$SITES_DIR is missing (it should come with /opt/edge). Nothing was changed."; exit 1; }
[ -f "$TARBALL" ] || { echo "Release archive not found: $TARBALL. Nothing was changed."; exit 1; }

ENV_FILE="$BASE/shared/shortlinks.env"
CANDIDATE_ENV="$ENV_FILE"
[ -f "$UPLOADS/shortlinks.env" ] && CANDIDATE_ENV="$UPLOADS/shortlinks.env"
[ -f "$CANDIDATE_ENV" ] || {
  echo "No secrets file. Deploy with --env deploy/shortlinks.env (see deploy/shortlinks.env.example)."
  echo "Nothing was changed."
  exit 1
}
env_value() { sed -n "s/^$1=//p" "$CANDIDATE_ENV" | tail -1; }
missing=""
for key in APP_KEY APP_URL DB_DATABASE DB_USERNAME DB_PASSWORD; do
  [ -n "$(env_value "$key")" ] || missing="$missing $key"
done
if [ -n "$missing" ]; then
  echo "The secrets file is missing values for:$missing. Nothing was changed."
  exit 1
fi
[ "$(env_value APP_DEBUG)" = "false" ] || { echo "APP_DEBUG must be false in production. Nothing was changed."; exit 1; }

# ---------------------------------------------------------------- 1. layout
log "Preparing $BASE"
install -d -o "$OWNER" -g "$OWNER" "$BASE" "$BASE/releases"
install -d -m 700 -o root -g root "$BASE/shared" "$BASE/shared/backups"
install -d -m 755 -o root -g root "$BASE/shared/data"
install -d -m 700 -o "$MYSQL_UID" -g "$MYSQL_UID" "$BASE/shared/data/mysql"
install -d -m 700 -o "$APP_UID" -g "$APP_UID" "$BASE/shared/data/storage"
if [ "$CANDIDATE_ENV" != "$ENV_FILE" ]; then
  install -m 600 -o root -g root "$CANDIDATE_ENV" "$ENV_FILE"
  shred -u "$CANDIDATE_ENV" 2>/dev/null || rm -f "$CANDIDATE_ENV"
  echo "Installed new secrets file."
fi

# --------------------------------------------------------------- 2. release
log "Unpacking $RELEASE_NAME"
RELEASE="$BASE/releases/$RELEASE_NAME"
rm -rf "$RELEASE"
install -d -o "$OWNER" -g "$OWNER" "$RELEASE"
tar -xzf "$TARBALL" -C "$RELEASE"
chown -R "$OWNER:$OWNER" "$RELEASE"
touch "$RELEASE"   # tar can restore an older mtime on the dir; pruning sorts by mtime
rm -f "$TARBALL"

PREVIOUS=""
[ -L "$BASE/current" ] && PREVIOUS="$(readlink -f "$BASE/current")"

compose() {
  local dir="$1"; shift
  (cd "$dir" && SHORTLINKS_VERSION="$(basename "$dir")" SHORTLINKS_BIND="$BIND" SHORTLINKS_PORT="$PORT" \
    SHORTLINKS_ENV_FILE="$ENV_FILE" SHORTLINKS_DATA_DIR="$BASE/shared/data" \
    docker compose --env-file "$ENV_FILE" -f deploy/compose.production.yaml "$@")
}

log "Building the image"
compose "$RELEASE" build

# ---------------------------------------------------- 3. database, migrations
log "Starting MySQL"
compose "$RELEASE" up -d --wait mysql

TABLES="$(compose "$RELEASE" exec -T mysql sh -c \
  'mysql -N -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()" "$MYSQL_DATABASE" 2>/dev/null')"
BACKUP_FILE=""
if [ "${TABLES:-0}" -gt 0 ]; then
  BACKUP_FILE="$BASE/shared/backups/$(date -u +%Y%m%dT%H%M%SZ)-before-$RELEASE_NAME.sql.gz"
  log "Backing up the database to $BACKUP_FILE"
  (umask 077 && compose "$RELEASE" exec -T mysql sh -c \
    'mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" 2>/dev/null' \
    | gzip > "$BACKUP_FILE")
  [ -s "$BACKUP_FILE" ] || { echo "The backup is empty; stopping before migrations."; exit 1; }
fi

log "Running migrations"
compose "$RELEASE" run --rm --no-deps web php artisan migrate --force

# ---------------------------------------------------------- 4. start, health
log "Starting web and scheduler"
compose "$RELEASE" up -d --remove-orphans web scheduler

log "Waiting for health check on $HEALTH_URL"
healthy=""
for _ in $(seq 1 45); do
  if curl -fsS "$HEALTH_URL" >/dev/null 2>&1; then healthy=1; break; fi
  sleep 2
done

if [ -z "$healthy" ]; then
  echo "Health check failed. Recent logs:"
  compose "$RELEASE" logs --tail 60 web || true
  if [ -n "$PREVIOUS" ] && [ -d "$PREVIOUS" ]; then
    log "Restoring previous release $(basename "$PREVIOUS")"
    compose "$PREVIOUS" up -d --remove-orphans web scheduler
    [ -z "$BACKUP_FILE" ] || echo "Migrations were not rolled back. Database backup: $BACKUP_FILE"
  else
    echo "No previous release to restore; the failed containers are left running for debugging."
  fi
  exit 1
fi
ln -sfn "$RELEASE" "$BASE/current"
echo "Live: $(curl -fsS "http://$BIND:$PORT/version.txt" 2>/dev/null || echo "$RELEASE_NAME")"

# ------------------------------------------------------------ 5. pruning
# shellcheck disable=SC2012  # release and backup names are plain (checked above)
ls -1dt "$BASE"/releases/* | tail -n +$((KEEP + 1)) | while read -r old; do
  [ "$old" = "$RELEASE" ] || [ "$old" = "$PREVIOUS" ] || rm -rf "$old"
done
docker images --format '{{.Repository}}:{{.Tag}}' | { grep -E '^shortlinks-app:' || true; } | while read -r image; do
  [ -d "$BASE/releases/${image#*:}" ] || docker rmi "$image" >/dev/null 2>&1 || true
done
docker image prune -f >/dev/null
# No backups exist before the first migration: ls fails then, which is fine.
# shellcheck disable=SC2012
{ ls -1t "$BASE"/shared/backups/*.sql.gz 2>/dev/null || true; } | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm -f

# ----------------------------------------------------------------- 6. Caddy
# The edge Caddy imports every /opt/caddy-sites/*.caddy file. Install this
# site's block there, never in /opt/edge or another app's file.
SITE_SRC="$RELEASE/deploy/shortlinks.caddy"
if cmp -s "$SITE_SRC" "$SITE_FILE"; then
  log "Caddy already serves $DOMAIN"
else
  log "Installing $SITE_FILE"
  BACKUP=""
  if [ -f "$SITE_FILE" ]; then
    BACKUP="$(mktemp)"
    cp -p "$SITE_FILE" "$BACKUP"
  fi
  restore_site() {
    if [ -n "$BACKUP" ]; then mv "$BACKUP" "$SITE_FILE"; else rm -f "$SITE_FILE"; fi
  }
  install -m 644 -o root -g root "$SITE_SRC" "$SITE_FILE"

  if ! output="$(docker exec "$EDGE" caddy validate --config "$EDGE_CONFIG" --adapter caddyfile 2>&1)"; then
    echo "$output" | tail -20
    echo "New site file failed validation; restored the previous one. Caddy was not reloaded."
    restore_site
    exit 1
  fi
  if ! output="$(docker exec "$EDGE" caddy reload --config "$EDGE_CONFIG" --adapter caddyfile 2>&1)"; then
    echo "$output" | tail -20
    echo "Caddy reload failed; restored the previous site file."
    restore_site
    # Reload again so Caddy runs exactly the restored files.
    docker exec "$EDGE" caddy reload --config "$EDGE_CONFIG" --adapter caddyfile >/dev/null 2>&1 || true
    exit 1
  fi
  [ -z "$BACKUP" ] || rm -f "$BACKUP"
  echo "Caddy reloaded."
fi

# Caddy gets the certificate on the first HTTPS request; give it a moment.
for _ in $(seq 1 15); do
  if curl -fsS "https://$DOMAIN/up" >/dev/null 2>&1; then
    log "Deployed $RELEASE_NAME: https://$DOMAIN"
    exit 0
  fi
  sleep 2
done
echo "Deployed $RELEASE_NAME, but https://$DOMAIN/up didn't answer yet."
echo "Check DNS and: docker logs --tail 50 $EDGE"
