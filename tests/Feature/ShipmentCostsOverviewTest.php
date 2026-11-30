<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentCostsOverviewTest extends TestCase
{
    use RefreshDatabase;

    private function seedCostFixtures(): array
    {
        $jakarta = Location::create([
            'name' => 'Tanjung Priok Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'region' => 'SOUTHEAST_ASIA',
            'latitude' => -6.1018,
            'longitude' => 106.8837,
            'is_hub' => true,
        ]);

        $singapore = Location::create([
            'name' => 'Port of Singapore',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'country_code' => 'SG',
            'region' => 'SOUTHEAST_ASIA',
            'latitude' => 1.2644,
            'longitude' => 103.8400,
            'is_hub' => true,
        ]);

        $rotterdam = Location::create([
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

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $shipmentA = Shipment::create([
            'shipment_number' => 'NXT-202611-1001',
            'customer_id' => $customerA->id,
            'operator_id' => $admin->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $rotterdam->id,
            'cargo_type' => 'Electronics',
            'cargo_description' => 'Semiconductor Panels',
            'weight' => 4200,
            'volume' => 18,
            'cargo_value' => 25000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 250,
            'shipping_currency' => 'EUR',
            'expected_departure' => now('UTC')->subDays(3),
            'expected_arrival' => now('UTC')->addDays(10),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $shipmentB = Shipment::create([
            'shipment_number' => 'NXT-202611-2002',
            'customer_id' => $customerB->id,
            'operator_id' => $admin->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $singapore->id,
            'destination_location_id' => $rotterdam->id,
            'cargo_type' => 'Medical Equipment',
            'cargo_description' => 'Diagnostic Scanners',
            'weight' => 1500,
            'volume' => 9,
            'cargo_value' => 8500,
            'cargo_currency' => 'SGD',
            'shipping_cost' => 320,
            'shipping_currency' => 'USD',
            'expected_departure' => now('UTC')->subDays(2),
            'expected_arrival' => now('UTC')->addDays(9),
            'current_status' => Shipment::STATUS_BOOKED,
        ]);

        return compact('admin', 'customerA', 'customerB', 'shipmentA', 'shipmentB');
    }

    public function test_admin_can_view_multi_currency_shipment_costs_and_update_values(): void
    {
        $fx = $this->seedCostFixtures();

        $res = $this->actingAs($fx['admin'])->get(route('shipment-costs.index'));

        $res->assertStatus(200)
            ->assertSee('Shipment Costs')
            ->assertSee('NXT-202611-1001')
            ->assertSee('NXT-202611-2002')
            ->assertSee('IDR 25.000.000')
            ->assertSee('EUR 250,00')
            ->assertSee('SGD 8,500.00')
            ->assertSee('USD 320.00');

        // Filter by shipping currency EUR -> only shipmentA visible
        $this->actingAs($fx['admin'])
            ->get(route('shipment-costs.index', ['shipping_currency' => 'EUR']))
            ->assertStatus(200)
            ->assertSee('NXT-202611-1001')
            ->assertDontSee('NXT-202611-2002');

        // Admin updates cargo_value & shipping_cost with international currencies
        $this->actingAs($fx['admin'])
            ->patch(route('shipment-costs.update', $fx['shipmentA']), [
                'cargo_value' => 12000,
                'cargo_currency' => 'MYR',
                'shipping_cost' => 280,
                'shipping_currency' => 'EUR',
            ])
            ->assertRedirect(route('shipment-costs.index'));

        $fx['shipmentA']->refresh();
        $this->assertEquals(12000, (float) $fx['shipmentA']->cargo_value);
        $this->assertEquals('MYR', $fx['shipmentA']->cargo_currency);
        $this->assertEquals(280, (float) $fx['shipmentA']->shipping_cost);
        $this->assertEquals('EUR', $fx['shipmentA']->shipping_currency);
    }

    public function test_customer_sees_only_own_shipment_costs_and_cannot_modify_them(): void
    {
        $fx = $this->seedCostFixtures();

        $res = $this->actingAs($fx['customerA'])->get(route('shipment-costs.index'));
        $res->assertStatus(200)
            ->assertSee('NXT-202611-1001')
            ->assertSee('IDR 25.000.000')
            ->assertSee('EUR 250,00')
            ->assertDontSee('NXT-202611-2002')
            ->assertDontSee('SGD 8,500.00');

        // Customer cannot update costs
        $this->actingAs($fx['customerA'])
            ->patch(route('shipment-costs.update', $fx['shipmentA']), [
                'cargo_value' => 1,
                'cargo_currency' => 'USD',
                'shipping_cost' => 1,
                'shipping_currency' => 'USD',
            ])
            ->assertStatus(403);
    }

    public function test_dashboards_and_shipment_detail_render_without_payment_gateway_artifacts(): void
    {
        $fx = $this->seedCostFixtures();

        $this->actingAs($fx['admin'])
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Multi-Currency Logistic Cost Overview')
            ->assertDontSee('QRIS');

        $this->actingAs($fx['customerA'])
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('My Shipment Costs')
            ->assertDontSee('QRIS');

        $this->actingAs($fx['customerA'])
            ->get(route('shipments.show', $fx['shipmentA']))
            ->assertStatus(200)
            ->assertSee('Cargo &amp; Multi-Currency Valuation', false)
            ->assertDontSee('Midtrans')
            ->assertDontSee('Bayar Sekarang');

        // Retired payment routes must return 404
        $this->actingAs($fx['admin'])->get('/payments')->assertStatus(404);
        $this->postJson('/api/payments/midtrans/webhook', [])->assertStatus(404);
        $this->postJson('/midtrans/webhook', [])->assertStatus(404);
    }
}
