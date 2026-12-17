<?php

namespace Database\Seeders;

use App\Models\AbsenceType;
use Illuminate\Database\Seeder;

class AbsenceTypeSeeder extends Seeder
{
    /**
     * Types that block assignment cannot be planned over (an admin can force it with a reason).
     */
    public function run(): void
    {
        $types = [
            ['Vacaciones', '#16a34a', true],
            ['Baja médica', '#dc2626', true],
            ['Asuntos propios', '#9333ea', true],
            ['Formación', '#0891b2', false],
            ['Cita médica', '#ca8a04', false],
        ];

        foreach ($types as [$name, $color, $blocks]) {
            AbsenceType::query()->updateOrCreate(['name' => $name], [
                'color' => $color,
                'blocks_assignment' => $blocks,
            ]);
        }
    }
}
