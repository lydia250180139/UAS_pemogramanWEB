# NEXTRACK — Global Logistics & Shipment Tracking Platform

> **"Track Every Shipment, Anywhere in the World."**

NEXTRACK is a web-based international logistics and shipment visibility platform built with **Laravel 12** and **MySQL** for **Web Programming 2 (UAS — Group A Configuration)**. It is designed for browser access on desktop and smartphone devices and ready for Cloud/VPS web hosting.

---

## Problem Description & Solution

### Problem
- International shipment information between Southeast Asia and Europe is fragmented across carriers and spreadsheets.
- Customers lack centralized visibility into current status, travel history, and updated arrival estimates.
- Delays and border disruptions such as `CUSTOMS_HOLD` are detected too late without a unified operational console.

### Solution (NEXTRACK Group A)
- Centralizes shipment, carrier, location, and chronological tracking event records in a relational MySQL database.
- Enforces strict shipment status transitions and chronological tracking milestones in a dedicated Laravel Service Layer.
- Detects delays automatically using the **Group A 12-hour threshold** and tracks `CUSTOMS_HOLD` cases from `OPEN` through `RESOLVED`.
- Visualizes routes on **Leaflet.js + OpenStreetMap** and operational KPIs (**On-Time Delivery Rate**) using **Chart.js**.

---

## Group A Business Rules

| Parameter | Group A Specification |
|---|---|
| **Route Corridor** | Southeast Asia → Europe |
| **Delay Threshold** | **12 hours** (`config/nextrack.php` & `system_settings`) |
| **Primary Exception** | `CUSTOMS_HOLD` |
| **Main KPI** | **On-Time Delivery Rate** = `(Delivered On-Time / Total Delivered) × 100%` |
| **Delay Severity Scale** | `LOW`: 0–6h · `MEDIUM`: >6–24h · `HIGH`: >24h |

---

## Core Features

1. **Authentication & Server-Side RBAC (3 Roles)**
   - **Administrator**: Global KPI dashboard, user & role management, carriers, locations, reports, audit logs, and system threshold configuration.
   - **Logistics Operator**: Operational dashboard, create/update shipments, advance lifecycle statuses, append tracking checkpoints, and manage `CUSTOMS_HOLD` / exceptions.
   - **Customer**: Personal dashboard, track own shipments, inspect cargo items, ETA/delay status, timeline, map, and notifications (strictly isolated by Laravel Policies).
2. **Public Landing Page & Sanitized Tracking**
   - Visitors can look up shipments by tracking number (`NXT-YYYYMM-XXXX`) without exposing customer personal information.
3. **Validated Shipment Lifecycle & Chronological Timeline**
   - Enforced sequential transitions: `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (`DELIVERED` is terminal).
   - Every transition appends an immutable `tracking_events` entry, emits in-app notifications, and records an `audit_logs` entry.
4. **Interactive Map & External Integrations**
   - **Leaflet.js + OpenStreetMap**: Origin, destination, and operator-entered checkpoint markers with popups and route polyline.
   - **Laravel HTTP Client**: Nominatim Geocoding & Open-Meteo/OpenWeatherMap destination weather with timeout and error fallbacks.
5. **REST API (Laravel Sanctum)**
   - JSON endpoints for Auth, Shipments, Lifecycle transitions, Tracking events, Exceptions, Carriers, Locations, and KPIs.

---

## Technology Stack

- **Backend**: PHP 8.2+, Laravel 12, Laravel Sanctum, Eloquent ORM, Laravel HTTP Client
- **Database**: MySQL 8+ / MariaDB 10.4+
- **Frontend**: Blade Templates, Tailwind CSS, Vanilla JavaScript, Fetch API (responsive for desktop & mobile browsers)
- **Visualization & Map**: Chart.js 4, Leaflet.js + OpenStreetMap
- **Testing & API Docs**: PHPUnit 11, Postman Collection v2.1

---

## Architecture Diagram

```mermaid
flowchart LR
    Browser["Desktop / Mobile Browser & Postman"] --> Routes["Web & API Routes + Auth/Role Middleware"]
    Routes --> Requests["FormRequest Validation"]
    Requests --> Controllers["Controllers + Laravel Policies"]
    Controllers --> Services["Service Layer: ShipmentService, TrackingService, EtaService, ExceptionService, KpiService"]
    Services --> Models["Eloquent ORM Models"]
    Models --> MySQL[("MySQL (nextrack_db)")]
    Services --> External["External APIs (Geocoding & Weather via Http Client)"]
```

---

## Database ERD & Data Dictionary

- Full ERD diagram, 10-table **Data Dictionary**, and cardinality explanations: [`docs/ERD.md`](docs/ERD.md).

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id / operator_id"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin / destination"
    shipments ||--o{ shipment_items : "hasMany"
    shipments ||--o{ tracking_events : "hasMany"
    shipments ||--o{ shipment_exceptions : "hasMany"
    shipments ||--o{ notifications : "hasMany"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "reported_by / resolved_by"
    users ||--o{ notifications : "user_id"
    users ||--o{ audit_logs : "user_id"
```

---

## Installation & Local Setup Instructions

