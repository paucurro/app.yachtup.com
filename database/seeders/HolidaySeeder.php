<?php

namespace Database\Seeders;

use App\Enums\HolidayScope;
use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    /**
     * Public holidays of 2027 in the Balearic Islands: the 12 general ones of the official
     * calendar (BOE of 13 October 2026 and the Govern resolution of 25 September 2026,
     * caib.es/sites/calendarilaboral) and the two local ones of Palma.
     */
    public function run(): void
    {
        $holidays = [
            ['2027-01-01', 'Año Nuevo', HolidayScope::National, null],
            ['2027-01-06', 'Epifanía del Señor', HolidayScope::National, null],
            ['2027-01-20', 'Sant Sebastià', HolidayScope::Local, 'Palma'],
            ['2027-03-01', 'Día de las Illes Balears', HolidayScope::Regional, null],
            ['2027-03-25', 'Jueves Santo', HolidayScope::Regional, null],
            ['2027-03-26', 'Viernes Santo', HolidayScope::National, null],
            ['2027-03-29', 'Lunes de Pascua', HolidayScope::Regional, null],
            ['2027-05-01', 'Fiesta del Trabajo', HolidayScope::National, null],
            ['2027-06-24', 'Sant Joan', HolidayScope::Local, 'Palma'],
            ['2027-10-12', 'Fiesta Nacional de España', HolidayScope::National, null],
            ['2027-11-01', 'Todos los Santos', HolidayScope::National, null],
            ['2027-12-06', 'Día de la Constitución Española', HolidayScope::National, null],
            ['2027-12-08', 'Inmaculada Concepción', HolidayScope::National, null],
            ['2027-12-25', 'Natividad del Señor', HolidayScope::National, null],
        ];

        foreach ($holidays as [$date, $name, $scope, $locality]) {
            Holiday::query()->updateOrCreate(
                ['date' => $date, 'locality' => $locality],
                ['name' => $name, 'scope' => $scope],
            );
        }
    }
}
