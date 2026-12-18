<?php

namespace Database\Seeders;

use App\Actions\Planning\AssignTechnicians;
use App\Actions\Reports\OpenReport;
use App\Actions\Reports\SubmitReport;
use App\Actions\WorkOrders\ChangeWorkOrderStatus;
use App\Actions\WorkOrders\CreateWorkOrder;
use App\Actions\WorkOrders\SyncPlannedMaterials;
use App\Enums\CalendarView;
use App\Enums\MaterialOrigin;
use App\Enums\TimeEntryType;
use App\Enums\WorkOrderStatus;
use App\Models\Absence;
use App\Models\AbsenceType;
use App\Models\Boat;
use App\Models\Client;
use App\Models\DisplayScreen;
use App\Models\Port;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

/**
 * Invented clients, boats and jobs to try the app locally. Never real customer data.
 */
class DemoDataSeeder extends Seeder
{
    /**
     * Engine presets for the technical sheets: oil quantity and type, and usual filters.
     *
     * @var array<string, array{engine_oil_liters: float, engine_oil_type: string, filters: list<array{name: string, reference: string}>}>
     */
    private const ENGINES = [
        'yanmar_4jh' => ['engine_oil_liters' => 7.5, 'engine_oil_type' => '15W-40', 'filters' => [
            ['name' => 'Filtro de aceite', 'reference' => 'Yanmar 119305-35151'],
            ['name' => 'Filtro de gasoil', 'reference' => 'Yanmar 104500-55710'],
            ['name' => 'Impulsor bomba de agua', 'reference' => 'Yanmar 128990-42200'],
        ]],
        'yanmar_3ym' => ['engine_oil_liters' => 2.8, 'engine_oil_type' => '15W-40', 'filters' => [
            ['name' => 'Filtro de aceite', 'reference' => 'Yanmar 119305-35170'],
            ['name' => 'Filtro de gasoil', 'reference' => 'Yanmar 104500-55710'],
        ]],
        'volvo_d2' => ['engine_oil_liters' => 7.0, 'engine_oil_type' => '15W-40', 'filters' => [
            ['name' => 'Filtro de aceite', 'reference' => 'Volvo Penta 3517857'],
            ['name' => 'Filtro de gasoil', 'reference' => 'Volvo Penta 3583443'],
            ['name' => 'Impulsor bomba de agua', 'reference' => 'Volvo Penta 21951346'],
        ]],
        'volvo_d6_x2' => ['engine_oil_liters' => 31.0, 'engine_oil_type' => '15W-40', 'filters' => [
            ['name' => 'Filtro de aceite (x2)', 'reference' => 'Volvo Penta 3840525'],
            ['name' => 'Filtro de gasoil (x2)', 'reference' => 'Volvo Penta 21718912'],
            ['name' => 'Prefiltro separador de agua (x2)', 'reference' => 'Racor 2040PM-10'],
        ]],
        'volvo_ips600_x2' => ['engine_oil_liters' => 38.0, 'engine_oil_type' => '15W-40', 'filters' => [
            ['name' => 'Filtro de aceite (x2)', 'reference' => 'Volvo Penta 3840525'],
            ['name' => 'Filtro de gasoil (x2)', 'reference' => 'Volvo Penta 21718912'],
            ['name' => 'Aceite transmisión IPS', 'reference' => 'Volvo Penta 23396249'],
        ]],
        'man_v8_x2' => ['engine_oil_liters' => 76.0, 'engine_oil_type' => '15W-40', 'filters' => [
            ['name' => 'Filtro de aceite (x2)', 'reference' => 'MAN 51.05501-7160'],
            ['name' => 'Filtro de gasoil (x4)', 'reference' => 'MAN 51.12503-0061'],
            ['name' => 'Filtro de aire (x2)', 'reference' => 'MAN 51.08401-0151'],
        ]],
        'cat_c12_x2' => ['engine_oil_liters' => 68.0, 'engine_oil_type' => '15W-40', 'filters' => [
            ['name' => 'Filtro de aceite (x2)', 'reference' => 'CAT 1R-0739'],
            ['name' => 'Filtro de gasoil (x2)', 'reference' => 'CAT 1R-0751'],
        ]],
        'mercury_150' => ['engine_oil_liters' => 6.6, 'engine_oil_type' => '25W-40', 'filters' => [
            ['name' => 'Filtro de aceite', 'reference' => 'Mercury 35-877769K01'],
            ['name' => 'Filtro de gasolina', 'reference' => 'Mercury 35-8M0060041'],
        ]],
        'yamaha_f100' => ['engine_oil_liters' => 4.5, 'engine_oil_type' => '10W-30', 'filters' => [
            ['name' => 'Filtro de aceite', 'reference' => 'Yamaha 5GH-13440-61'],
            ['name' => 'Ánodo', 'reference' => 'Yamaha 6H1-45251-02'],
        ]],
    ];

