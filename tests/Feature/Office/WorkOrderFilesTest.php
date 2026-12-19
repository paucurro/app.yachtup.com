<?php

use App\Enums\MaterialOrigin;
use App\Models\Attachment;
use App\Models\Boat;
use App\Models\Report;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->office = User::factory()->office()->create();
});

/**
 * @param  list<array<string, mixed>>  $materials
 * @return array<string, mixed>
 */
function jobWithMaterials(WorkOrder|Boat $source, array $materials): array
{
    $boat = $source instanceof WorkOrder ? $source->boat : $source;

    return [
        'client_id' => $boat->client_id,
        'boat_id' => $boat->id,
        'work_order_type_id' => $source instanceof WorkOrder ? $source->work_order_type_id : WorkOrderType::factory()->create()->id,
        'title' => 'Cambio de aceite',
        'description' => null,
        'materials' => $materials,
    ];
}

test('planned materials are saved in order and keep their id when edited', function () {
    $this->actingAs($this->office)->post(route('work-orders.store'), jobWithMaterials(Boat::factory()->create(), [
        ['quantity' => 2, 'description' => 'Filtro de aceite'],
        ['quantity' => 6.5, 'description' => 'Aceite 15W40 (litros)'],
    ]))->assertSessionHasNoErrors();

    $workOrder = WorkOrder::query()->firstOrFail();
    [$filter, $oil] = $workOrder->materials->all();

    expect($workOrder->materials->pluck('description')->all())->toBe(['Filtro de aceite', 'Aceite 15W40 (litros)'])
        ->and((float) $oil->quantity)->toBe(6.5);

    $this->actingAs($this->office)->put(route('work-orders.update', $workOrder), jobWithMaterials($workOrder, [
        ['id' => $oil->id, 'quantity' => 8, 'description' => 'Aceite 15W40 (litros)'],
        ['quantity' => 4, 'description' => 'Ánodo de zinc'],
    ]))->assertSessionHasNoErrors();

    $materials = $workOrder->fresh()->materials;

    expect($materials->pluck('description')->all())->toBe(['Aceite 15W40 (litros)', 'Ánodo de zinc'])
        ->and($materials->first()->id)->toBe($oil->id)
        ->and((float) $materials->first()->quantity)->toBe(8.0)
        ->and($workOrder->materials()->whereKey($filter->id)->exists())->toBeFalse();
});

test('a planned material removed from the job stays in the reports that used it', function () {
    $workOrder = WorkOrder::factory()->create();
    $filter = $workOrder->materials()->create(['position' => 0, 'quantity' => 1, 'description' => 'Filtro de aceite']);
    $report = Report::factory()->forAssignment(WorkOrderAssignment::factory()->for($workOrder)->create())->create();
    $line = $report->materials()->create([
        'work_order_material_id' => $filter->id, 'origin' => 'previsto', 'quantity' => 2, 'description' => 'Filtro de aceite', 'position' => 0,
    ]);

    $this->actingAs($this->office)->put(route('work-orders.update', $workOrder), jobWithMaterials($workOrder, []))
        ->assertSessionHasNoErrors();

    expect($line->fresh())
        ->origin->toBe(MaterialOrigin::New)
        ->work_order_material_id->toBeNull()
        ->description->toBe('Filtro de aceite')
        ->and($workOrder->materials()->count())->toBe(0);
});

test('planned materials are limited to ten lines with a quantity and a description', function () {
    $boat = Boat::factory()->create();
    $eleven = array_fill(0, 11, ['quantity' => 1, 'description' => 'Junta']);

    $this->actingAs($this->office)
        ->post(route('work-orders.store'), jobWithMaterials($boat, $eleven))
        ->assertSessionHasErrors(['materials' => 'Como máximo 10 materiales previstos.']);

    $this->actingAs($this->office)
        ->post(route('work-orders.store'), jobWithMaterials($boat, [['quantity' => 0, 'description' => '']]))
        ->assertSessionHasErrors(['materials.0.quantity', 'materials.0.description']);

    expect(WorkOrder::query()->count())->toBe(0);
});

