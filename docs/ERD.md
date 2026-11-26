# NEXTRACK Database Design, ERD & Data Dictionary (Group A)

## Entity Relationship Diagram

```mermaid
erDiagram
    users ||--o{ shipments : "places (customer_id)"
    users ||--o{ shipments : "manages (operator_id)"
    carriers ||--o{ shipments : "transports (carrier_id)"
    locations ||--o{ shipments : "origin (origin_location_id)"
    locations ||--o{ shipments : "destination (destination_location_id)"
    shipments ||--o{ shipment_items : "contains"
    shipments ||--o{ tracking_events : "records"
    shipments ||--o{ shipment_exceptions : "experiences"
    shipments ||--o{ notifications : "triggers"
    users ||--o{ tracking_events : "logs (created_by)"
    users ||--o{ shipment_exceptions : "reports / resolves"
    users ||--o{ notifications : "receives"
    users ||--o{ audit_logs : "performs"
    users ||--o{ system_settings : "updates"

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role "admin|operator|customer"
        string company_name
        string phone
        string country
        boolean is_active
        timestamps created_at_updated_at
    }

    carriers {
        bigint id PK
        string name
        string code UK
        string contact_person
        string email
        string phone
        text address
        string status "ACTIVE|INACTIVE"
    }

    locations {
        bigint id PK
        string name
        string city
        string country
        char country_code "ISO-2"
        string region "SOUTHEAST_ASIA|EUROPE|TRANSIT_HUB"
        text address
        decimal latitude
        decimal longitude
        string location_type "PORT|AIRPORT|WAREHOUSE|CUSTOMS_HUB|DISTRIBUTION_CENTER"
    }

    shipments {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint operator_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string cargo_type
        text cargo_description
        decimal weight
        decimal volume
        decimal cargo_value
        char cargo_currency
        decimal shipping_cost
        char shipping_currency
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        datetime actual_departure
        datetime actual_arrival
        string current_status "CREATED..DELIVERED"
        boolean is_delayed
        decimal delay_hours
        string delay_severity "LOW|MEDIUM|HIGH"
        text delay_reason
    }

    shipment_items {
        bigint id PK
        bigint shipment_id FK
        string item_name
        string sku
        string hs_code
        int quantity
        decimal unit_weight
        decimal declared_value
        char currency_code
    }

    tracking_events {
        bigint id PK
        bigint shipment_id FK
        string event_type
        datetime event_time
        string location_name
        decimal latitude
        decimal longitude
        text description
        boolean is_exception
        bigint created_by FK
    }

    shipment_exceptions {
        bigint id PK
        bigint shipment_id FK
        string exception_type "CUSTOMS_HOLD,etc"
        string severity "LOW|MEDIUM|HIGH"
        string status "OPEN|INVESTIGATING|RESOLVED"
        string location_name
        decimal latitude
        decimal longitude
        datetime detected_at
        datetime resolved_at
        text reason
        text resolution_notes
        bigint reported_by FK
        bigint resolved_by FK
    }

    notifications {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string type
        string title
        text message
        datetime read_at
    }

    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        text description
        json metadata
        string ip_address
    }

    system_settings {
        bigint id PK
        string key UK
        text value
        string description
        bigint updated_by FK
    }
```

---

## Data Dictionary

### 1. `users`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Auto-increment primary key |
| `name` | `VARCHAR(191)` | No | - | Full name of administrator, operator, or customer |
| `email` | `VARCHAR(191)` | No | Unique | Login email address |
| `password` | `VARCHAR(191)` | No | - | Bcrypt hashed password |
| `role` | `VARCHAR(30)` | No | Index | Access role (`admin`, `operator`, `customer`) |
| `company_name` | `VARCHAR(191)` | Yes | - | Organization / shipper name |
| `phone` | `VARCHAR(40)` | Yes | - | Contact phone number |
| `country` | `VARCHAR(80)` | Yes | - | Country of operation |
| `is_active` | `BOOLEAN` | No | - | Account activation status (default `true`) |
| `created_at` / `updated_at` | `TIMESTAMP` | Yes | - | Record audit timestamps |

### 2. `carriers`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Carrier identifier |
| `name` | `VARCHAR(191)` | No | - | Carrier company name |
| `code` | `VARCHAR(30)` | No | Unique | Short carrier code (e.g., `MAERSK`, `DHL-GF`) |
| `contact_person` | `VARCHAR(191)` | Yes | - | Primary carrier account contact |
| `email` | `VARCHAR(191)` | Yes | - | Carrier operations email |
| `phone` | `VARCHAR(40)` | Yes | - | Carrier phone |
| `address` | `TEXT` | Yes | - | Carrier headquarters address |
| `status` | `VARCHAR(20)` | No | Index | `ACTIVE` or `INACTIVE` |

