<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShipmentLifecycleAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function setupFixtures(): array
    {
        $operator = User::create([
            'name' => 'Ops',
            'email' => 'ops@test.io',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_OPERATOR,
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.io',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $customer = User::create([
            'name' => 'Customer',
            'email' => 'cust@test.io',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $carrier = Carrier::create(['name' => 'DHL Global', 'code' => 'DHL-GF', 'status' => 'ACTIVE']);

        $origin = Location::create([
            'name' => 'PSA Tuas',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'country_code' => 'SG',
            'region' => 'SOUTHEAST_ASIA',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
            'location_type' => 'PORT',
        ]);

        $dest = Location::create([
            'name' => 'Port of Hamburg',
            'city' => 'Hamburg',
            'country' => 'Germany',
            'country_code' => 'DE',
            'region' => 'EUROPE',
            'latitude' => 53.5461,
            'longitude' => 9.9661,
            'location_type' => 'PORT',
        ]);

        return compact('operator', 'admin', 'customer', 'carrier', 'origin', 'dest');
    }

    public function test_shipment_creation_validation_and_currency_storage(): void
    {
        $fx = $this->setupFixtures();

        // Invalid payload fails with 422
        $this->actingAs($fx['operator'], 'sanctum')
            ->postJson('/api/shipments', [
                'customer_id' => $fx['customer']->id,
                'cargo_currency' => 'ZZZ', // invalid currency code
            ])->assertStatus(422);

        // Valid shipment creation stores currency codes & auto-generates unique shipment_number
        $response = $this->actingAs($fx['operator'], 'sanctum')
            ->postJson('/api/shipments', [
                'customer_id' => $fx['customer']->id,
                'carrier_id' => $fx['carrier']->id,
                'origin_location_id' => $fx['origin']->id,
                'destination_location_id' => $fx['dest']->id,
                'cargo_type' => 'Medical Diagnostics',
                'cargo_description' => 'Optical sensors',
                'weight' => 980.5,
                'volume' => 6.4,
                'cargo_value' => 8500,
                'cargo_currency' => 'SGD',
                'shipping_cost' => 320,
                'shipping_currency' => 'EUR',
                'expected_departure' => now('UTC')->toIso8601String(),
                'expected_arrival' => now('UTC')->addDays(15)->toIso8601String(),
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.current_status', 'CREATED')
            ->assertJsonPath('data.cargo_currency', 'SGD')
            ->assertJsonPath('data.shipping_currency', 'EUR')
            ->assertJsonPath('data.cargo_value_formatted', 'SGD 8,500.00');

        $this->assertDatabaseHas('shipments', [
            'cargo_currency' => 'SGD',
            'shipping_currency' => 'EUR',
            'current_status' => 'CREATED',
        ]);
    }

    public function test_strict_shipment_lifecycle_blocks_skipping_and_terminal_mutation(): void
    {
        $fx = $this->setupFixtures();

        $create = $this->actingAs($fx['operator'], 'sanctum')
            ->postJson('/api/shipments', [
                'customer_id' => $fx['customer']->id,
                'carrier_id' => $fx['carrier']->id,
                'origin_location_id' => $fx['origin']->id,
                'destination_location_id' => $fx['dest']->id,
                'cargo_type' => 'Electronics',
                'cargo_description' => 'PLC',
                'weight' => 500,
                'volume' => 4,
                'cargo_value' => 12000,
                'cargo_currency' => 'MYR',
                'shipping_cost' => 280,
                'shipping_currency' => 'EUR',
                'expected_departure' => now('UTC')->subDays(10)->toIso8601String(),
                'expected_arrival' => now('UTC')->addDays(5)->toIso8601String(),
            ])->assertStatus(201);

        $shipmentId = $create->json('data.id');

        // Cannot jump CREATED -> IN_TRANSIT
        $this->actingAs($fx['operator'], 'sanctum')
            ->patchJson("/api/shipments/{$shipmentId}/status", ['status' => 'IN_TRANSIT'])
            ->assertStatus(422);

        // Valid sequential progression: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $idx => $nextStatus) {
            $this->actingAs($fx['operator'], 'sanctum')
                ->patchJson("/api/shipments/{$shipmentId}/status", [
                    'status' => $nextStatus,
                    'event_time' => now('UTC')->addMinutes($idx + 1)->toIso8601String(),
                    'location_name' => "Checkpoint {$nextStatus}",
                ])->assertStatus(200)
                ->assertJsonPath('data.current_status', $nextStatus);
        }

        // Terminal DELIVERED cannot transition backwards or change status
        $this->actingAs($fx['operator'], 'sanctum')
            ->patchJson("/api/shipments/{$shipmentId}/status", ['status' => 'IN_TRANSIT'])
            ->assertStatus(422);

        // All 5 historical lifecycle tracking events preserved
        $this->assertEquals(5, Shipment::find($shipmentId)->trackingEvents()->count());
    }

    public function test_tracking_events_preserve_history_and_enforce_chronological_order(): void
    {
        $fx = $this->setupFixtures();

        $shipment = Shipment::create([
            'shipment_number' => 'NXT-202611-7777',
            'customer_id' => $fx['customer']->id,
            'operator_id' => $fx['operator']->id,
            'carrier_id' => $fx['carrier']->id,
            'origin_location_id' => $fx['origin']->id,
            'destination_location_id' => $fx['dest']->id,
            'cargo_type' => 'Machinery',
            'cargo_description' => 'Valves',
            'weight' => 1000,
            'volume' => 5,
            'cargo_value' => 10000,
            'cargo_currency' => 'SGD',
            'shipping_cost' => 300,
            'shipping_currency' => 'EUR',
            'expected_departure' => now('UTC')->subDays(5),
            'expected_arrival' => now('UTC')->addDays(5),
            'estimated_arrival' => now('UTC')->addDays(5),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $t1 = now('UTC')->subHours(10)->toIso8601String();
        $t0 = now('UTC')->subHours(20)->toIso8601String();

        $this->actingAs($fx['operator'], 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/tracking", [
                'event_type' => 'IN_TRANSIT',
                'event_time' => $t1,
                'location_name' => 'Suez Canal, Egypt',
                'latitude' => 31.2653,
                'longitude' => 32.3019,
                'description' => 'Cleared Suez northbound.',
            ])->assertStatus(201);

        // Earlier timestamp must be rejected
        $this->actingAs($fx['operator'], 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/tracking", [
                'event_type' => 'IN_TRANSIT',
                'event_time' => $t0,
                'location_name' => 'Colombo',
                'description' => 'Out-of-order timestamp',
            ])->assertStatus(422);

        $this->assertEquals(1, $shipment->trackingEvents()->count());
    }
}
