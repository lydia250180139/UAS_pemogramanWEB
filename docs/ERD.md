# NEXTRACK Database Design & ERD (Group A)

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
        char cargo_currency "IDR,SGD,MYR,THB,VND,PHP,EUR,GBP,CHF,USD"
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

## Cardinality & Design Justification

1. **`users` → `shipments` (`1:N`, twice: `customer_id` and `operator_id`)**:
   - One customer can own many shipments (`hasMany`), while each shipment belongs to exactly one customer (`restrictOnDelete` prevents accidental deletion of customer history).
   - One operator can be assigned many shipments (`operator_id` is nullable with `nullOnDelete`).
2. **`carriers` → `shipments` (`1:N`)**:
   - A carrier handles many international shipments; each shipment is assigned to one carrier (`restrictOnDelete`).
3. **`locations` → `shipments` (`1:N`, twice: `origin_location_id` and `destination_location_id`)**:
   - Normalized master table stores consistent port/hub coordinates (`latitude`, `longitude`) and `country_code` instead of duplicating coordinates across shipment records.
4. **`shipments` → `shipment_items` (`1:N`)**:
   - Separates itemized cargo manifests (SKU, HS Code, quantity, declared value + `currency_code`) from shipment header totals (`cascadeOnDelete`).
5. **`shipments` → `tracking_events` (`1:N`)**:
   - Append-only chronological history. Storing historical events in a child table guarantees prior milestones are never overwritten when status transitions or checkpoints occur.
6. **`shipments` → `shipment_exceptions` (`1:N`)**:
   - A shipment can experience multiple disruptions (e.g., `CUSTOMS_HOLD`, `PORT_CONGESTION`), each tracked independently from `OPEN` to `INVESTIGATING` to `RESOLVED` with timestamps and responsible actors.
7. **Multi-Currency Columns (`cargo_currency`, `shipping_currency`, `currency_code`)**:
   - Explicit 3-letter ISO currency codes are persisted alongside every monetary amount in MySQL so formatting and reporting never assume a single global currency.
8. **`system_settings`**:
   - Persists Group A's configurable `delay_threshold_hours = 12` in the database so Administrators can inspect or update operational rules without editing code.
