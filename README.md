# 🔗 Shortlink Generator

A full-stack URL shortener with click analytics, QR code tracking and visitor geolocation. Built with **Laravel 11**, **Vue 3** and **Inertia.js**.

Users create short links with optional custom codes and UTM parameters, share them as URLs or QR codes, and see where their traffic comes from on a dashboard with time-series charts and a world map.

![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%E2%80%938.4-777BB4?logo=php&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3.5-4FC08D?logo=vuedotjs&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia.js-1.x-9553E9)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

![Link analytics: stat tiles and a daily clicks chart](docs/screenshots/analytics.png)

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/dashboard.png" alt="Dashboard with summary tiles and top links"><br><sub><b>Dashboard</b>: totals and top links</sub></td>
    <td width="50%"><img src="docs/screenshots/links-light.png" alt="Links page in the light theme"><br><sub><b>Links</b>: search, filters and a pause switch (light theme)</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/screenshots/create-link.png" alt="Create link form with UTM parameters and a live preview"><br><sub><b>Create link</b>: custom code, UTM parameters and a live redirect preview</sub></td>
    <td width="50%"><img src="docs/screenshots/landing.png" alt="Landing page with sign-up and sign-in buttons"><br><sub><b>Landing page</b>: sign up and confirm your email to start creating links</sub></td>
  </tr>
</table>

---

## Features

**Links**
- Short links with a generated code or a custom one (`/my-campaign`)
- UTM and custom query parameters, added to the target URL when someone follows the link
- Pause, edit or delete links; links don't expire
- QR code for every link, with scans counted separately from clicks
- Creating links needs an account with a verified email address: no anonymous links

**Analytics**
- Total clicks, unique visitors (by IP) and QR scans for each link
- Daily click charts (Chart.js)
- Visitor locations on a Google Map, looked up from a **local MaxMind GeoLite2 database**, so no third-party API is called on each click

**Accounts**
- Registration with email verification (sent through Resend in production), login, two-factor authentication, browser session management and API tokens (Laravel Jetstream and Fortify)
- Stripe subscription checkout (Laravel Cashier)

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 11, PHP 8.2+ |
| Frontend | Vue 3 (Composition API, `<script setup>`), Inertia.js, Vuetify 3, Tailwind CSS |
| Auth | Laravel Jetstream, Fortify and Sanctum (SPA cookie auth for the JSON API) |
| Data | MySQL 8 (tests run on MySQL too), Eloquent ORM, UUID primary keys |
| Charts and maps | Chart.js via vue-chartjs, vue3-google-map |
| Geolocation | MaxMind GeoLite2 via `stevebauman/location` |
| Payments | Stripe via Laravel Cashier |
| Tooling | Docker (Laravel Sail), Vite, PHPUnit, Laravel Telescope |
| Production | Docker Compose, FrankenPHP (PHP 8.3 + Caddy), MySQL 8.4, behind a shared Caddy reverse proxy |

---

## Architecture

```mermaid
flowchart LR
    V[Visitor] -->|GET /code| R[Redirect route<br/>rate limited]
    R --> E{Expired or<br/>inactive?}
    E -->|yes| X[410 / 400]
    E -->|no| T[Record click,<br/>unique visitor, location]
    T --> G[(MaxMind<br/>GeoLite2 file)]
    T --> D[(MySQL)]
    E -->|no| T2[302 to target URL<br/>+ UTM parameters]

    U[Signed-in user] --> I[Inertia pages<br/>Vue 3 + Vuetify]
    I -->|Sanctum cookie auth| A[JSON API<br/>/api/...]
    A --> D
```

Pages are server-routed Inertia views, and interactive actions (create, edit, toggle, delete) go through a small JSON API under `/api`. Both share the same session, so the API needs no separate token handling in the browser.

### Data model

```mermaid
erDiagram
    users ||--o{ shortlinks : owns
    shortlinks ||--o{ metadatas : "UTM / custom params"
    shortlinks ||--o{ clicks_over_times : "every click"
    shortlinks ||--o{ unique_clicks : "first visit per IP"
    shortlinks ||--o{ locations : "visitor geography"
```

Click counts are stored on `shortlinks` so list views are cheap, and each click is also stored as an event row (`clicks_over_times`) for the time-series charts.

---

## Engineering Highlights

**Users can only see and change their own links.**
Every lookup goes through a `Shortlink::ownedBy($user)` query scope. A link that belongs to someone else returns **404, not 403**, so the API never confirms that another user's link exists. Feature tests check this for every endpoint ([`LinkOwnershipTest`](tests/Feature/LinkOwnershipTest.php)).

**Analytics can't break a redirect.**
The redirect is the one path every visitor hits. Click, unique-visitor and geolocation tracking run inside their own error handler: if tracking fails, the error is logged and the visitor is still redirected.

**Short codes can't hide app routes.**
A custom code like `dashboard` or `login` would never resolve, because those routes match first. Instead of a hard-coded blocklist, the [`NotReservedPath`](app/Rules/NotReservedPath.php) validation rule reads the reserved words from **Laravel's router**, so routes added later are blocked automatically.

**Link edits are all-or-nothing.**
Editing a link replaces its parameters inside a database transaction, so a failed save never leaves a link with half its UTM parameters.

**The database works beyond MySQL.**
The schema avoids MySQL-only behavior, such as a foreign key to a non-unique column, which PostgreSQL and MySQL 8.4 reject. Schema changes are added as new migrations with working rollbacks.

**Errors don't leak internals.**
API errors return a generic message to the client and log the details on the server. Validation failures return standard 422 responses with errors for each field.

---

## Design Decisions and Trade-offs

