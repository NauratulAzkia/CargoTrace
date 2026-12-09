# CargoTrace — Global Shipment Visibility & Tracking Platform

**CargoTrace** is a full-stack logistics visibility, exception management, and real-time shipment tracking platform built with **Laravel 12**, **Laravel Sanctum**, **Tailwind CSS**, **Chart.js**, **Leaflet.js (OpenStreetMap)**, and **Open-Meteo**.

---

## 1. Problem Statement

Cross-border freight moving along the **Southeast Asia → Europe** corridor spans multiple carriers, transshipment hubs, and customs jurisdictions. Traditional shipment trackers often suffer from:

- **Fragmented visibility:** Operations teams and customers lack a single chronological source of truth across origin, transit hubs, and destination ports.
- **Late delay detection:** Schedule slippage is often noticed too late, without an automated tolerance rule to distinguish minor variance from actionable SLA breaches.
- **Opaque exception handling:** Critical disruptions—especially **Customs Holds (`CUSTOMS_HOLD`)**—are frequently buried in emails instead of being tracked through structured triage (`OPEN → INVESTIGATING → RESOLVED`).
- **Weak access boundaries:** Customers need self-service tracking for their own consignments without exposing internal operational dashboards, carrier networks, or other customers' cargo data.

**CargoTrace** solves these problems with a strict **Service Layer Architecture**, automated **12-hour delay detection**, **append-only tracking timelines**, **RBAC-enforced dashboards**, and **RESTful APIs**.

---

## 2. Group Scenario & Core Features

### Operational Scenario
- **Main Corridor:** `Southeast Asia -> Europe`
- **Delay Tolerance Threshold:** `12 hours` (`720 minutes`)
- **Primary Exception Focus:** `CUSTOMS_HOLD`
- **Primary Dashboard KPI:** `On-time delivery rate`

### Key Features
- **Service Layer Architecture:** Business rules are isolated from HTTP controllers inside dedicated services (`ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, `AuditService`, `ExternalWeatherService`).
- **Strict Shipment Lifecycle:** Enforces forward-only status transitions (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`), where `DELIVERED` is a terminal state.
- **Append-Only Chronological Tracking:** New tracking events never overwrite historical records and reject timestamps earlier than the latest recorded checkpoint.
- **Automated ETA & Delay Detection:** Compares `estimated_arrival` (or `actual_arrival`) against `expected_arrival` using the configurable `12h` threshold, automatically setting `is_delayed`, calculating `delay_minutes`, and dispatching in-app `DELAY_ALERT` notifications.
- **Exception Management:** Supports `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE` across `OPEN → INVESTIGATING → RESOLVED` with mandatory resolution notes.
- **Role-Based Access Control (RBAC):** Server-side enforcement via `EnsureUserHasRole` middleware and Laravel Policies (`ShipmentPolicy`, `ShipmentExceptionPolicy`):
  - **Admin:** Full access including Overview dashboard, Live Map, Shipments (create/edit/delete), Exceptions, Carriers, Locations, User Management, and Audit Logs.
  - **Operator:** Operational management (Overview, Live Map, Shipments, Exceptions, Carriers, Locations).
  - **Customer:** Scoped self-service access to **My Shipments** (status, ETA, timeline, route map, live weather), relevant **Exceptions**, and **Notifications**.
- **Interactive Visualizations & External API:**
  - **Chart.js** analytics (`Delay distribution`, `Exception breakdown`, `Average delay by carrier`, `Lifecycle status`).
  - **Leaflet.js + OpenStreetMap** route plotting on both individual shipment pages and the global **Live Map**.
  - **Open-Meteo Weather API** integration via Laravel `Http` client with timeout, retry, caching, and error handling.
- **Sanctum REST API:** Token-based authentication (`/api/login`, `/api/logout`, `/api/me`) and paginated/filtered JSON endpoints (`/api/shipments`, `/api/shipments/{id}/tracking`, `/api/shipments/{id}/exceptions`, `/api/weather`).

---

## 3. Database ERD & Data Dictionary

### Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id / created_by"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "reported_by / resolved_by"
    users ||--o{ notifications : "user_id"
    users ||--o{ audit_logs : "actor_id"

    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_id / destination_id"
    locations ||--o{ tracking_events : "location_id"

    shipments ||--|{ shipment_items : "shipment_id"
    shipments ||--o{ tracking_events : "shipment_id"
    shipments ||--o{ shipment_exceptions : "shipment_id"
    shipments ||--o{ notifications : "shipment_id"
```

### Data Dictionary

| Table | Purpose | Key Columns & Types |
| --- | --- | --- |
| **`users`** | System accounts with RBAC roles | `id` (PK), `name`, `email` (UK), `password`, `role` (`admin` / `operator` / `customer`), `company_name`, `phone`, `is_active` (bool) |
| **`carriers`** | Ocean, air, and multimodal freight carriers | `id` (PK), `name`, `code` (UK), `type` (`SEA` / `AIR` / `LAND` / `MULTIMODAL`), `contact_email`, `contact_phone`, `tracking_url_template`, `is_active` (bool) |
| **`locations`** | Ports, airports, and transit hubs with coordinates | `id` (PK), `name`, `code` (UK, UN/LOCODE or IATA), `type` (`PORT` / `AIRPORT` / `HUB` / `WAREHOUSE`), `city`, `country`, `region`, `latitude` (decimal 10,7), `longitude` (decimal 10,7), `timezone` |
| **`shipments`** | Core consignment records, schedules, and delay status | `id` (PK), `shipment_number` (UK), `customer_id` (FK → `users`), `carrier_id` (FK → `carriers`), `origin_id` (FK → `locations`), `destination_id` (FK → `locations`), `cargo_type`, `weight` (decimal 12,2), `volume` (decimal 12,2), `expected_departure`, `expected_arrival`, `estimated_arrival`, `actual_arrival`, `current_status`, `is_delayed` (bool), `delay_minutes` (uint), `created_by` (FK → `users`) |
| **`shipment_items`** | Cargo manifest line items per shipment | `id` (PK), `shipment_id` (FK → `shipments`), `sku`, `name`, `description`, `quantity` (uint), `unit`, `weight` (decimal 10,2), `volume` (decimal 10,2), `declared_value` (decimal 14,2), `hs_code` |
| **`tracking_events`** | Append-only chronological tracking timeline | `id` (PK), `shipment_id` (FK → `shipments`), `location_id` (FK → `locations`, nullable), `status`, `location_name`, `latitude` (decimal 10,7), `longitude` (decimal 10,7), `description`, `created_by` (FK → `users`), `event_time` (datetime) |
| **`shipment_exceptions`** | Disruption tickets and resolution tracking | `id` (PK), `shipment_id` (FK → `shipments`), `type` (`CUSTOMS_HOLD`, `WEATHER_DELAY`, etc.), `severity` (`LOW` / `MEDIUM` / `HIGH`), `status` (`OPEN` / `INVESTIGATING` / `RESOLVED`), `description`, `resolution_notes`, `reported_by` (FK → `users`), `resolved_by` (FK → `users`), `detected_at`, `resolved_at` |
| **`notifications`** | In-app alerts for delays, status, and exceptions | `id` (PK), `user_id` (FK → `users`), `shipment_id` (FK → `shipments`, nullable), `type`, `title`, `message`, `data` (json), `is_read` (bool), `read_at` |
| **`audit_logs`** | Immutable compliance & actor activity log | `id` (PK), `actor_id` (FK → `users`), `action`, `entity_type`, `entity_id`, `old_values` (json), `new_values` (json), `ip_address`, `user_agent`, `created_at` |

---

## 4. Setup & Installation

### Prerequisites
- PHP `8.2+`
- Composer `2.x`
- MySQL `8.0+` (or SQLite for local development)

### Step-by-Step Setup

1. **Install dependencies:**
   ```bash
   git clone <your-public-github-repo-url>
   cd CargoTrace_UAS
   composer install
   ```

2. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Update `.env` for your database (MySQL 8+ example) and CargoTrace scenario settings:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=

   CARGOTRACE_MAIN_ROUTE="Southeast Asia -> Europe"
   CARGOTRACE_DELAY_THRESHOLD_HOURS=12
   CARGOTRACE_PRIMARY_EXCEPTION=CUSTOMS_HOLD
   CARGOTRACE_PRIMARY_KPI="On-time delivery rate"
   ```

3. **Run database migrations and seeders:**
   ```bash
   php artisan migrate --seed
   ```

4. **Start the local development server:**
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

### Demo Accounts
All seeded accounts use the password **`password123`**:

| Role | Name | Email | Access Scope |
| --- | --- | --- | --- |
| **Admin** | Admin CargoTrace | `admin@cargotrace.test` | Full system access + Users & Audit Logs |
| **Operator** | Nadia Permata (Operator) | `operator1@cargotrace.test` | SEA Operations, Shipments, Exceptions, Network |
| **Operator** | Sari Wulandari (Operator) | `operator2@cargotrace.test` | Europe Hub, Shipments, Exceptions, Network |
| **Customer** | Siti Rahmawati | `customer1@cargotrace.test` | Own shipments, timeline, map, exceptions, notifications |
| **Customer** | Dewi Lestari | `customer2@cargotrace.test` | Own shipments, timeline, map, exceptions, notifications |
| **Customer** | Putri Anggraini | `customer3@cargotrace.test` | Own shipments, timeline, map, exceptions, notifications |

---

## 5. Automated Tests

CargoTrace includes automated PHPUnit feature tests covering authentication, RBAC policies, lifecycle transition rules, chronological tracking validation, 12-hour delay detection, exception resolution, and mocked external weather API responses:

- `tests/Feature/AuthAndRbacTest.php` — Sanctum login (`200`/`401`), unauthenticated blocking (`401`), customer isolation (`403` on other customers' shipments & admin/operator routes), admin-only deletion.
- `tests/Feature/ShipmentLifecycleAndTrackingTest.php` — Shipment creation (`201`), strict forward lifecycle transitions, terminal `DELIVERED` lock (`422`), and chronological event timestamp validation (`422`).
- `tests/Feature/EtaDelayAndExceptionTest.php` — 12-hour delay threshold evaluation, `DELAY_ALERT` notification dispatch, `CUSTOMS_HOLD` reporting & resolution notes enforcement, and `Http::fake()` weather API testing.

Run the full test suite:
```bash
php artisan test
```
*(Verified: **17 passed, 53 assertions**.)*

---

## 6. Deployment

For production deployment on a Linux/Nginx or Apache server:

1. **Set production environment variables in `.env`:**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com
   ```

2. **Install optimized PHP dependencies:**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. **Run database migrations:**
   ```bash
   php artisan migrate --force
   ```

4. **Cache configuration, routes, and Blade views:**
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

5. **Web Server & Permissions:**
   - Point your web server's document root to the **`public/`** directory.
   - Ensure `storage/` and `bootstrap/cache/` are writable by the web server user (`www-data`).
   - Serve over HTTPS and configure `SANCTUM_STATEFUL_DOMAINS` in `.env` if consuming the API from a separate frontend domain.
