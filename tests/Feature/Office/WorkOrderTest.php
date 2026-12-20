<?php

use App\Enums\WorkOrderStatus;
use App\Models\Boat;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderType;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->office = User::factory()->office()->create();
});

/**
 * @return array<string, mixed>
 */
function workOrderPayload(Boat $boat, WorkOrderType $type, array $overrides = []): array
{
    return [
        'client_id' => $boat->client_id,
        'boat_id' => $boat->id,
        'work_order_type_id' => $type->id,
        'title' => 'Revisión de motores',
        'description' => 'Cambio de aceite y filtros de los dos motores.',
        ...$overrides,
    ];
}

test('technicians can not manage jobs', function () {
    $workOrder = WorkOrder::factory()->create();
    $technician = User::factory()->technician()->create();

    $this->actingAs($technician)->get(route('work-orders.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('work-orders.show', $workOrder))->assertForbidden();
    $this->actingAs($technician)->get(route('boats.lookup'))->assertForbidden();
    $this->actingAs($technician)
        ->post(route('work-orders.status', $workOrder), ['status' => 'planificado'])
        ->assertForbidden();
});

test('a new job gets the next code of the year and starts pending', function () {
    Carbon::setTestNow('2027-03-10 09:00');
    $boat = Boat::factory()->create();
    $type = WorkOrderType::factory()->create();

    $this->actingAs($this->office)->post(route('work-orders.store'), workOrderPayload($boat, $type));
    $this->actingAs($this->office)->post(route('work-orders.store'), workOrderPayload($boat, $type))
        ->assertInertiaFlash('toast.message', 'Trabajo T-2027-0002 creado.');

    Carbon::setTestNow('2028-01-02 09:00');
    $this->actingAs($this->office)->post(route('work-orders.store'), workOrderPayload($boat, $type));

    expect(WorkOrder::query()->orderBy('id')->pluck('code')->all())
        ->toBe(['T-2027-0001', 'T-2027-0002', 'T-2028-0001']);

    $workOrder = WorkOrder::query()->firstOrFail();

    expect($workOrder->status)->toBe(WorkOrderStatus::Pending)
        ->and($workOrder->created_by)->toBe($this->office->id)
        ->and($workOrder->statusChanges()->sole())
        ->from_status->toBeNull()
        ->to_status->toBe(WorkOrderStatus::Pending)
        ->user_id->toBe($this->office->id);
});

test('the boat must belong to the chosen client', function () {
    $otherBoat = Boat::factory()->create();
    $client = Client::factory()->create();
    $type = WorkOrderType::factory()->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.store'), workOrderPayload($otherBoat, $type, ['client_id' => $client->id]))
        ->assertSessionHasErrors(['boat_id' => 'El barco no pertenece al cliente elegido.']);

    expect(WorkOrder::query()->count())->toBe(0);
});

test('inactive job types can not be picked for new jobs but stay on existing ones', function () {
    $type = WorkOrderType::factory()->inactive()->create();
    $boat = Boat::factory()->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.store'), workOrderPayload($boat, $type))
        ->assertSessionHasErrors('work_order_type_id');

    $workOrder = WorkOrder::factory()->create(['work_order_type_id' => $type->id]);

    $this->actingAs($this->office)
        ->put(route('work-orders.update', $workOrder), workOrderPayload($workOrder->boat, $type, ['title' => 'Nuevo título']))
        ->assertRedirect(route('work-orders.show', $workOrder))
        ->assertSessionHasNoErrors();

    expect($workOrder->refresh()->title)->toBe('Nuevo título');
});

test('the office moves a job one step forward or back and it is recorded', function () {
    $workOrder = WorkOrder::factory()->status(WorkOrderStatus::Finished)->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.status', $workOrder), ['status' => 'facturado', 'invoice_number' => 'F-1', 'invoiced_on' => now()->toDateString()])
        ->assertInertiaFlash('toast.message', 'Estado cambiado a Facturado.');

    $this->actingAs($this->office)
        ->post(route('work-orders.status', $workOrder), ['status' => 'terminado'])
        ->assertSessionHasNoErrors();

    expect($workOrder->refresh()->status)->toBe(WorkOrderStatus::Finished)
        ->and($workOrder->statusChanges()->get()->map(fn ($change) => [$change->from_status, $change->to_status, $change->user_id, $change->automatic])->all())
        ->toBe([
            [WorkOrderStatus::Invoiced, WorkOrderStatus::Finished, $this->office->id, false],
            [WorkOrderStatus::Finished, WorkOrderStatus::Invoiced, $this->office->id, false],
        ]);
});

test('a job can not skip statuses', function (WorkOrderStatus $from, string $to) {
    $workOrder = WorkOrder::factory()->status($from)->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.status', $workOrder), ['status' => $to])
        ->assertSessionHasErrors(['status' => 'Un trabajo solo puede avanzar o retroceder un paso.']);

    expect($workOrder->refresh()->status)->toBe($from)
        ->and($workOrder->statusChanges()->count())->toBe(0);
})->with([
    'pending to finished' => [WorkOrderStatus::Pending, 'terminado'],
    'paid to finished' => [WorkOrderStatus::Paid, 'terminado'],
    'same status' => [WorkOrderStatus::Planned, 'planificado'],
]);

test('only pending jobs can be deleted', function () {
    $pending = WorkOrder::factory()->create();
    $planned = WorkOrder::factory()->status(WorkOrderStatus::Planned)->create();

    $this->actingAs($this->office)
        ->from(route('work-orders.show', $planned))
        ->delete(route('work-orders.destroy', $planned))
        ->assertRedirect(route('work-orders.show', $planned))
        ->assertInertiaFlash('toast.message', 'Solo se pueden eliminar los trabajos pendientes.');

    $this->actingAs($this->office)
        ->delete(route('work-orders.destroy', $pending))
        ->assertRedirect(route('work-orders.index'));

    expect(WorkOrder::query()->pluck('id')->all())->toBe([$planned->id]);
});

test('jobs can be searched by boat name and filtered by status and type', function () {
    $type = WorkOrderType::factory()->create();
    $boat = Boat::factory()->create(['name' => 'Tramuntana']);
    WorkOrder::factory()->for($boat->client)->for($boat)->for($type, 'type')->status(WorkOrderStatus::Planned)->create(['title' => 'Cambio de reductora']);
    WorkOrder::factory()->for($boat->client)->for($boat)->for($type, 'type')->create(['title' => 'Generador']);
    WorkOrder::factory()->for($type, 'type')->status(WorkOrderStatus::Planned)->create();

    $this->actingAs($this->office)
        ->get(route('work-orders.index', ['search' => 'tramun', 'status' => 'planificado', 'type' => $type->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('work-orders/Index')
            ->has('workOrders.data', 1)
            ->where('workOrders.data.0.title', 'Cambio de reductora')
            ->where('workOrders.data.0.boat.name', 'Tramuntana')
            ->where('workOrders.data.0.status.label', 'Planificado'));
});

test('the boat lookup only lists the chosen client\'s boats', function () {
    $client = Client::factory()->create();
    Boat::factory()->for($client)->create(['name' => 'Es Vedrà']);
    Boat::factory()->create(['name' => 'Es Pontàs']);

    $this->actingAs($this->office)
        ->getJson(route('boats.lookup', ['client' => $client->id, 'q' => 'Es ']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.label', 'Es Vedrà');
});

test('the job page shows the status history and the next steps', function () {
    $workOrder = WorkOrder::factory()->status(WorkOrderStatus::Planned)->create();

    $this->actingAs($this->office)
        ->get(route('work-orders.show', $workOrder))
        ->assertInertia(fn (Assert $page) => $page
            ->component('work-orders/Show')
            ->where('workOrder.data.status.value', 'planificado')
            ->where('workOrder.data.previous_status.value', 'pendiente')
            ->where('workOrder.data.next_status.value', 'en_curso')
            ->where('can.delete', false));
});
