<?php

namespace Database\Seeders;

use App\Models\Port;
use Illuminate\Database\Seeder;

class PortSeeder extends Seeder
{
    /**
     * Marinas and ports in the Balearic Islands.
     */
    public function run(): void
    {
        $ports = [
            'Mallorca' => [
                ['Club de Mar Mallorca', 'Palma'],
                ['Real Club Náutico de Palma', 'Palma'],
                ['Marina Port de Mallorca', 'Palma'],
                ['Puerto Portals', 'Calvià'],
                ['Port Adriano', 'Calvià'],
                ['Club de Vela Port d\'Andratx', 'Andratx'],
                ['Port de Sóller', 'Sóller'],
                ['Club Nàutic Port de Pollença', 'Pollença'],
                ['Alcudiamar', 'Alcúdia'],
                ['Marina de Cala d\'Or', 'Santanyí'],
            ],
            'Menorca' => [
                ['Port de Maó', 'Maó'],
                ['Port de Ciutadella', 'Ciutadella'],
                ['Port de Fornells', 'Es Mercadal'],
            ],
            'Ibiza' => [
                ['Marina Ibiza', 'Eivissa'],
                ['Marina Botafoc', 'Eivissa'],
                ['Ibiza Magna', 'Eivissa'],
                ['Club Náutico Sant Antoni', 'Sant Antoni de Portmany'],
                ['Club Náutico Santa Eulària', 'Santa Eulària des Riu'],
            ],
            'Formentera' => [
                ['Marina de Formentera', 'La Savina'],
                ['Formentera Mar', 'La Savina'],
            ],
        ];

        foreach ($ports as $island => $islandPorts) {
            foreach ($islandPorts as [$name, $locality]) {
                Port::query()->updateOrCreate(['name' => $name], [
                    'locality' => $locality,
                    'notes' => $island,
                ]);
            }
        }
    }
}
