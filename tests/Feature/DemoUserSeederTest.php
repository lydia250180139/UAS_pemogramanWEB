<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_user_seeder_is_idempotent_and_preserves_existing_users(): void
    {
        $existingUser = User::create([
            'name' => 'Existing User',
            'email' => 'existing@nextrack.io',
            'password' => Hash::make('ExistingPass#123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);

        // Existing user untouched
        $this->assertDatabaseHas('users', [
            'id' => $existingUser->id,
            'email' => 'existing@nextrack.io',
            'role' => User::ROLE_CUSTOMER,
        ]);

        // Exactly 4 users total (1 existing + 3 official demo accounts, zero duplicates)
        $this->assertEquals(4, User::count());

        $admin = User::where('email', 'admin@nextrack.test')->firstOrFail();
        $operator = User::where('email', 'operator@nextrack.test')->firstOrFail();
        $customer = User::where('email', 'customer@nextrack.test')->firstOrFail();

        $this->assertEquals('admin', $admin->role);
        $this->assertEquals('operator', $operator->role);
        $this->assertEquals('customer', $customer->role);

        $this->assertTrue(Hash::check('NexTrack#Admin2026!', $admin->password));
        $this->assertTrue(Hash::check('NexTrack#Operator2026!', $operator->password));
        $this->assertTrue(Hash::check('NexTrack#Customer2026!', $customer->password));
    }

    public function test_demo_accounts_login_and_role_middleware_enforces_portals(): void
    {
        $this->seed(DemoUserSeeder::class);

        // 1. Admin login & portal + admin middleware
        $this->post('/login', [
            'email' => 'admin@nextrack.test',
            'password' => 'NexTrack#Admin2026!',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertStatus(200)->assertSee('Administrator Executive Dashboard');
        $this->get('/admin/users')->assertStatus(200);
        $this->post('/logout');

        // 2. Operator login & portal + role middleware (allowed on /exceptions, blocked on /admin/users)
        $this->post('/login', [
            'email' => 'operator@nextrack.test',
            'password' => 'NexTrack#Operator2026!',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertStatus(200)->assertSee('Logistics Operator Control Tower');
        $this->get('/exceptions')->assertStatus(200);
        $this->get('/admin/users')->assertStatus(403);
        $this->post('/logout');

        // 3. Customer login & portal + role middleware (blocked on /exceptions and /admin/users)
        $this->post('/login', [
            'email' => 'customer@nextrack.test',
            'password' => 'NexTrack#Customer2026!',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertStatus(200)->assertSee('My Shipment Visibility Dashboard');
        $this->get('/shipments')->assertStatus(200);
        $this->get('/exceptions')->assertStatus(403);
        $this->get('/admin/users')->assertStatus(403);
    }
}