    public function run(CreateWorkOrder $createWorkOrder, ChangeWorkOrderStatus $changeStatus, AssignTechnicians $assignTechnicians): void
    {
        $clients = [
            ['D-0001', 'Nautic Rentals Mallorca S.L.', 'B07999001', '971 700 101', 'flota@nauticrentals.test', 'Palma', [
                ['Joan Pons', 'Jefe de flota', '600 111 222', 'joan@nauticrentals.test'],
            ]],
            ['D-0002', 'Hans Müller', 'X1234567L', '+49 170 555 0101', 'hans.mueller@example.test', 'Andratx', []],
            ['D-0003', 'Blue Horizon Yachting Ltd', 'GB123456789', '+44 7700 900123', 'office@bluehorizon.test', 'Calvià', [
                ['Captain Tom Reid', 'Capitán', '+44 7700 900456', 'captain@bluehorizon.test'],
            ]],
            ['D-0004', 'Margalida Serra Vidal', '43123456K', '659 222 333', 'msvidal@example.test', 'Sóller', []],
            ['D-0005', 'Charter Pitiusas S.L.', 'B57999005', '971 300 505', 'reservas@charterpitiusas.test', 'Eivissa', [
                ['Laura Ribas', 'Administración', '971 300 506', 'admin@charterpitiusas.test'],
            ]],
            ['D-0006', 'Club Nàutic Ciutadella (demo)', 'G07999006', '971 380 606', 'tecnic@cnciutadella.test', 'Ciutadella', []],
            ['D-0007', 'Yates Llevant S.L.', 'B07999007', '971 545 707', 'info@yatesllevant.test', 'Alcúdia', [
                ['Pep Cladera', 'Patrón', '622 707 708', 'pep@yatesllevant.test'],
            ]],
            ['D-0008', 'Pierre Lefèvre', 'Y7654321Q', '+33 6 12 34 56 78', 'pierre.lefevre@example.test', 'Es Mercadal', []],
            ['D-0009', 'Sail & Sun Charter S.L.', 'B07999009', '971 402 909', 'base@sailsun.test', 'Palma', [
                ['Marta Ferrer', 'Jefa de base', '611 909 910', 'marta@sailsun.test'],
                ['Andreu Vich', 'Mantenimiento', '611 909 911', 'andreu@sailsun.test'],
            ]],
            ['D-0010', 'Sophie Bauer', 'X7777777T', '+49 151 444 1010', 'sophie.bauer@example.test', 'La Savina', []],
        ];

        foreach ($clients as [$code, $name, $taxId, $phone, $email, $city, $contacts]) {
            $client = Client::query()->updateOrCreate(['factusol_code' => $code], [
                'name' => $name,
                'tax_id' => $taxId,
                'phone' => $phone,
                'email' => $email,
                'city' => $city,
                'province' => 'Illes Balears',
            ]);

            foreach ($contacts as [$contactName, $position, $contactPhone, $contactEmail]) {
                $client->contacts()->updateOrCreate(['name' => $contactName], [
                    'position' => $position,
                    'phone' => $contactPhone,
                    'email' => $contactEmail,
                ]);
            }
        }

        foreach ($this->boats() as [$code, $boatName, $model, $registration, $portName, $pontoon, $berth, $engine, $materials]) {
            $client = Client::query()->where('factusol_code', $code)->firstOrFail();

            $client->boats()->updateOrCreate(['name' => $boatName], [
                'model' => $model,
                'registration' => $registration,
                'port_id' => Port::query()->where('name', $portName)->value('id'),
                'pontoon' => $pontoon,
                'berth' => $berth,
                'tech_sheet' => [...self::ENGINES[$engine], 'materials' => $materials],
            ]);
        }

        DisplayScreen::query()->firstOrCreate(['name' => 'Pantalla del taller'], [
            'token' => DisplayScreen::newToken(),
            'default_view' => CalendarView::Week,
            'idle_seconds' => 120,
        ]);

        if (WorkOrder::query()->exists()) {
            return;
        }

        $office = User::query()->where('email', 'oficina@yachtup.test')->firstOrFail();

        $jobs = [
            ['Mestral', 'Mantenimiento de motor', 'Revisión de 500 horas', 'Cambio de aceite, filtros e impulsor del motor Yanmar.', WorkOrderStatus::Pending],
            ['Xaloc', 'Antifouling y obra viva', 'Antifouling de temporada', 'Varada en el Club de Mar. Lijado y dos capas.', WorkOrderStatus::Pending],
            ['Seeadler', 'Electrónica y navegación', 'Instalación de plotter nuevo', 'Sustituir el plotter del puente alto y conectar la red NMEA 2000.', WorkOrderStatus::Pending],
            ['Blue Horizon', 'Mantenimiento de motor', 'Revisión de motores antes del verano', null, WorkOrderStatus::Pending],
            ['Sa Dragonera', 'Electricidad', 'Avería en el cargador de baterías', 'El cargador no carga con el barco conectado a puerto.', WorkOrderStatus::Pending],
            ['Es Vedrà', 'Fontanería y sanitarios', 'WC de proa atascado', null, WorkOrderStatus::Pending],
            ['Tagomago', 'Revisión de invernaje', 'Invernaje completo', 'Motores, generador, baterías y lona.', WorkOrderStatus::Finished],
            ['Tramuntana', 'Reparación general', 'Cambio de cabos de amarre', null, WorkOrderStatus::Paid],
        ];

        foreach ($jobs as [$boatName, $typeName, $title, $description, $status]) {
            $boat = Boat::query()->where('name', $boatName)->firstOrFail();

            $workOrder = $createWorkOrder->handle([
                'client_id' => $boat->client_id,
                'boat_id' => $boat->id,
                'work_order_type_id' => WorkOrderType::query()->where('name', $typeName)->value('id'),
                'title' => $title,
                'description' => $description,
            ], $office);

            while ($workOrder->status->position() < $status->position()) {
                $next = $workOrder->status->next();

                if ($next === null) {
                    break;
                }

                $automatic = in_array($next, [WorkOrderStatus::Planned, WorkOrderStatus::InProgress], true);
                $changeStatus->handle($workOrder, $next, $office, $automatic);
            }
        }

        $this->plan($assignTechnicians, $office);
    }

