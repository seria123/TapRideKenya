<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'TapRide Admin', 'email' => 'admin@tapride.local', 'phone' => '254700000001', 'role' => 'admin'],
            ['name' => 'Demo Passenger', 'email' => 'passenger@tapride.local', 'phone' => '254700000002', 'role' => 'passenger'],
            ['name' => 'Demo Conductor', 'email' => 'conductor@tapride.local', 'phone' => '254700000003', 'role' => 'conductor'],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'phone' => $account['phone'],
                    'role' => $account['role'],
                    'password' => Hash::make('Password123!'),
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
