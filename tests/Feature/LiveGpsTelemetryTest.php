<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\TelemetryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveGpsTelemetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_telemetry_service_computes_progress_coordinates_and_distance(): void
    {
        $origin = Location::create([
            'name' => 'Tanjung Priok Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'region' => 'SOUTHEAST_ASIA',
            'latitude' => -6.1018,
            'longitude' => 106.8837,
            'is_hub' => true,
        ]);

        $dest = Location::create([
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'country_code' => 'NL',
            'region' => 'EUROPE',
            'latitude' => 51.9500,
            'longitude' => 4.1400,
            'is_hub' => true,
        ]);

        $carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAEU',
            'transport_type' => 'OCEAN',
            'contact_email' => 'ops@maersk.com',
            'status' => 'ACTIVE',
        ]);

        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);

        $shipment = Shipment::create([
            'shipment_number' => 'NXT-202611-9999',
            'customer_id' => $user->id,
            'operator_id' => $user->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'FCL Container',
            'cargo_description' => 'Coffee & Textiles',
            'weight' => 18000,
            'volume' => 33,
            'cargo_value' => 250000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 2800,
            'shipping_currency' => 'EUR',
            'expected_departure' => now('UTC')->subDays(5),
            'expected_arrival' => now('UTC')->addDays(10),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $service = new TelemetryService();
        $telemetry = $service->getTelemetry($shipment);

        $this->assertEquals('NXT-202611-9999', $telemetry['shipment_number']);
        $this->assertGreaterThan(0, $telemetry['progress_percent']);
        $this->assertLessThanOrEqual(100, $telemetry['progress_percent']);
        $this->assertGreaterThan(8000, $telemetry['navigation']['total_distance_km']);
        $this->assertArrayHasKey('latitude', $telemetry['current_position']);
        $this->assertArrayHasKey('longitude', $telemetry['current_position']);
        $this->assertNotEmpty($telemetry['route_arc']);
    }

    public function test_api_shipment_telemetry_endpoint(): void
    {
        $origin = Location::create([
            'name' => 'Port of Singapore',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'country_code' => 'SG',
            'region' => 'SOUTHEAST_ASIA',
            'latitude' => 1.2644,
            'longitude' => 103.8400,
            'is_hub' => true,
        ]);

        $dest = Location::create([
            'name' => 'Port of Hamburg',
            'city' => 'Hamburg',
            'country' => 'Germany',
            'country_code' => 'DE',
            'region' => 'EUROPE',
            'latitude' => 53.5400,
            'longitude' => 9.9800,
            'is_hub' => true,
        ]);

        $carrier = Carrier::create([
            'name' => 'Hapag-Lloyd',
            'code' => 'HLCU',
            'transport_type' => 'OCEAN',
            'contact_email' => 'ops@hlag.com',
            'status' => 'ACTIVE',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $shipment = Shipment::create([
            'shipment_number' => 'NXT-202611-8888',
            'customer_id' => $admin->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Machinery',
            'cargo_description' => 'Industrial Machinery & Spare Parts',
            'weight' => 5000,
            'volume' => 12,
            'cargo_value' => 8500,
            'cargo_currency' => 'SGD',
            'shipping_cost' => 320,
            'shipping_currency' => 'EUR',
            'expected_departure' => now('UTC'),
            'expected_arrival' => now('UTC')->addDays(12),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/shipments/{$shipment->id}/telemetry");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.shipment_number', 'NXT-202611-8888')
            ->assertJsonStructure([
                'success',
                'data' => [
                    'shipment_number',
                    'current_status',
                    'progress_percent',
                    'signal_status',
                    'current_position' => ['latitude', 'longitude', 'location_name'],
                    'navigation' => ['total_distance_km', 'speed_knots', 'heading_degrees'],
                    'route_arc',
                ],
            ]);
    }
}