test('the office attaches several photos and PDFs to a job and sees them on the job page', function () {
    $workOrder = WorkOrder::factory()->create();

    $this->actingAs($this->office)->post(route('work-orders.attachments.store', $workOrder), [
        'files' => [
            UploadedFile::fake()->image('casco.jpg', 1600, 1200),
            UploadedFile::fake()->create('presupuesto.pdf', 300, 'application/pdf'),
        ],
    ])->assertSessionHasNoErrors()->assertInertiaFlash('toast.message', '2 archivos adjuntados.');

    $attachments = $workOrder->attachments()->get();

    expect($attachments)->toHaveCount(2)
        ->and($attachments->pluck('uploaded_by')->unique()->all())->toBe([$this->office->id]);
    $attachments->each(fn (Attachment $attachment) => Storage::disk('local')->assertExists($attachment->path));

    $this->actingAs($this->office)->get(route('work-orders.show', $workOrder))
        ->assertInertia(fn (Assert $page) => $page
            ->has('workOrder.data.attachments', 2)
            ->where('workOrder.data.attachments.0.name', 'presupuesto.pdf')
            ->where('workOrder.data.attachments.0.is_image', false)
            ->where('workOrder.data.attachments.1.is_image', true));
});

test('only photos and PDFs up to 20 MB can be attached', function () {
    $workOrder = WorkOrder::factory()->create();

    $this->actingAs($this->office)->post(route('work-orders.attachments.store', $workOrder), [
        'files' => [UploadedFile::fake()->create('virus.exe', 10)],
    ])->assertSessionHasErrors(['files.0' => 'Solo se pueden adjuntar fotos y archivos PDF.']);

    $this->actingAs($this->office)->post(route('work-orders.attachments.store', $workOrder), [
        'files' => [UploadedFile::fake()->create('manual.pdf', 20481, 'application/pdf')],
    ])->assertSessionHasErrors(['files.0' => 'Cada archivo puede ocupar 20 MB como máximo.']);

    expect(Attachment::query()->count())->toBe(0);
});

test('a file is judged by its content, not its name, and only photos and PDFs open in the browser', function () {
    $workOrder = WorkOrder::factory()->create();
    $html = tempnam(sys_get_temp_dir(), 'att');
    file_put_contents($html, '<html><body><script>alert(document.cookie)</script></body></html>');

    $this->actingAs($this->office)->post(route('work-orders.attachments.store', $workOrder), [
        'files' => [new UploadedFile($html, 'foto.jpg', null, null, true)],
    ])->assertSessionHasErrors(['files.0' => 'Solo se pueden adjuntar fotos y archivos PDF.']);

    // A file stored before this check is sent as a download, never rendered.
    Storage::disk('local')->put('attachments/old.html', '<script>alert(1)</script>');
    $old = $workOrder->attachments()->create([
        'disk' => 'local', 'path' => 'attachments/old.html', 'name' => 'foto.jpg', 'mime_type' => 'text/html', 'size' => 25,
    ]);

    $this->actingAs($this->office)->get(route('attachments.show', $old))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertDownload('foto.jpg');
});

test('job files are seen by the office and the technicians planned on the job only', function () {
    $workOrder = WorkOrder::factory()->create();
    $planned = User::factory()->technician()->create();
    $other = User::factory()->technician()->create();
    WorkOrderAssignment::factory()->for($workOrder)->for($planned)->create();

    $this->actingAs($this->office)->post(route('work-orders.attachments.store', $workOrder), [
        'files' => [UploadedFile::fake()->image('motor.jpg')],
    ]);
    $attachment = Attachment::query()->firstOrFail();

    $this->actingAs($this->office)->get(route('attachments.show', $attachment))->assertOk();
    $this->actingAs($planned)->get(route('attachments.show', $attachment))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
    $this->actingAs($other)->get(route('attachments.show', $attachment))->assertForbidden();
    $this->actingAs($planned)->post(route('work-orders.attachments.store', $workOrder), [
        'files' => [UploadedFile::fake()->image('otra.jpg')],
    ])->assertForbidden();
    $this->actingAs($planned)->delete(route('attachments.destroy', $attachment))->assertForbidden();
});

test('deleting a job file removes it from the disk', function () {
    $workOrder = WorkOrder::factory()->create();
    $this->actingAs($this->office)->post(route('work-orders.attachments.store', $workOrder), [
        'files' => [UploadedFile::fake()->image('motor.jpg')],
    ]);
    $attachment = Attachment::query()->firstOrFail();

    $this->actingAs($this->office)->delete(route('attachments.destroy', $attachment))
        ->assertInertiaFlash('toast.message', 'Archivo eliminado.');

    expect(Attachment::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($attachment->path);
});

test('deleting a job deletes its files too', function () {
    $workOrder = WorkOrder::factory()->create();
    $this->actingAs($this->office)->post(route('work-orders.attachments.store', $workOrder), [
        'files' => [UploadedFile::fake()->image('casco.jpg')],
    ]);
    $path = Attachment::query()->sole()->path;

    $this->actingAs($this->office)->delete(route('work-orders.destroy', $workOrder))->assertRedirect();

    expect(Attachment::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
});
