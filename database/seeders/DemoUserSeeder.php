<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    /**
     * Seed official local UAS demonstration accounts without altering other users.
     */
    public function run(): void
    {
        $demoAccounts = [
            [
                'email' => 'admin@nextrack.test',
                'name' => 'NEXTRACK Demo Administrator',
                'password' => 'NexTrack#Admin2026!',
                'role' => User::ROLE_ADMIN,
                'company_name' => 'NEXTRACK Global HQ',
                'phone' => '+62-21-5550-1001',
                'country' => 'Indonesia',
            ],
            [
                'email' => 'operator@nextrack.test',
                'name' => 'NEXTRACK Demo Logistics Operator',
                'password' => 'NexTrack#Operator2026!',
                'role' => User::ROLE_OPERATOR,
                'company_name' => 'NEXTRACK SEA-EU Operations',
                'phone' => '+62-21-5550-1002',
                'country' => 'Indonesia',
            ],
            [
                'email' => 'customer@nextrack.test',
                'name' => 'NEXTRACK Demo Customer',
                'password' => 'NexTrack#Customer2026!',
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Archipelago Export Demo',
                'phone' => '+62-21-5550-1003',
                'country' => 'Indonesia',
            ],
        ];

        foreach ($demoAccounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'role' => $account['role'],
                    'company_name' => $account['company_name'],
                    'phone' => $account['phone'],
                    'country' => $account['country'],
                    'is_active' => true,
                    'email_verified_at' => now('UTC'),
                ]
            );
        }
    }
}
