# NEXTRACK Automated Test Evidence & UAS Demo Checklist

## 1. Automated PHPUnit Test Suite

Command executed:
```bash
php artisan test
```

### Covered Verification Suites

| Test Suite | Test Cases Covered |
|---|---|
| `Tests\Feature\DemoUserSeederTest` | Idempotent `DemoUserSeeder`, non-destructive preservation of existing users, bcrypt verification, portal login & role middleware enforcement (`admin`, `operator`, `customer`) |
| `Tests\Feature\AuthAndAuthorizationTest` | Valid/invalid Web & API login, unauthenticated `302`/`401` guards, strict customer shipment isolation (`403`), operator boundary enforcement (`403`), public tracking PII omission |
| `Tests\Feature\ShipmentLifecycleAndTrackingTest` | Shipment creation validation (`422`), unique auto-generated `NXT-YYYYMM-XXXX`, currency code persistence, sequential lifecycle transitions (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`), rejection of skipped/reversed/terminal changes, chronological tracking history enforcement |
| `Tests\Feature\EtaDelayAndCustomsHoldTest` | Group A 12-hour delay threshold (`6h LOW` non-breach vs `12h MEDIUM` breach vs `28h HIGH`), `CUSTOMS_HOLD` creation & resolution notifications/audit logs, On-Time Delivery Rate formula excluding non-delivered shipments |
| `Tests\Unit\CurrencyAndExternalApiTest` | Country currency mapping, formatting with codes, external API mocking (`Http::fake`) for Geocoding, Weather, and Exchange Rate success & failure fallbacks |

---

## 2. UAS Final Demo Walkthrough Checklist

1. **Public Landing & Sanitized Tracking**: Open `/` and search `NXT-202611-0001` to inspect the Leaflet route map, timeline, and `CUSTOMS_HOLD` status without exposing customer personal details.
2. **Role-Based Login**: Sign in sequentially as `admin@nextrack.test`, `operator@nextrack.test`, and `customer@nextrack.test` to demonstrate the three distinct dashboards.
3. **Create Shipment & Advance Lifecycle**: As Operator (`operator@nextrack.test`), create a new Southeast Asia → Europe shipment and advance `CREATED → BOOKED → PICKED_UP → IN_TRANSIT`.
4. **Add Tracking Event & Trigger 12h Delay**: Append a tracking checkpoint with updated ETA `>= 12 hours` past `expected_arrival` to trigger the Group A `DELAYED` flag and severity badge.
5. **Customs Hold Lifecycle**: Log a `CUSTOMS_HOLD` exception, inspect the alert on the dashboard/timeline, then transition it to `RESOLVED` with resolution notes.
6. **Dashboard & KPI**: Verify database-driven **On-Time Delivery Rate** (`(On-Time Delivered / Total Delivered) × 100%`) and Chart.js visualizations update dynamically.
7. **REST API & Authorization Isolation**: Issue a Sanctum token via `POST /api/login` in Postman, query `GET /api/shipments`, and verify a customer token receives `403 Forbidden` when requesting another customer's shipment.
