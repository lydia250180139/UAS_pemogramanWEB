<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function seedCoreActors(): array
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.io',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $operator = User::create([
            'name' => 'Operator User',
            'email' => 'operator@test.io',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_OPERATOR,
            'is_active' => true,
        ]);

        $customerA = User::create([
            'name' => 'Customer Alpha',
            'email' => 'alpha@test.io',
            'company_name' => 'Alpha Secret Co',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $customerB = User::create([
            'name' => 'Customer Beta',
            'email' => 'beta@test.io',
            'company_name' => 'Beta Trading',
            'password' => Hash::make('SecretPass123!'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAERSK',
            'status' => 'ACTIVE',
        ]);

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

        $shipmentA = Shipment::create([
            'shipment_number' => 'NXT-202611-9001',
            'customer_id' => $customerA->id,
            'operator_id' => $operator->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Electronics',
            'cargo_description' => 'PLC Modules',
            'weight' => 1200,
            'volume' => 8,
            'cargo_value' => 25000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 250,
            'shipping_currency' => 'EUR',
            'expected_departure' => now('UTC')->subDays(5),
            'expected_arrival' => now('UTC')->addDays(10),
            'estimated_arrival' => now('UTC')->addDays(10),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        return compact('admin', 'operator', 'customerA', 'customerB', 'carrier', 'origin', 'dest', 'shipmentA');
    }

    public function test_valid_and_invalid_login_on_web_and_api(): void
    {
        $actors = $this->seedCoreActors();

        // Invalid web login
        $this->post('/login', [
            'email' => $actors['customerA']->email,
            'password' => 'WrongPassword',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Valid web login
        $this->post('/login', [
            'email' => $actors['customerA']->email,
            'password' => 'SecretPass123!',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($actors['customerA']);

        // Invalid API login
        $this->postJson('/api/login', [
            'email' => $actors['admin']->email,
            'password' => 'WrongPassword',
        ])->assertStatus(401);

        // Valid API login
        $this->postJson('/api/login', [
            'email' => $actors['admin']->email,
            'password' => 'SecretPass123!',
        ])->assertStatus(200)->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_unauthenticated_users_are_blocked_from_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
        $this->getJson('/api/shipments')->assertStatus(401);
        $this->getJson('/api/user')->assertStatus(401);
    }

    public function test_customer_cannot_access_other_customers_shipment_or_admin_routes(): void
    {
        $actors = $this->seedCoreActors();

        // Customer B cannot view Customer A's shipment on web or API
        $this->actingAs($actors['customerB'])
            ->get('/shipments/'.$actors['shipmentA']->id)
            ->assertStatus(403);

        $this->actingAs($actors['customerB'], 'sanctum')
            ->getJson('/api/shipments/'.$actors['shipmentA']->id)
            ->assertStatus(403);

        // Customer A CAN view their own shipment
        $this->actingAs($actors['customerA'])
            ->get('/shipments/'.$actors['shipmentA']->id)
            ->assertStatus(200);

        // Customer cannot create or delete shipments or access admin settings
        $this->actingAs($actors['customerA'], 'sanctum')
            ->postJson('/api/shipments', [])
            ->assertStatus(403);

        $this->actingAs($actors['customerA'])
            ->get('/admin/users')
            ->assertStatus(403);
    }

    public function test_operator_cannot_perform_admin_only_actions(): void
    {
        $actors = $this->seedCoreActors();

        // Operator cannot delete shipment
        $this->actingAs($actors['operator'], 'sanctum')
            ->deleteJson('/api/shipments/'.$actors['shipmentA']->id)
            ->assertStatus(403);

        // Operator cannot create carrier or access admin settings
        $this->actingAs($actors['operator'], 'sanctum')
            ->postJson('/api/carriers', [
                'name' => 'Test Carrier',
                'code' => 'TST',
                'status' => 'ACTIVE',
            ])->assertStatus(403);

        $this->actingAs($actors['operator'])
            ->get('/admin/settings')
            ->assertStatus(403);
    }

    public function test_public_landing_tracking_hides_customer_personal_information(): void
    {
        $actors = $this->seedCoreActors();

        $response = $this->get('/?tracking_number='.$actors['shipmentA']->shipment_number);

        $response->assertStatus(200);
        $response->assertSee($actors['shipmentA']->shipment_number);
        $response->assertSee('Jakarta');
        $response->assertSee('Rotterdam');
        $response->assertDontSee('Customer Alpha');
        $response->assertDontSee('alpha@test.io');
        $response->assertDontSee('Alpha Secret Co');
    }
}