    /**
     * A planned week around today: some jobs with technicians and hours, one absence that
     * blocks planning and one that only warns.
     */
    private function plan(AssignTechnicians $assignTechnicians, User $office): void
    {
        $technician = fn (string $email): User => User::query()->where('email', $email)->firstOrFail();
        $job = fn (string $title): WorkOrder => WorkOrder::query()->where('title', $title)->firstOrFail();
        $monday = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY);
        $weekdays = fn (int $from, int $to): array => array_values(array_filter(
            array_map(fn (int $offset) => $monday->addDays($offset), range($from, $to)),
            fn (CarbonImmutable $day) => ! $day->isWeekend(),
        ));

        $assignTechnicians->handle($job('Revisión de 500 horas'), [$technician('tecnico@yachtup.test')->id], $weekdays(0, 1), '08:00', '13:00', $office);
        $assignTechnicians->handle($job('Avería en el cargador de baterías'), [$technician('tecnico@yachtup.test')->id], $weekdays(1, 1), '15:00', '18:00', $office);
        $assignTechnicians->handle($job('Antifouling de temporada'), [$technician('biel.mas@yachtup.test')->id, $technician('james.walker@yachtup.test')->id], $weekdays(2, 4), null, null, $office);
        $assignTechnicians->handle($job('Instalación de plotter nuevo'), [$technician('lukas.becker@yachtup.test')->id], $weekdays(0, 0), '09:00', '14:00', $office);