1. **Clone repository & install PHP dependencies**
   ```bash
   git clone <your-public-github-repo-url> nextrack
   cd nextrack
   composer install
   ```
2. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update MySQL settings in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nextrack_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. **Create database, migrate, and seed demo data**
   ```bash
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS nextrack_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   php artisan migrate --seed
   ```
   *(To seed only the 3 official demo accounts without modifying other users: `php artisan db:seed --class=DemoUserSeeder`.)*
4. **Run locally**
   ```bash
   php artisan serve
   ```
   Visit `http://127.0.0.1:8000`.

---

## Official Demo Accounts (For Local / UAS Evaluation)

> **Security Note:** Default passwords are never pre-filled on the login form. Rotate credentials before any public production exposure beyond evaluation.

| Role | Email | Password | Portal Access |
|---|---|---|---|
| **Administrator** | `admin@nextrack.test` | `NexTrack#Admin2026!` | Full platform, users, carriers, locations, KPI reports, audit logs, system config |
| **Logistics Operator** | `operator@nextrack.test` | `NexTrack#Operator2026!` | Operational control tower, shipments, status transitions, tracking events, `CUSTOMS_HOLD` |
| **Customer** | `customer@nextrack.test` | `NexTrack#Customer2026!` | Personal dashboard (`NXT-202611-0013` active `CUSTOMS_HOLD`, `NXT-202611-0014` delivered) |

---

## Testing Instructions & Automated Test Evidence

Run the automated PHPUnit test suite:
```bash
php artisan test
```

- Detailed test matrix and UAS demo walkthrough checklist: [`docs/TEST_EVIDENCE.md`](docs/TEST_EVIDENCE.md).
- Postman Collection v2.1: [`docs/NEXTRACK_GroupA.postman_collection.json`](docs/NEXTRACK_GroupA.postman_collection.json).

---

## Cloud / VPS Deployment Instructions

NEXTRACK includes production deployment assets in [`deploy/`](deploy) and [`.env.production.example`](.env.production.example):

1. **Provision Server & Database**
   - PHP 8.2+, Composer, MySQL 8+, and Nginx or Apache (or container deployment using [`Dockerfile`](Dockerfile)).
   - Create a dedicated production MySQL database and least-privilege DB user.
2. **Configure Production `.env`**
   ```bash
   cp .env.production.example .env
   php artisan key:generate
   ```
   Verify critical production flags in `.env`:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://your-domain.example`
   - `SESSION_SECURE_COOKIE=true`
   - Never commit `.env` (`.gitignore` excludes `.env` and `.env.production`).
3. **Web Server Document Root & HTTPS**
   - Point Nginx (`deploy/nginx.conf.example`) or Apache (`deploy/apache-vhost.conf.example`) document root strictly to **`/public`**.
   - Enable TLS/HTTPS (e.g., Let's Encrypt Certbot); `bootstrap/app.php` trusts reverse-proxy headers and `AppServiceProvider` enforces `https` URL generation in production.
   - Ensure web server rules block direct access to `.env` and `.git`.
4. **Migrate, Link Storage & Cache**
   ```bash
   bash deploy/deploy.sh
   # Or manually:
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   *(For fresh demo hosting, seed once with `php artisan db:seed --force`.)*

### Deploy to Render with an external MySQL database

Render's managed relational database is PostgreSQL, so this MySQL-configured application needs a separate MySQL provider. The repository includes [`render.yaml`](render.yaml) for a free Render web service in Singapore; the blueprint does not create a database or contain database credentials.

1. Provision an empty MySQL database with a provider that can securely accept connections from Render. Use the provider's Render-compatible outbound-IP allowlist and TLS options; do not expose MySQL to unrestricted public access.
2. In Render, create a Blueprint from this repository and review the service plan before applying it. The web service builds the PHP app and Vite assets from the Dockerfile. Its startup command runs pending migrations; it does not run seeders.
3. Set the Blueprint's `APP_KEY`, `APP_URL`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` values in Render's environment settings. Generate an application key locally with `php artisan key:generate --show`; use the HTTPS URL Render assigns to the service for `APP_URL`. Never commit these values or share them in chat.
4. After the first deploy, verify the Render `/up` health check and test the login page. Do not run demo seeders on a public deployment: demo credentials are documented in this public repository.

The free web service can sleep when idle and has an ephemeral filesystem. Do not store user uploads on the container; use durable object storage before enabling uploads in production. Review the current [Render free-instance limits](https://render.com/docs/free) before relying on this setup.

---

## Known Limitations & Future Work

- **Checkpoints vs Physical GPS:** Location coordinates are entered by logistics operators at port/hub milestones rather than streamed from physical IoT/GPS hardware.
- **Notifications:** Currently stored and displayed in-app; email/webhook dispatch can be added asynchronously via Laravel Queues.
- **No Financial Checkout:** Intentionally omits payment gateways and complex invoicing to stay focused on shipment tracking requirements.

## Attribution

- **Laravel & Laravel Sanctum** (MIT License)
- **Tailwind CSS** (MIT License)
- **Leaflet.js** (BSD-2-Clause) & **OpenStreetMap** (`© OpenStreetMap contributors`)
- **Chart.js** (MIT License)
- **Nominatim OpenStreetMap** & **Open-Meteo** APIs