### 3. `locations`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Location / hub identifier |
| `name` | `VARCHAR(191)` | No | - | Port, airport, warehouse, or customs hub name |
| `city` | `VARCHAR(100)` | No | Index | City name |
| `country` | `VARCHAR(100)` | No | Index | Country name |
| `country_code` | `CHAR(2)` | No | - | ISO-3166 alpha-2 country code |
| `region` | `VARCHAR(40)` | No | Index | `SOUTHEAST_ASIA`, `EUROPE`, or `TRANSIT_HUB` |
| `address` | `TEXT` | Yes | - | Street or terminal address |
| `latitude` | `DECIMAL(10,7)` | No | - | Geographic latitude for Leaflet map |
| `longitude` | `DECIMAL(10,7)` | No | - | Geographic longitude for Leaflet map |
| `location_type` | `VARCHAR(40)` | No | Index | `PORT`, `AIRPORT`, `WAREHOUSE`, `CUSTOMS_HUB`, `DISTRIBUTION_CENTER` |

### 4. `shipments`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Shipment identifier |
| `shipment_number` | `VARCHAR(40)` | No | Unique | Auto-generated tracking number (`NXT-YYYYMM-XXXX`) |
| `customer_id` | `BIGINT UNSIGNED` | No | FK (`users.id`) | Owning customer (`restrictOnDelete`) |
| `operator_id` | `BIGINT UNSIGNED` | Yes | FK (`users.id`) | Assigned logistics operator (`nullOnDelete`) |
| `carrier_id` | `BIGINT UNSIGNED` | No | FK (`carriers.id`) | Assigned freight carrier (`restrictOnDelete`) |
| `origin_location_id` | `BIGINT UNSIGNED` | No | FK (`locations.id`) | Origin hub (`restrictOnDelete`) |
| `destination_location_id` | `BIGINT UNSIGNED` | No | FK (`locations.id`) | Destination hub (`restrictOnDelete`) |
| `cargo_type` | `VARCHAR(100)` | No | - | Cargo category |
| `cargo_description` | `TEXT` | No | - | Detailed goods description |
| `weight` | `DECIMAL(12,2)` | No | - | Total weight in kg |
| `volume` | `DECIMAL(12,2)` | No | - | Total volume in cubic meters |
| `cargo_value` | `DECIMAL(15,2)` | No | - | Declared cargo value |
| `cargo_currency` | `CHAR(3)` | No | - | ISO-4217 currency code for cargo value |
| `shipping_cost` | `DECIMAL(15,2)` | No | - | Freight charge amount |
| `shipping_currency` | `CHAR(3)` | No | - | ISO-4217 currency code for shipping cost |
| `expected_departure` | `DATETIME` | No | - | Planned departure timestamp (UTC) |
| `expected_arrival` | `DATETIME` | No | Index | Scheduled arrival baseline (UTC) |
| `estimated_arrival` | `DATETIME` | Yes | - | Latest estimated arrival / ETA (UTC) |
| `actual_departure` | `DATETIME` | Yes | - | Actual departure timestamp (UTC) |
| `actual_arrival` | `DATETIME` | Yes | - | Actual delivery timestamp (UTC) |
| `current_status` | `VARCHAR(30)` | No | Index | `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED` |
| `is_delayed` | `BOOLEAN` | No | Index | `true` when `delay_hours >= 12` (Group A threshold) |
| `delay_hours` | `DECIMAL(8,2)` | No | - | Calculated hours past `expected_arrival` |
| `delay_severity` | `VARCHAR(20)` | Yes | - | `LOW` (0–6h), `MEDIUM` (>6–24h), `HIGH` (>24h) |
| `delay_reason` | `TEXT` | Yes | - | Operational reason for delay |
| `notes` | `TEXT` | Yes | - | Optional remarks |

### 5. `shipment_items`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Cargo line item identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | FK (`shipments.id`) | Parent shipment (`cascadeOnDelete`) |
| `item_name` | `VARCHAR(191)` | No | - | Item name |
| `sku` | `VARCHAR(60)` | Yes | - | Stock keeping unit |
| `hs_code` | `VARCHAR(30)` | Yes | - | Harmonized System customs tariff code |
| `quantity` | `INT UNSIGNED` | No | - | Unit count |
| `unit_weight` | `DECIMAL(10,2)` | No | - | Weight per unit (kg) |
| `declared_value` | `DECIMAL(15,2)` | No | - | Line item declared value |
| `currency_code` | `CHAR(3)` | No | - | ISO-4217 currency code |

