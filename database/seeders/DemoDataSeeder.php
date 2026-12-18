<?php

namespace Database\Seeders;

use App\Actions\WorkOrders\ChangeWorkOrderStatus;
use App\Actions\WorkOrders\CreateWorkOrder;
use App\Enums\WorkOrderStatus;
use App\Models\Boat;
use App\Models\Client;
use App\Models\Port;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderType;
use Illuminate\Database\Seeder;

/**
 * Invented clients, boats and jobs to try the app locally. Never real customer data.
 */
class DemoDataSeeder extends Seeder
{
    public function run(CreateWorkOrder $createWorkOrder, ChangeWorkOrderStatus $changeStatus): void
    {
        $clients = [
            ['D-0001', 'Nautic Rentals Mallorca S.L.', 'B07999001', '971 700 101', 'flota@nauticrentals.test', 'Palma', [
                ['Joan Pons', 'Jefe de flota', '600 111 222', 'joan@nauticrentals.test'],
            ], [
                ['Mestral', 'Beneteau Oceanis 46.1', '7ª PM-1-101-21', 'Club de Mar Mallorca', 'C', '14'],
                ['Xaloc', 'Lagoon 450', '7ª PM-1-102-21', 'Club de Mar Mallorca', 'C', '15'],
            ]],
            ['D-0002', 'Hans Müller', 'X1234567L', '+49 170 555 0101', 'hans.mueller@example.test', 'Andratx', [], [
                ['Seeadler', 'Princess V58', '7ª PM-1-203-19', 'Club de Vela Port d\'Andratx', 'A', '8'],
            ]],
            ['D-0003', 'Blue Horizon Yachting Ltd', 'GB123456789', '+44 7700 900123', 'office@bluehorizon.test', 'Calvià', [
                ['Captain Tom Reid', 'Capitán', '+44 7700 900456', 'captain@bluehorizon.test'],
            ], [
                ['Blue Horizon', 'Sunseeker Manhattan 55', 'GBR-55120', 'Puerto Portals', 'B', '32'],
            ]],
            ['D-0004', 'Margalida Serra Vidal', '43123456K', '659 222 333', 'msvidal@example.test', 'Sóller', [], [
                ['Sa Dragonera', 'Llaüt Menorquí 8 m', '7ª PM-2-310-05', 'Port de Sóller', null, '41'],
            ]],
            ['D-0005', 'Charter Pitiusas S.L.', 'B57999005', '971 300 505', 'reservas@charterpitiusas.test', 'Eivissa', [
                ['Laura Ribas', 'Administración', '971 300 506', 'admin@charterpitiusas.test'],
            ], [
                ['Es Vedrà', 'Jeanneau Sun Odyssey 440', '7ª IB-1-55-20', 'Marina Ibiza', 'D', '3'],
                ['Tagomago', 'Fountaine Pajot Isla 40', '7ª IB-1-56-21', 'Marina Botafoc', 'E', '12'],
            ]],
            ['D-0006', 'Club Nàutic Ciutadella (demo)', 'G07999006', '971 380 606', 'tecnic@cnciutadella.test', 'Ciutadella', [], [
                ['Tramuntana', 'Bavaria C42', '7ª MH-1-77-18', 'Port de Ciutadella', null, '22'],
            ]],
        ];

        foreach ($clients as [$code, $name, $taxId, $phone, $email, $city, $contacts, $boats]) {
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

            foreach ($boats as [$boatName, $model, $registration, $portName, $pontoon, $berth]) {
                $client->boats()->updateOrCreate(['name' => $boatName], [
                    'model' => $model,
                    'registration' => $registration,
                    'port_id' => Port::query()->where('name', $portName)->value('id'),
                    'pontoon' => $pontoon,
                    'berth' => $berth,
                ]);
            }
        }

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
    }
}
