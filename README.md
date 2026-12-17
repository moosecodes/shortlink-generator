# Shortlinks

**A full-stack URL shortener with click analytics, QR codes and visitor geolocation, built with Laravel 11, Vue 3 and Inertia.js, and deployed on infrastructure I run myself.**

**Live:** [shortlinks.moosecodes.net](https://shortlinks.moosecodes.net)

![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia.js-1.x-9553E9)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Tests](https://img.shields.io/badge/tests-80%20passing-2ea44f)
![License](https://img.shields.io/badge/license-MIT-blue)

![Link analytics: stat tiles and a daily clicks chart](docs/screenshots/analytics.png)

You create a short link, optionally with a custom code and UTM parameters. You share it as a URL or a QR code. Every click is recorded with its time, a unique-visitor check and the visitor's location. You see the results on a dashboard with charts and a world map.

## What this project shows

- **Full-stack product work:** a polished Vue 3 interface with light and dark themes, on a Laravel API with validation, authorization and consistent error responses.
- **Security by default:** users can only reach their own links, and other users' links return 404 so the API never confirms they exist. Only accounts with a verified email can create links, and short codes can't shadow app routes.
- **A hot path that can't break:** the redirect every visitor hits keeps working even if analytics, the database write or the GeoIP lookup fails.
- **Production operations:** hardened Docker containers behind a shared reverse proxy. Deploys are scripted, back up the database first, check health, and roll back on their own if the check fails. The deploy process was rehearsed against a copy of the server before it ran for real.
- **Tests that check behaviour:** 80 feature tests on MySQL, the same database engine as production, covering ownership, verification, validation, redirect tracking and edge cases.

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/dashboard.png" alt="Dashboard with summary tiles and top links"><br><sub><b>Dashboard:</b> totals and top links</sub></td>
    <td width="50%"><img src="docs/screenshots/links-light.png" alt="Links page in the light theme"><br><sub><b>Links:</b> search, filters and a pause switch (light theme)</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/screenshots/create-link.png" alt="Create link form with UTM parameters and a live preview"><br><sub><b>Create link:</b> custom code, UTM parameters and a live redirect preview</sub></td>
    <td width="50%"><img src="docs/screenshots/landing.png" alt="Landing page with sign-up and sign-in buttons"><br><sub><b>Landing page:</b> sign up and confirm your email to start</sub></td>
  </tr>
</table>

---

## Features

| | |
|---|---|
| **Links** | Generated or custom short codes. UTM and custom query parameters are merged into the destination, keeping its existing query and `#fragment`. Pause, edit and delete links. |
| **QR codes** | Every link has a QR code. Scans are counted separately from clicks. |
| **Analytics** | Total clicks, unique visitors and QR scans; daily click charts; a world map of visitor locations. |
| **Geolocation** | Looked up in a local MaxMind GeoLite2 database, so visitor IPs are never sent to a third-party API. |
| **Accounts** | Registration with email verification (sent through Resend), two-factor authentication, session management and API tokens. |
| **Billing** | Stripe subscription checkout through Laravel Cashier. |

---

## Engineering highlights

**Ownership is enforced in one place.** Every link lookup goes through a `Shortlink::ownedBy($user)` query scope. Another user's link returns **404, not 403**, so the API can't be used to find out which links exist. Every endpoint is covered by [`LinkOwnershipTest`](tests/Feature/LinkOwnershipTest.php).

**The redirect can't be broken by analytics.** Click, unique-visitor and location tracking run in their own error handler in the [redirect controller](app/Http/Controllers/Api/LinkRedirectController.php). A tracking failure is logged, and the visitor is still redirected.

**Reserved words come from the router.** A custom code like `dashboard` or `login` could never resolve, because those routes match first. Instead of a hand-written blocklist, the [`NotReservedPath`](app/Rules/NotReservedPath.php) rule reads the reserved words from Laravel's router, so routes added later are blocked automatically.

**Real client IPs behind two proxies.** Production traffic passes through the shared Caddy proxy and then the app's own web server. Laravel trusts only private-network proxies, so analytics record the visitor's IP and location rather than a Docker address, and generated URLs use `https`.

**Edits are atomic.** Changing a link's parameters happens in a database transaction, so a failed save never leaves a link with half its UTM parameters.

**Anonymous link creation was removed on purpose.** Open URL shorteners get used to hide phishing links, and that can get a whole domain blocklisted. Every link now has an owner with a confirmed email address, so any link can be traced and turned off.

---

## Architecture

```mermaid
flowchart LR
    V[Visitor] -->|GET /code| R[Redirect route<br/>rate limited]
    R --> E{Missing, expired<br/>or paused?}
    E -->|yes| X[Branded 404 / 410 page]
    E -->|no| T[Record click,<br/>unique visitor, location]
    T --> G[(GeoLite2 file)]
    T --> D[(MySQL)]
    E -->|no| RD[302 to destination<br/>+ UTM parameters]

    U[Signed-in user] --> I[Inertia pages<br/>Vue 3 + Vuetify]
    I -->|Sanctum session cookie| A[JSON API /api]
    A --> D
```

Pages are server-routed Inertia views. Actions such as create, edit, pause and delete go through a small JSON API under `/api`, which shares the browser session, so the front end needs no token handling.

```mermaid
erDiagram
    users ||--o{ shortlinks : owns
    shortlinks ||--o{ metadatas : "UTM / custom params"
    shortlinks ||--o{ clicks_over_times : "one row per click"
    shortlinks ||--o{ unique_clicks : "first visit per IP"
    shortlinks ||--o{ locations : "visitor geography"
```

### Design decisions

| Decision | Reasoning |
|---|---|
| **UUID primary keys** | IDs in URLs and API calls don't reveal how many links exist, and can't be stepped through. |
| **Counters on the link plus a click event table** | Link lists read one row per link, and charts group the event table by day. The cost is one extra write per click. |
| **Unique visitor = unique IP per link** | Simple and cookie-free. Visitors behind the same network address are counted once; that's a known limitation. |
| **Local GeoIP database** | No per-click API cost, no rate limits, and visitor IPs stay private. |
| **Inertia instead of a separate SPA** | Server-side routing and auth with a Vue front end, without maintaining two apps or a token flow. |

---

## Production

The app runs on a DigitalOcean droplet that it shares with several other projects.

```
Internet ──443──> shared Caddy (TLS) ──127.0.0.1:8140──> web (FrankenPHP: Caddy + PHP 8.3)
                                                           │
                                             scheduler ────┤ internal network, no internet
                                                           │
                                                         MySQL 8.4
```

- **Hardened containers:** read-only filesystems, all Linux capabilities dropped, an unprivileged user, memory limits, and a database network with no internet access.
- **One-command deploys:** `deploy/deploy.sh v1.2.0` packages the tagged commit and builds it on the server. It then backs up the database, runs migrations, health-checks the new release and switches traffic to it.
- **Automatic rollback:** if the new release fails its health check, the previous one is started again. The proxy configuration is validated before reload and restored if invalid.
- **Rehearsed before it ran:** the deploy script ran end to end against a Docker-in-Docker copy of the server, covering a first deploy, an update and a deliberately broken release. That rehearsal caught a real bug before it reached production.

The full runbook is in [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

---

## Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 11, PHP 8.2+ |
| Frontend | Vue 3 (`<script setup>`), Inertia.js, Vuetify 3, Tailwind CSS, Vite |
| Auth | Laravel Jetstream, Fortify and Sanctum |
| Data | MySQL 8.4, Eloquent, UUID primary keys |
| Charts and maps | Chart.js (vue-chartjs), Google Maps (vue3-google-map) |
| Geolocation | MaxMind GeoLite2 via `stevebauman/location` |
| Email and payments | Resend; Stripe via Laravel Cashier |
| Production | Docker Compose, FrankenPHP, Caddy |
| Development | Laravel Sail, PHPUnit, Laravel Telescope |

---

## Running locally

You need **Docker Desktop**. PHP, Composer, MySQL and Node all run in containers through [Laravel Sail](https://laravel.com/docs/sail).

```bash
git clone https://github.com/moosecodes/shortlink-generator.git
cd shortlink-generator

# Install PHP dependencies without a local PHP
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

cp .env.example .env    # optional: add VITE_GOOGLE_MAPS_API_KEY for the visitor map

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

Open **http://localhost** and sign in as `premium1@moosecodes.com` with the password `password`. Locally, verification emails are written to the log instead of being sent.

To fill the dashboard with a year of realistic traffic, run:

```bash
./vendor/bin/sail artisan app:generate-shortlink-test-data --user=premium1@moosecodes.com
```

The generated traffic has growth trends, weekday and weekend patterns, traffic spikes and returning visitors. Visitor locations come from real GeoIP lookups. You can change the amount with `--links=3` and `--days=365`.

### Tests

```bash
./vendor/bin/sail artisan test
```

The tests run against a separate MySQL database. They cover:
- link ownership on every endpoint
- verified-email requirements
- short-code validation
- destination URL merging
- redirect tracking, including very long referrers and user agents
- per-link locations and database time zones
- the demo-data generator

---

## API

Every endpoint below needs a signed-in user with a verified email address (Sanctum session cookie), except the public redirect.

<details>
<summary>Endpoints</summary>

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/manage/new` | Create a link (`target_url`, optional `title`, `custom_short_code`, `metadatas[]`) |
| `GET` | `/api/links/manage` | List your links |
| `POST` | `/api/link/details` | One of your links with its parameters (`id` = short code) |
| `PATCH` | `/api/link/edit/byShortCode` | Update the short code, destination and parameters |
| `PATCH` | `/api/link/activate/{id}` | Resume a link |
| `PATCH` | `/api/link/deactivate/{id}` | Pause a link |
| `DELETE` | `/api/link/delete/{short_code}` | Delete a link |
| `GET` | `/api/clicks/overtime/{id}` | Daily click counts, formatted for Chart.js |
| `GET` | `/{short_code}` | **Public** redirect: `302`; otherwise a branded page (JSON for API clients) with `404` if missing or paused, `410` if expired |

Validation errors return `422` with errors for each field:

```json
{
  "message": "The custom short code has already been taken.",
  "errors": { "custom_short_code": ["The custom short code has already been taken."] }
}
```

</details>

---

## Project structure

```
app/
├── Http/Controllers/Api/   JSON API: create, update, pause, delete, redirect, click stats
├── Models/                 Shortlink, Metadata, ClicksOverTime, UniqueClick, Location
├── Rules/NotReservedPath   Short-code validation driven by the router
└── Support/LinkMetadata    Shared validation and cleanup for UTM and custom parameters
resources/js/
├── Pages/                  Inertia pages: dashboard, links, create/edit, analytics, pricing
└── Components/             Link cards, QR codes, charts, world map, navigation
tests/Feature/              Ownership, verification, redirect and validation tests
deploy/                     Production image, Compose stack, Caddy site and deploy scripts
docs/                       Deployment runbook and screenshots
```

---

## Roadmap

- [ ] Stripe webhook to upgrade the account after payment (checkout works; plan limits aren't enforced yet)
- [ ] CI pipeline running the tests and Laravel Pint on every push
- [ ] Device and browser breakdown from the user agent
- [ ] One row per visitor enforced by a database constraint
- [ ] Download the GeoLite2 database with a license key instead of keeping it in the repository
- [ ] CSV export of analytics

---

## License

MIT © [moosecodes](https://github.com/moosecodes)