### 6. `tracking_events`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Tracking event identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | FK (`shipments.id`) | Parent shipment (`cascadeOnDelete`) |
| `event_type` | `VARCHAR(40)` | No | Index | Milestone or exception type |
| `event_time` | `DATETIME` | No | Index | Chronological event timestamp (UTC) |
| `location_name` | `VARCHAR(191)` | No | - | Checkpoint city / port / hub |
| `latitude` / `longitude` | `DECIMAL(10,7)` | Yes | - | Checkpoint coordinates for Leaflet map |
| `description` | `TEXT` | No | - | Event details |
| `is_exception` | `BOOLEAN` | No | - | Differentiates disruption events from normal milestones |
| `created_by` | `BIGINT UNSIGNED` | Yes | FK (`users.id`) | User who logged the event (`nullOnDelete`) |

### 7. `shipment_exceptions`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Exception case identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | FK (`shipments.id`) | Affected shipment (`cascadeOnDelete`) |
| `exception_type` | `VARCHAR(40)` | No | Index | `CUSTOMS_HOLD` (primary), `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| `severity` | `VARCHAR(20)` | No | Index | `LOW`, `MEDIUM`, `HIGH` |
| `status` | `VARCHAR(20)` | No | Index | `OPEN`, `INVESTIGATING`, `RESOLVED` |
| `location_name` | `VARCHAR(191)` | No | - | Where exception occurred |
| `latitude` / `longitude` | `DECIMAL(10,7)` | Yes | - | Optional coordinates |
| `detected_at` | `DATETIME` | No | - | Timestamp detected (UTC) |
| `resolved_at` | `DATETIME` | Yes | - | Timestamp resolved (UTC) |
| `reason` | `TEXT` | No | - | Root cause / customs hold reason |
| `resolution_notes` | `TEXT` | Yes | - | Actions taken to resolve |
| `reported_by` / `resolved_by` | `BIGINT UNSIGNED` | Yes | FK (`users.id`) | Operators/admins involved (`nullOnDelete`) |

### 8. `notifications`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Notification identifier |
| `user_id` | `BIGINT UNSIGNED` | No | FK (`users.id`) | Recipient user (`cascadeOnDelete`) |
| `shipment_id` | `BIGINT UNSIGNED` | Yes | FK (`shipments.id`) | Related shipment (`cascadeOnDelete`) |
| `type` | `VARCHAR(50)` | No | Index | `SHIPMENT_CREATED`, `STATUS_UPDATED`, `DELAY_DETECTED`, `CUSTOMS_HOLD`, `EXCEPTION_RESOLVED` |
| `title` | `VARCHAR(191)` | No | - | Notification heading |
| `message` | `TEXT` | No | - | Notification body |
| `read_at` | `DATETIME` | Yes | Index | Timestamp marked read (`null` = unread) |

### 9. `audit_logs`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Audit record identifier |
| `user_id` | `BIGINT UNSIGNED` | Yes | FK (`users.id`) | Acting user (`nullOnDelete`) |
| `action` | `VARCHAR(60)` | No | Index | Action identifier (e.g., `SHIPMENT_STATUS_CHANGED`) |
| `entity_type` | `VARCHAR(80)` | No | Index | Target model/entity name |
| `entity_id` | `BIGINT UNSIGNED` | Yes | Index | Target record ID |
| `description` | `TEXT` | No | - | Human-readable change summary |
| `metadata` | `JSON` | Yes | - | Structured context payload |
| `ip_address` | `VARCHAR(45)` | Yes | - | Client IPv4/IPv6 address |

### 10. `system_settings`
| Column | Type | Nullable | Key | Description |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK | Setting identifier |
| `key` | `VARCHAR(100)` | No | Unique | Configuration key (e.g., `delay_threshold_hours`) |
| `value` | `TEXT` | No | - | Stored value (`12` for Group A) |
| `description` | `VARCHAR(191)` | Yes | - | Configuration description |
| `updated_by` | `BIGINT UNSIGNED` | Yes | FK (`users.id`) | Admin who modified setting |

---

## Cardinality & Design Decisions

1. **`users` → `shipments` (`1:N`, twice: `customer_id` and `operator_id`)**:
   - A customer can own many shipments (`hasMany`), while each shipment belongs to exactly one customer (`restrictOnDelete` prevents accidental deletion of customer history).
2. **`carriers` → `shipments` (`1:N`)** & **`locations` → `shipments` (`1:N`)**:
   - Carrier and geographic port/hub metadata are normalized to keep coordinates consistent across timelines and Leaflet maps.
3. **`shipments` → `tracking_events` (`1:N`)**:
   - Append-only chronological audit trail; historical milestones are never overwritten when status transitions occur.
4. **`shipments` → `shipment_exceptions` (`1:N`)**:
   - Supports multiple independent disruptions (`CUSTOMS_HOLD`, `WEATHER_DELAY`, etc.) with `OPEN → INVESTIGATING → RESOLVED` accountability.
