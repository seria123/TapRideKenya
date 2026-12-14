<?php

namespace Database\Seeders;

use App\Models\Route;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class TransportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $route = Route::updateOrCreate(
            ['code' => 'NBO-01'],
            [
                'name' => 'Nairobi CBD - Westlands',
                'default_fare_cents' => 5000,
                'is_active' => true,
            ],
        );

        $vehicle = Vehicle::updateOrCreate(
            ['registration_number' => 'KDA 100A'],
            [
                'fleet_name' => 'TapRide Demo Fleet',
                'is_active' => true,
            ],
        );

        $conductor = User::where('email', 'conductor@tapride.local')->first();

        if ($conductor) {
            Trip::updateOrCreate(
                ['id' => 1],
                [
                    'route_id' => $route->id,
                    'vehicle_id' => $vehicle->id,
                    'conductor_id' => $conductor->id,
                    'status' => 'active',
                    'started_at' => now(),
                    'ended_at' => null,
                ],
            );
        }
    }
}
