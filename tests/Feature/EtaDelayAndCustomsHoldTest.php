<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\KpiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EtaDelayAndCustomsHoldTest extends TestCase
{
    use RefreshDatabase;

    private function createBaseEntities(): array
    {
        $operator = User::create([
            'name' => 'Ops',
            'email' => 'ops@groupa.io',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_OPERATOR,
            'is_active' => true,
        ]);

        $customer = User::create([
            'name' => 'Cust',
            'email' => 'cust@groupa.io',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAERSK', 'status' => 'ACTIVE']);

        $origin = Location::create([
            'name' => 'Tanjung Priok',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'region' => 'SOUTHEAST_ASIA',
            'latitude' => -6.1025,
            'longitude' => 106.8806,
            'location_type' => 'PORT',
        ]);

        $dest = Location::create([
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'country_code' => 'NL',
            'region' => 'EUROPE',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
            'location_type' => 'PORT',
        ]);

        return compact('operator', 'customer', 'carrier', 'origin', 'dest');
    }

    public function test_group_a_12_hour_delay_threshold_and_severity_rules(): void
    {
        $fx = $this->createBaseEntities();
        $etaService = app(EtaService::class);

        $this->assertEquals(12.0, $etaService->getDelayThresholdHours());

        $expectedArrival = now('UTC')->addDays(5);

        $shipment = new Shipment([
            'shipment_number' => 'NXT-202611-3001',
            'customer_id' => $fx['customer']->id,
            'carrier_id' => $fx['carrier']->id,
            'origin_location_id' => $fx['origin']->id,
            'destination_location_id' => $fx['dest']->id,
            'cargo_type' => 'Electronics',
            'cargo_description' => 'Modules',
            'weight' => 1000,
            'volume' => 10,
            'cargo_value' => 25000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 250,
            'shipping_currency' => 'EUR',
            'expected_departure' => now('UTC')->subDays(2),
            'expected_arrival' => $expectedArrival,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        // +6h: delay indication LOW, NOT flagged as Group A 12h breach
        $eval6 = $etaService->evaluate($shipment, $expectedArrival->copy()->addHours(6));
        $this->assertTrue($eval6['has_delay_indication']);
        $this->assertFalse($eval6['is_delayed']);
        $this->assertEquals('LOW', $eval6['severity']);

        // +12h: meets Group A 12h threshold -> is_delayed = true, severity MEDIUM
        $eval12 = $etaService->evaluate($shipment, $expectedArrival->copy()->addHours(12));
        $this->assertTrue($eval12['is_delayed']);
        $this->assertEquals(12.0, $eval12['delay_hours']);
        $this->assertEquals('MEDIUM', $eval12['severity']);

        // +28h: HIGH severity (>24h)
        $eval28 = $etaService->evaluate($shipment, $expectedArrival->copy()->addHours(28));
        $this->assertTrue($eval28['is_delayed']);
        $this->assertEquals(28.0, $eval28['delay_hours']);
        $this->assertEquals('HIGH', $eval28['severity']);
    }

    public function test_customs_hold_lifecycle_creates_notifications_and_audit_logs(): void
    {
        $fx = $this->createBaseEntities();

        $shipment = Shipment::create([
            'shipment_number' => 'NXT-202611-4001',
            'customer_id' => $fx['customer']->id,
            'operator_id' => $fx['operator']->id,
            'carrier_id' => $fx['carrier']->id,
            'origin_location_id' => $fx['origin']->id,
            'destination_location_id' => $fx['dest']->id,
            'cargo_type' => 'Electronics',
            'cargo_description' => 'PLC',
            'weight' => 2000,
            'volume' => 12,
            'cargo_value' => 25000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 250,
            'shipping_currency' => 'EUR',
            'expected_departure' => now('UTC')->subDays(10),
            'expected_arrival' => now('UTC')->addHours(10),
            'estimated_arrival' => now('UTC')->addHours(10),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        // Log CUSTOMS_HOLD with revised ETA (+15h) -> triggers delay & customs notification
        $res = $this->actingAs($fx['operator'], 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/exceptions", [
                'exception_type' => 'CUSTOMS_HOLD',
                'severity' => 'MEDIUM',
                'location_name' => 'Rotterdam Customs Gate',
                'reason' => 'HS code verification required.',
                'estimated_arrival' => $shipment->expected_arrival->copy()->addHours(15)->toIso8601String(),
            ])->assertStatus(201);

        $exceptionId = $res->json('data.id');
        $this->assertTrue($shipment->fresh()->is_delayed);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $fx['customer']->id,
            'shipment_id' => $shipment->id,
            'type' => 'CUSTOMS_HOLD',
        ]);

        // Resolve CUSTOMS_HOLD
        $this->actingAs($fx['operator'], 'sanctum')
            ->patchJson("/api/exceptions/{$exceptionId}", [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Certificate of Origin verified.',
            ])->assertStatus(200)
            ->assertJsonPath('data.status', 'RESOLVED');

        $this->assertNotNull($shipment->exceptions()->first()->resolved_at);
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'event_type' => 'EXCEPTION_RESOLVED',
        ]);
    }

    public function test_on_time_delivery_rate_kpi_excludes_non_delivered_shipments(): void
    {
        $fx = $this->createBaseEntities();

        $base = [
            'customer_id' => $fx['customer']->id,
            'carrier_id' => $fx['carrier']->id,
            'origin_location_id' => $fx['origin']->id,
            'destination_location_id' => $fx['dest']->id,
            'cargo_type' => 'Goods',
            'cargo_description' => 'Goods',
            'weight' => 100,
            'volume' => 1,
            'cargo_value' => 1000,
            'cargo_currency' => 'SGD',
            'shipping_cost' => 100,
            'shipping_currency' => 'EUR',
            'expected_departure' => now('UTC')->subDays(20),
            'expected_arrival' => now('UTC')->subDays(5),
        ];

        // 2 Delivered On-Time
        Shipment::create($base + [
            'shipment_number' => 'NXT-KPI-1',
            'actual_arrival' => now('UTC')->subDays(5)->subHours(2),
            'current_status' => Shipment::STATUS_DELIVERED,
        ]);
        Shipment::create($base + [
            'shipment_number' => 'NXT-KPI-2',
            'actual_arrival' => now('UTC')->subDays(5),
            'current_status' => Shipment::STATUS_DELIVERED,
        ]);

        // 1 Delivered Late
        Shipment::create($base + [
            'shipment_number' => 'NXT-KPI-3',
            'actual_arrival' => now('UTC')->subDays(5)->addHours(14),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => true,
            'delay_hours' => 14,
        ]);

        // 1 Still IN_TRANSIT (must NOT enter denominator)
        Shipment::create($base + [
            'shipment_number' => 'NXT-KPI-4',
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $kpi = app(KpiService::class)->getDashboardData();

        $this->assertEquals(3, $kpi['kpis']['delivered']);
        $this->assertEquals(2, $kpi['kpis']['on_time_delivered']);
        $this->assertEquals(66.7, $kpi['kpis']['on_time_delivery_rate']);
    }
}