| Decision | Why |
|---|---|
| **UUID primary keys** | IDs in URLs and API calls aren't sequential, so they don't reveal how many links exist and can't be stepped through. |
| **Counts stored on the link plus an event table** | Link lists read a single row per link, and charts group the event table by day. Costs one extra write per click. |
| **Unique visitor = unique IP per link** | Simple and needs no cookies. Visitors sharing a network (NAT) are counted once, a known limitation. |
| **Local GeoIP database** | No per-click API cost or rate limits, and visitor IPs aren't sent to a third party. |
| **Only verified accounts create links** | Anonymous shorteners get used to hide phishing and malware links, which can get the whole domain flagged. Every link has an owner who confirmed their email address, so it can be traced and turned off. Guest links made before this change still work until they expire. |
| **Inertia instead of a separate SPA** | Server-side routing and auth with a Vue front end, without maintaining two apps or an auth token flow. |

---

## Getting Started

### Requirements
- Docker Desktop
- That's all: PHP, Composer, MySQL and Node run in containers via [Laravel Sail](https://laravel.com/docs/sail)

### Setup

```bash
git clone https://github.com/moosecodes/shortlink-generator.git
cd shortlink-generator

# Install PHP dependencies with a throwaway PHP 8.4 container (no local PHP needed)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

cp .env.example .env
```

In `.env`, point the database at Sail's MySQL container:

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

# Optional: enables the visitor map
VITE_GOOGLE_MAPS_API_KEY=your-key
```

Then start the app:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

Open **http://localhost**. The seeder creates demo accounts, such as `premium1@moosecodes.com` with password `password`.

To fill the dashboard with realistic demo data, generate a year of click history for an account:

```bash
./vendor/bin/sail artisan app:generate-shortlink-test-data --user=premium1@moosecodes.com
```

Each link gets a growth trend with weekday and weekend patterns and occasional traffic spikes. It also gets returning visitors and real locations for its visitor IPs, looked up in the GeoLite2 database. Options: `--links=3`, `--days=365`.

> **Local analytics note:** outside production, each click is given a random IP from a fixed list of real public addresses, so the map and unique-visitor counts fill with sample data while you test.

### Running tests

```bash
./vendor/bin/sail artisan test
```

The tests run against a separate MySQL `testing` database. They cover link ownership, sign-in and email verification for creating links, short-code validation, metadata updates, redirect tracking (including very long referrers and user agents), per-link location data, the checkout return routes and the consistency of the demo data generator.

---

## Deployment

Production runs at **https://shortlinks.moosecodes.net** on a DigitalOcean droplet shared with other apps. A shared Caddy reverse proxy terminates TLS; this app runs as three hardened containers (web, scheduler, MySQL) published only on `127.0.0.1`.

```bash
deploy/deploy.sh v1.0.0 --env deploy/shortlinks.env   # first deploy, with the secrets file
deploy/deploy.sh v1.0.1                          # updates
```

Each deploy builds the image on the server, then:

- backs up the database and runs migrations
- health-checks the new release before switching to it
- rolls back to the previous release automatically if the check fails

[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) covers the layout, first-time setup, day-to-day commands, and how the deploy was tested.

---

## API Reference

All endpoints are under `/api` and need a signed-in user with a verified email address (Sanctum cookie authentication) unless marked **public**.

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/manage/new` | Create a link (`target_url`, optional `title`, `custom_short_code`, `metadatas[]`) |
| `GET` | `/api/links/manage` | List your links |
| `POST` | `/api/link/details` | Get one of your links and its parameters (`id` = short code) |
| `PATCH` | `/api/link/edit/byShortCode` | Update short code, target URL and parameters |
| `PATCH` | `/api/link/activate/{id}` | Turn a link on |
| `PATCH` | `/api/link/deactivate/{id}` | Turn a link off |
| `DELETE` | `/api/link/delete/{short_code}` | Delete a link |
| `GET` | `/api/clicks/overtime/{id}` | Daily click counts, formatted for Chart.js |
| `GET` | `/{short_code}` | **Public.** Redirect to the target URL (`410` if expired, `400` if turned off) |

Validation errors return `422` with errors for each field:

```json
{
  "message": "The custom short code has already been taken.",
  "errors": { "custom_short_code": ["The custom short code has already been taken."] }
}
```

---

## Project Structure

```
app/
├── Http/Controllers/Api/   # JSON API: create, update, status, delete, redirect, click stats
├── Http/Middleware/        # Link expiry check on the redirect route
├── Models/                 # Shortlink, Metadata, ClicksOverTime, UniqueClick, Location
├── Rules/NotReservedPath   # Short-code validation based on the router
└── Support/LinkMetadata    # Shared validation and cleanup for UTM and custom parameters
resources/js/
├── Pages/                  # Inertia pages (dashboard, link create/edit, analytics, pricing)
├── Components/             # Link cards, QR codes, charts, world map, navigation
└── utils/requests.js       # API client helpers
tests/Feature/              # Ownership, critical-path and auth feature tests
deploy/                     # Production image, compose stack, Caddy site and deploy scripts
```

---

## Roadmap

- [ ] Stripe webhook to upgrade the account after payment (checkout works; plan limits aren't enforced yet)
- [ ] Device and browser detection from the user agent
- [ ] Stricter unique-visitor counting (one row per IP enforced by the database)
- [ ] Standalone QR code and landing-page builders (already in the navigation)
- [ ] Download the GeoLite2 database with a license key instead of storing it in the repository
- [ ] CI pipeline running the tests and Laravel Pint on each push
- [ ] CSV export of analytics

---

## License

MIT © [moosecodes](https://github.com/moosecodes)
