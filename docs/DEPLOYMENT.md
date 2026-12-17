# Deployment

Shortlinks runs at **https://shortlinks.moosecodes.net** on the `yesterbox` droplet, next to the other apps there. It follows the droplet's conventions (`/opt/edge/README.md` on the server):

- **One shared Caddy** (`edge-caddy-1`, `/opt/edge`) owns ports 80 and 443, handles TLS and imports one site file per app from `/opt/caddy-sites/`.
- **Each app** runs in Docker, published on `127.0.0.1:<port>` only. Shortlinks uses **8140**.

```
Internet ──443──> edge Caddy ──127.0.0.1:8140──> web (FrankenPHP: Caddy + PHP 8.3)
                                                   │
                                     scheduler ────┤ backend network (no internet)
                                                   │
                                                 mysql 8.4
```

## What's in `deploy/`

| File | Purpose |
|---|---|
| `Dockerfile` | Multi-stage build: Composer dependencies, Vite assets, then FrankenPHP running as an unprivileged user (uid 10001) |
| `Caddyfile` | Caddy inside the web container: serves `public/`, runs Laravel, long-caches `/build/*` |
| `php.ini`, `entrypoint.sh` | Production PHP settings; creates storage folders and caches config, routes and views at start |
| `compose.production.yaml` | `web`, `scheduler` and `mysql`, with read-only containers, dropped capabilities and memory limits |
| `shortlinks.caddy` | The site block installed as `/opt/caddy-sites/shortlinks.caddy` |
| `shortlinks.env.example` | Template for the production secrets file |
| `deploy.sh` | Runs on your Mac: uploads a release (`git archive`) and starts the remote deploy |
| `remote-deploy.sh` | Runs on the droplet with sudo: builds, backs up, migrates, health-checks, switches, installs the site file |

## On the server

| What | Where |
|---|---|
| Releases | `/opt/shortlinks/releases/<vX.Y.Z-sha>`, with `current` pointing at the live one |
| Secrets | `/opt/shortlinks/shared/shortlinks.env` (root, 600) |
| Database files | `/opt/shortlinks/shared/data/mysql` |
| Laravel storage | `/opt/shortlinks/shared/data/storage` |
| Database backups | `/opt/shortlinks/shared/backups` (taken before every migration, newest 10 kept) |

## First deploy

1. **Mail:** verify `moosecodes.net` in Resend (add its SPF and DKIM DNS records) and create an API key.
2. **Maps:** restrict the Google Maps key to `https://shortlinks.moosecodes.net/*`.
3. **Secrets:** create the env file and fill in every empty value. `deploy/shortlinks.env` is git-ignored and excluded from the Docker build, so it never leaves your machine except through `--env`:
   ```bash
   cp deploy/shortlinks.env.example deploy/shortlinks.env
   php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'   # APP_KEY
   openssl rand -base64 32 | tr -d '/+='                              # DB_PASSWORD
   ```
4. **Deploy:**
   ```bash
   git tag v1.0.0 && git push origin v1.0.0
   deploy/deploy.sh v1.0.0 --env deploy/shortlinks.env
   ```
   You'll be asked for the `deploy` user's sudo password. Caddy gets the TLS certificate on the first request.
5. **Check:** open https://shortlinks.moosecodes.net/up, register, confirm the email and create a link.

Never run `db:seed` in production: the seeder creates demo accounts whose password is `password`.

## Updates

```bash
git tag v1.0.1 && git push origin v1.0.1
deploy/deploy.sh v1.0.1                          # add --env deploy/shortlinks.env if a secret changed
```

The deploy stops before changing anything if the edge Caddy isn't running or the secrets file is incomplete. If the new release fails its health check, the previous release is started again. Migrations are not rolled back; restore the backup it printed if you need to.

## Day-to-day commands (on the server)

```bash
cd /opt/shortlinks/current
alias dc='sudo SHORTLINKS_ENV_FILE=/opt/shortlinks/shared/shortlinks.env SHORTLINKS_DATA_DIR=/opt/shortlinks/shared/data SHORTLINKS_VERSION=$(basename $(readlink -f .)) docker compose --env-file /opt/shortlinks/shared/shortlinks.env -f deploy/compose.production.yaml'

dc ps                                    # status
dc logs -f --tail 100 web                # application logs (LOG_CHANNEL=stderr)
dc exec web php artisan tinker           # console
dc exec web php artisan app:generate-shortlink-test-data --user=you@example.com   # demo data
```

**Restore a backup:**
```bash
zcat /opt/shortlinks/shared/backups/<file>.sql.gz | dc exec -T mysql sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"'
```

## Troubleshooting

**`Bind for 127.0.0.1:8140 failed: port is already allocated`:** another app on the droplet took the port. Find a free one, then change `PORT` in `remote-deploy.sh`, the default in `compose.production.yaml` and the `reverse_proxy` line in `shortlinks.caddy`, and deploy a new tag:
```bash
sudo ss -ltnp | grep 127.0.0.1:81    # ports in use
grep -h reverse_proxy /opt/caddy-sites/*.caddy
```
The first deploy hit this (8130 had been taken by another app), which is why Shortlinks uses 8140.

**The health check fails:** the script prints the last web logs and starts the previous release again. Run `dc logs web` (see above) for the full error. A missing or wrong value in the secrets file is the usual cause.

## How it was tested

`remote-deploy.sh` was run end to end, unmodified, in a Docker-in-Docker copy of the droplet. The copy had the same `/opt` layout, a `deploy` user, and an `edge-caddy-1` built from the same compose file (using local certificates instead of Let's Encrypt). The run covered:

- a first deploy and an update, including the database backup and migrations
- installing the site file and validating and reloading the edge
- HTTPS through the edge, with secure cookies, HSTS and `https` URLs
- click tracking recording the visitor IP forwarded by the edge, with a GeoIP location
- a broken release failing its health check and the previous release being restored

The test suite also passes on MySQL 8.4, the version used in production.
