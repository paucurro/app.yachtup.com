<?php

namespace Database\Seeders;

use App\Enums\VehicleType;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = [
            ['Renault Trafic (Palma)', '4821 LKR', VehicleType::Van],
            ['Citroën Berlingo (Palma)', '7390 MBH', VehicleType::Van],
            ['Ford Transit Custom (Eivissa)', '2156 KZT', VehicleType::Van],
            ['Dacia Duster', '9043 LPS', VehicleType::Car],
            ['Semirrígida Zodiac 5,5 m', '7ª PM-1-284-21', VehicleType::Tender],
        ];

        foreach ($vehicles as [$name, $plate, $type]) {
            Vehicle::query()->updateOrCreate(['plate' => $plate], [
                'name' => $name,
                'type' => $type,
            ]);
        }
    }
}