        $service = $job('Revisión de 500 horas');

        if ($service->materials()->doesntExist()) {
            app(SyncPlannedMaterials::class)->handle($service, [
                ['quantity' => 1, 'description' => 'Filtro de aceite Yanmar 119305-35151'],
                ['quantity' => 1, 'description' => 'Filtro de gasoil Yanmar 119802-55800'],
                ['quantity' => 12, 'description' => 'Aceite 15W40 (litros)'],
                ['quantity' => 1, 'description' => 'Impulsor bomba de agua salada'],
            ]);
        }

        $this->report($technician('lukas.becker@yachtup.test'), $job('Instalación de plotter nuevo'), $monday);

        $vacation = AbsenceType::query()->where('name', 'Vacaciones')->firstOrFail();
        $training = AbsenceType::query()->where('name', 'Formación')->firstOrFail();

        Absence::query()->firstOrCreate(
            ['user_id' => $technician('lukas.becker@yachtup.test')->id, 'starts_on' => $monday->addWeek()->toDateString()],
            ['absence_type_id' => $vacation->id, 'ends_on' => $monday->addWeek()->addDays(4)->toDateString(), 'notes' => 'Vacaciones en Alemania'],
        );
        Absence::query()->firstOrCreate(
            ['user_id' => $technician('biel.mas@yachtup.test')->id, 'starts_on' => $monday->addDays(4)->toDateString()],
            ['absence_type_id' => $training->id, 'ends_on' => $monday->addDays(4)->toDateString(), 'half_day' => true, 'notes' => 'Curso de electrónica Raymarine'],
        );
    }

    /**
     * A report already sent to the office, with travel and work on site, so the office
     * has something to review.
     */
    private function report(User $technician, WorkOrder $workOrder, CarbonImmutable $day): void
    {
        $assignment = $workOrder->assignments()->where('user_id', $technician->id)->whereDate('date', $day)->first();

        if (! $assignment || $day->isFuture()) {
            return;
        }

        $report = app(OpenReport::class)->handle($assignment, $technician);

        if ($report->timeEntries()->exists()) {
            return;
        }

        $vehicle = Vehicle::query()->orderBy('id')->first();
        $at = fn (string $time): CarbonImmutable => $day->setTimeFromTimeString($time);

        $report->timeEntries()->createMany([
            ['type' => TimeEntryType::Travel, 'started_at' => $at('08:30'), 'ended_at' => $at('09:00'), 'vehicle_id' => $vehicle?->id, 'is_driver' => true],
            ['type' => TimeEntryType::OnSiteWork, 'started_at' => $at('09:00'), 'ended_at' => $at('13:45')],
            ['type' => TimeEntryType::Travel, 'started_at' => $at('13:45'), 'ended_at' => $at('14:15'), 'vehicle_id' => $vehicle?->id, 'is_driver' => true],
        ]);
        $report->update(['free_text' => 'Plotter instalado y red NMEA 2000 comprobada. Falta actualizar las cartas.']);
        $report->materials()->create(['origin' => MaterialOrigin::New, 'quantity' => 1, 'description' => 'Cable NMEA 2000 de 5 m', 'position' => 0]);

        app(SubmitReport::class)->handle($report, $technician);
    }

    /**
     * Thirty boats of all kinds, spread across the demo clients and the four islands.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string|null, 6: string, 7: string, 8: string}>
     */
    private function boats(): array
    {
        return [
            // Nautic Rentals Mallorca: charter fleet in Palma.
            ['D-0001', 'Mestral', 'Beneteau Oceanis 46.1', '7ª PM-1-101-21', 'Club de Mar Mallorca', 'C', '14', 'yanmar_4jh', 'Antifouling Hempel Mille NCT negro. Ánodos de eje 30 mm.'],
            ['D-0001', 'Xaloc', 'Lagoon 450', '7ª PM-1-102-21', 'Club de Mar Mallorca', 'C', '15', 'yanmar_4jh', 'Dos motores. Antifouling International Micron 350 azul.'],
            ['D-0001', 'Garbí', 'Bavaria C45', '7ª PM-1-118-22', 'Club de Mar Mallorca', 'C', '16', 'volvo_d2', 'Antifouling Hempel Mille NCT negro.'],
            ['D-0001', 'Llebeig', 'Dufour 430 Grand Large', '7ª PM-1-131-22', 'Club de Mar Mallorca', 'C', '17', 'volvo_d2', 'Velas North Sails. Sikaflex 291i para herrajes.'],
            ['D-0001', 'Migjorn', 'Hanse 418', '7ª PM-1-140-23', 'Club de Mar Mallorca', 'C', '18', 'yanmar_3ym', 'Antifouling International Micron 350 negro.'],
            // Hans Müller: private owner in Andratx.
            ['D-0002', 'Seeadler', 'Princess V58', '7ª PM-1-203-19', 'Club de Vela Port d\'Andratx', 'A', '8', 'volvo_ips600_x2', 'Generador Onan 11 kW. Teca del flybridge con Teak Wonder.'],
            ['D-0002', 'Möwe', 'Williams Turbojet 385', '7ª PM-7-204-19', 'Club de Vela Port d\'Andratx', 'A', '8 (auxiliar)', 'yamaha_f100', 'Auxiliar del Seeadler. Turbina Rotax: aceite 5W-40.'],
            // Blue Horizon Yachting: British crew in Puerto Portals.
            ['D-0003', 'Blue Horizon', 'Sunseeker Manhattan 55', 'GBR-55120', 'Puerto Portals', 'B', '32', 'volvo_d6_x2', 'Generador Kohler 13 kW. Pulido de casco con Starbrite.'],
            ['D-0003', 'Silver Wake', 'Sunseeker Predator 74', 'GBR-74311', 'Puerto Portals', 'A', '5', 'man_v8_x2', 'Dos generadores Kohler. Antifouling Hempel Silic One.'],
            ['D-0003', 'Little Wake', 'Williams Sportjet 435', 'GBR-T4312', 'Puerto Portals', 'A', '5 (auxiliar)', 'yamaha_f100', 'Auxiliar del Silver Wake.'],
            // Margalida Serra: traditional llaüt in Sóller.
            ['D-0004', 'Sa Dragonera', 'Llaüt Menorquí 8 m', '7ª PM-2-310-05', 'Port de Sóller', null, '41', 'yanmar_3ym', 'Casco de madera: masilla epoxi y pintura de esmalte blanco.'],
            ['D-0004', 'Es Cornadors', 'Sasga Menorquín 34', '7ª PM-2-322-16', 'Port de Sóller', null, '42', 'volvo_d2', 'Antifouling International Cruiser Uno rojo.'],
            // Charter Pitiusas: Ibiza charter fleet.
            ['D-0005', 'Es Vedrà', 'Jeanneau Sun Odyssey 440', '7ª IB-1-55-20', 'Marina Ibiza', 'D', '3', 'yanmar_4jh', 'Antifouling Hempel Mille NCT azul.'],
            ['D-0005', 'Tagomago', 'Fountaine Pajot Isla 40', '7ª IB-1-56-21', 'Marina Botafoc', 'E', '12', 'volvo_d2', 'Dos motores. Placas solares 4 x 300 W.'],
            ['D-0005', 'Es Palmador', 'Lagoon 42', '7ª IB-1-63-22', 'Marina Botafoc', 'E', '13', 'yanmar_4jh', 'Dos motores. Desalinizadora Schenker 60 l/h.'],
            ['D-0005', 'Conillera', 'Beneteau Oceanis 40.1', '7ª IB-1-70-23', 'Club Náutico Sant Antoni', 'B', '27', 'yanmar_3ym', 'Antifouling Hempel Mille NCT negro.'],
            ['D-0005', 'Sa Talaia', 'Azimut 55 Fly', '7ª IB-1-48-18', 'Ibiza Magna', 'A', '9', 'cat_c12_x2', 'Generador Onan 13,5 kW. Estabilizador Seakeeper 9.'],
            // Club Nàutic Ciutadella: club boats.
            ['D-0006', 'Tramuntana', 'Bavaria C42', '7ª MH-1-77-18', 'Port de Ciutadella', null, '22', 'volvo_d2', 'Antifouling International Micron 350 negro.'],
            ['D-0006', 'Neguit', 'Zodiac Pro 650', '7ª MH-6-80-20', 'Port de Ciutadella', null, '23', 'mercury_150', 'Neumática de neopreno-hypalon. Pegamento Bostik 2402.'],
            ['D-0006', 'Ses Voltes', 'Menorquín 120', '7ª MH-2-81-15', 'Port de Ciutadella', null, '24', 'volvo_d6_x2', 'Antifouling Hempel Hard Racing blanco.'],
            // Yates Llevant: Alcúdia and Pollença.
            ['D-0007', 'Aucanada', 'Astondoa 52 GLX', '7ª PM-1-401-17', 'Alcudiamar', 'D', '41', 'cat_c12_x2', 'Generador Onan 11 kW. Teca en bañera.'],
            ['D-0007', 'Formentor', 'Rodman 1250', '7ª PM-1-402-14', 'Club Nàutic Port de Pollença', 'C', '7', 'volvo_d6_x2', 'Barco de pesca-paseo. Ánodos de aluminio.'],
            ['D-0007', 'Cap Pinar', 'Quicksilver Activ 805 Open', '7ª PM-7-405-22', 'Alcudiamar', 'F', '62', 'mercury_150', 'Dos motores fueraborda Mercury 150.'],
            // Pierre Lefèvre: Menorca.
            ['D-0008', 'Fornells', 'Hallberg-Rassy 44', 'FRA-44877', 'Port de Fornells', null, '11', 'volvo_d2', 'Velas de crucero. Mástil Seldén: revisar crucetas.'],
            ['D-0008', 'L\'Illa', 'Capelli Tempest 40', 'FRA-T4021', 'Port de Maó', 'P', '19', 'mercury_150', 'Dos motores Mercury Verado. Hypalon gris.'],
            // Sail & Sun Charter: Palma, Cala d'Or and Port Adriano.
            ['D-0009', 'Calma', 'Jeanneau Sun Odyssey 410', '7ª PM-1-501-21', 'Marina Port de Mallorca', 'B', '33', 'yanmar_3ym', 'Antifouling International Micron 350 azul.'],
            ['D-0009', 'Brisa', 'Bali 4.2', '7ª PM-1-502-21', 'Port Adriano', 'D', '14', 'yanmar_4jh', 'Dos motores. Desalinizadora Dessalator 60 l/h.'],
            ['D-0009', 'Mar de Fons', 'X-Yachts X4.6', '7ª PM-1-509-22', 'Real Club Náutico de Palma', 'E', '21', 'yanmar_4jh', 'Velas de regata Quantum. Antifouling Hempel Hard Racing negro.'],
            ['D-0009', 'Caló', 'Pardo 43', '7ª PM-1-515-23', 'Marina de Cala d\'Or', 'A', '12', 'volvo_ips600_x2', 'Generador Fischer Panda 8 kW.'],
            // Sophie Bauer: Formentera.
            ['D-0010', 'Illetes', 'Axopar 37 Sun-Top', '7ª IB-7-610-23', 'Marina de Formentera', 'C', '8', 'mercury_150', 'Dos motores Mercury. Pulido de gelcoat al final de temporada.'],
        ];
    }
}
