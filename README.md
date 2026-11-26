# NEXTRACK — Global Logistics & Shipment Tracking Platform

> **"Track Every Shipment, Anywhere in the World."**

NEXTRACK is an international logistics and shipment visibility SaaS platform built with **Laravel 12** and **MySQL** for **Web Programming 2 (UAS — Group A Configuration)**. It manages and monitors international cargo movements along the **Southeast Asia → Europe** trade corridor, featuring strict shipment lifecycle validation, deterministic 12-hour delay detection, Customs Hold exception management, country-aligned multi-currency storage, interactive OpenStreetMap routing, role-based dashboards, and a Sanctum-secured REST API.

---

## Group A Configuration

| Parameter | Group A Value |
|---|---|
| **Trade Corridor** | Southeast Asia → Europe |
| **Delay Threshold** | **12 hours** (stored in `config/nextrack.php` & `system_settings`) |
| **Primary Exception** | `CUSTOMS_HOLD` |
| **Primary KPI** | **On-Time Delivery Rate** = `(Delivered On-Time / Total Delivered) × 100%` |
| **Severity Scale** | `LOW`: 0–6h · `MEDIUM`: >6–24h · `HIGH`: >24h |

---

## Core Features

1. **Three Role-Based Dashboards & Server-Side Authorization**
   - **Administrator**: Global KPI dashboard, user & role provisioning, carrier/location CRUD, reports, audit logs, and system configuration (`delay_threshold_hours`).
   - **Logistics Operator**: Operational control tower, create/update shipments, advance lifecycle statuses, append chronological tracking checkpoints, and manage `CUSTOMS_HOLD` / exceptions.
   - **Customer**: Personal shipment portal, track own shipments, inspect cargo line items, ETA & delay alerts, timeline, map, and notifications (strictly isolated via Laravel Policies).
2. **Public Landing Page & Sanitized Tracking Lookup**
   - Visitors can look up any shipment by `shipment_number` (`NXT-YYYYMM-XXXX`) to view route progress, Leaflet map, and timeline without exposing customer personal details or cargo value.
3. **Validated Shipment Lifecycle**
   - Enforced sequential transitions: `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`.
   - `DELIVERED` is terminal; skipping or reverting status is blocked in the Service Layer and API (`422`).
   - Every transition automatically appends an immutable `tracking_events` record, triggers notifications, and writes an `audit_logs` entry.
4. **Country-Aligned Multi-Currency System**
   - Stores explicit ISO 4217 currency codes (`cargo_currency`, `shipping_currency`, `currency_code`) in MySQL:
     - Southeast Asia: `IDR`, `SGD`, `MYR`, `THB`, `VND`, `PHP`
     - Europe: `EUR` (NL, DE, FR, BE, IT, ES), `GBP` (UK), `CHF` (CH)
     - International Invoice Option: `USD`
   - Optional live currency conversion via external Exchange Rate API with graceful fallback to the original amount and currency code.
5. **Interactive Map & External APIs**
   - **Leaflet.js + OpenStreetMap**: Origin, destination, and operator-entered checkpoint markers with popups and route polyline.
   - **Geocoding API** (Nominatim OpenStreetMap) & **Weather API** (Open-Meteo / OpenWeatherMap) via Laravel HTTP Client with timeout & error fallbacks.

---

## Technology Stack

- **Backend**: PHP 8.2+, Laravel 12, Laravel Sanctum, Eloquent ORM
- **Database**: MySQL 8+ / MariaDB 10.4+
- **Frontend**: Blade Templates, Tailwind CSS, Vanilla JavaScript, Fetch API
- **Data Visualization & Mapping**: Chart.js 4, Leaflet.js + OpenStreetMap
- **Testing & Tooling**: PHPUnit 11, Postman Collection v2.1

---

## Architecture Diagram

```mermaid
flowchart LR
    Client["Browser / API Client (Blade, Fetch, Postman)"] --> Routes["Web & API Routes + Auth/Role Middleware"]
    Routes --> FormRequests["FormRequest Validation"]
    FormRequests --> Controllers["Thin Controllers + Laravel Policies"]
    Controllers --> Services["Service Layer: ShipmentService, TrackingService, EtaService, ExceptionService, KpiService, CurrencyService"]
    Services --> Models["Eloquent ORM Models"]
    Models --> DB[("MySQL (nextrack_db)")]
    Services --> External["External APIs via Laravel Http: Geocoding, Weather, Exchange Rate"]
```

---

