<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Every seeder is idempotent: it can be re-run safely.
     */
    public function run(): void
    {
        $this->call([
            PortSeeder::class,
            VehicleSeeder::class,
            AbsenceTypeSeeder::class,
            HolidaySeeder::class,
            WorkOrderTypeSeeder::class,
        ]);

        // Demo users share a known password and the demo clients are invented: never in production.
        if (! app()->isProduction()) {
            $this->call([UserSeeder::class, DemoDataSeeder::class]);
        }
    }
}