## Entity Relationship Diagram (Overview)

Full table definitions and cardinality explanations are documented in [`docs/ERD.md`](docs/ERD.md).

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

## Installation & Setup Guide

1. **Clone the repository & install dependencies**
   ```bash
   git clone <your-repo-url> nextrack
   cd nextrack
   composer install
   ```
2. **Environment configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure MySQL credentials in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nextrack_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Keep any external API keys in `.env` only; never commit `.env` to Git.)*
3. **Create database, run migrations, and seed Group A demo data**
   ```bash
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS nextrack_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   php artisan migrate --seed
   ```
4. **Start the application**
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

---

## Demo Accounts (Seeded by `NextrackGroupASeeder`)

> **Security Note:** Default passwords are NOT pre-filled in the login UI. Rotate demo credentials before public production deployment.

| Role | Email | Password | Scope |
|---|---|---|---|
| **Administrator** | `admin@nextrack.io` | `AdminNextrack#2026` | Full platform, users, carriers, locations, reports, audit logs, system config |
| **Logistics Operator** | `operator@nextrack.io` | `OperatorNextrack#2026` | Shipments, status transitions, tracking checkpoints, Customs Hold resolution |
| **Customer (ID)** | `customer@nextrack.io` | `CustomerNextrack#2026` | Own shipments (`NXT-202611-0001` Jakarta→Rotterdam Customs Hold, etc.) |
| **Customer (SG)** | `lin@sgprecision.sg` | `CustomerNextrack#2026` | Own shipments (`NXT-202611-0002` Singapore→Hamburg Delivered, etc.) |
| **Customer (MY)** | `ahmad@merdekacargo.my` | `CustomerNextrack#2026` | Own shipments (`NXT-202611-0003` KL→Paris, etc.) |

---

## Automated Testing

Run the PHPUnit automated test suite (runs on isolated in-memory SQLite configured in `phpunit.xml`):

```bash
php artisan test
```

Test coverage includes:
- Valid & invalid Web/API authentication and unauthenticated `401`/`302` blocks
- Role-based authorization (`403` isolation across Customers, Operators, and Admins)
- Public landing tracking PII protection
- Shipment CRUD, currency validation, and multi-currency formatting/storage
- Strict lifecycle transition enforcement & chronological tracking history
- Group A **12-hour delay threshold**, severity classification (`LOW`/`MEDIUM`/`HIGH`), `CUSTOMS_HOLD` resolution, and **On-Time Delivery Rate** KPI formula
- External API integration mocks (`Http::fake`) for Geocoding, Weather, and Exchange Rates including failure fallbacks

---

## REST API & Postman Collection

Import [`docs/NEXTRACK_GroupA.postman_collection.json`](docs/NEXTRACK_GroupA.postman_collection.json) into Postman.

Key endpoints (Sanctum Bearer Token):
- `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user`
- `GET/POST /api/shipments`, `GET/PUT/PATCH/DELETE /api/shipments/{id}`
- `PATCH /api/shipments/{id}/status`
- `GET/POST /api/shipments/{id}/tracking`
- `GET/POST /api/shipments/{id}/exceptions`, `PATCH /api/exceptions/{id}`
- `GET/POST /api/carriers`, `GET/POST /api/locations`
- `GET /api/dashboard/kpis`, `GET /api/external/geocode`, `GET /api/external/weather`, `GET /api/external/exchange-rate`

---

## Deployment Guide

1. Set `APP_ENV=production`, `APP_DEBUG=false`, and a strong `APP_KEY` on your target server.
2. Point your web server document root to `/public`.
3. Run `composer install --no-dev --optimize-autoloader`.
4. Run `php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
5. Ensure `storage/` and `bootstrap/cache/` are writable by the web server user.

---

## Known Limitations & Future Work

- Tracking coordinates rely on operator-submitted milestones rather than physical IoT/GPS hardware streams.
- Notifications are currently in-app; email/webhook dispatch can be added asynchronously via Laravel Queues.
- Currency conversion uses live public reference rates when online and intentionally avoids simulated checkout/payment gateways.

## Attribution

- **Laravel Framework & Sanctum** (MIT License)
- **Tailwind CSS** (MIT License)
- **Leaflet.js** (BSD-2-Clause License) & **OpenStreetMap** tile contributors (`© OpenStreetMap contributors`)
- **Chart.js** (MIT License)
- **Open-Meteo**, **Nominatim OpenStreetMap**, and **Frankfurter Exchange Rate API**
