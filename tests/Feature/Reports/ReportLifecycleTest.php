<?php

use App\Enums\ReportStatus;
use App\Enums\WorkOrderTypeMode;
use App\Models\Client;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderType;
use App\Notifications\SignedReportNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2027-03-10 14:00');
    Storage::fake('local');
    $this->technician = User::factory()->technician()->create();
    $type = WorkOrderType::factory()->create([
        'mode' => WorkOrderTypeMode::Fields,
        'fields_schema' => [
            ['key' => 'horas_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
        ],
    ]);
    $client = Client::factory()->create(['email' => 'capitania@example.com']);
    $workOrder = WorkOrder::factory()->for($type, 'type')->for($client)->create();
    $this->report = Report::factory()
        ->forAssignment(WorkOrderAssignment::factory()->for($workOrder)->for($this->technician)->on('2027-03-10')->create())
        ->create(['answers' => ['horas_motor' => 1250]]);
    ReportTimeEntry::factory()->for($this->report)->between('2027-03-10 09:00', '2027-03-10 12:00')->create();
});

/**
 * A 1×1 white PNG, as signature_pad sends it.
 */
function signaturePayload(array $overrides = []): array
{
    $image = imagecreatetruecolor(1, 1);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();

    return ['signature' => 'data:image/png;base64,'.base64_encode($png), 'signed_by' => 'Marta Pons', 'send_email' => false, ...$overrides];
}

test('a complete report is sent to the office and the technician can no longer edit it', function () {
    $this->actingAs($this->technician)
        ->postJson(route('reports.submit', $this->report))
        ->assertOk()
        ->assertJsonPath('data.status.value', 'enviado')
        ->assertJsonPath('data.can.update', false)
        ->assertJsonPath('data.can.sign', true);

    expect($this->report->fresh()->submitted_at)->not->toBeNull()
        ->and($this->report->logs()->first()->action)->toBe('submitted');
});

test('a report is not sent with required fields empty, no slots or a slot running', function () {
    $this->report->update(['answers' => ['horas_motor' => null]]);

    $this->actingAs($this->technician)->postJson(route('reports.submit', $this->report))
        ->assertJsonValidationErrors(['answers.horas_motor' => 'El campo Horas de motor es obligatorio.']);

    $this->report->update(['answers' => ['horas_motor' => 10]]);
    ReportTimeEntry::factory()->for($this->report)->between('2027-03-10 13:00', null)->create();

    $this->actingAs($this->technician)->postJson(route('reports.submit', $this->report))
        ->assertJsonValidationErrors(['time_entries' => 'Para primero el tramo en marcha.']);

    $this->report->timeEntries()->delete();

    $this->actingAs($this->technician)->postJson(route('reports.submit', $this->report))
        ->assertJsonValidationErrors(['time_entries' => 'Añade al menos un tramo de tiempo.']);

    expect($this->report->fresh()->status)->toBe(ReportStatus::Draft);
});

test('signing locks the report, stores the signature and the PDF and emails it when asked', function () {
    Notification::fake();

    $this->actingAs($this->technician)
        ->postJson(route('reports.sign', $this->report), signaturePayload(['send_email' => true, 'email' => 'capitania@example.com']))
        ->assertOk()
        ->assertJsonPath('data.status.value', 'firmado')
        ->assertJsonPath('data.signed_by', 'Marta Pons')
        ->assertJsonPath('data.has_pdf', true)
        ->assertJsonPath('data.can.update', false);

    $report = $this->report->fresh();

    Storage::disk('local')->assertExists($report->signature_path);
    Storage::disk('local')->assertExists($report->pdf_path);
    expect(Storage::disk('local')->get($report->pdf_path))->toStartWith('%PDF')
        ->and($report->logs()->pluck('action')->all())->toBe(['emailed', 'signed']);

    Notification::assertSentOnDemand(
        SignedReportNotification::class,
        fn (SignedReportNotification $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'capitania@example.com'
            && count($notification->toMail($notifiable)->rawAttachments) === 1,
    );

    $this->actingAs($this->technician)->get(route('reports.pdf', $report))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($this->technician)
        ->putJson(route('reports.update', $report), ['free_text' => 'Cambio después de firmar'])
        ->assertForbidden();
});

test('without the email box ticked nothing is sent, and the signature must be a real image', function () {
    Notification::fake();

    $this->actingAs($this->technician)
        ->postJson(route('reports.sign', $this->report), signaturePayload(['signature' => 'data:image/png;base64,bm9wZQ==']))
        ->assertJsonValidationErrors(['signature' => 'No se ha podido leer la firma. Vuelve a firmar.']);

    $this->actingAs($this->technician)
        ->postJson(route('reports.sign', $this->report), signaturePayload(['send_email' => true, 'email' => '']))
        ->assertJsonValidationErrors(['email']);

    $this->actingAs($this->technician)->postJson(route('reports.sign', $this->report), signaturePayload())->assertOk();

    Notification::assertNothingSent();
});

test('only the office reopens a signed report, which drops the signature and keeps the record', function () {
    $this->actingAs($this->technician)->postJson(route('reports.sign', $this->report), signaturePayload())->assertOk();
    $signed = $this->report->fresh();
    $office = User::factory()->office()->create();

    $this->actingAs($this->technician)->post(route('reports.reopen', $signed))->assertForbidden();
    $this->actingAs($office)->post(route('reports.reopen', $signed))
        ->assertInertiaFlash('toast.message', 'Parte reabierto. El técnico puede volver a cambiarlo.');

    $report = $signed->fresh();
    $log = $report->logs()->first();

    expect($report->status)->toBe(ReportStatus::Draft)
        ->and($report->signed_by)->toBeNull()
        ->and($report->reopened_by)->toBe($office->id)
        ->and($log->action)->toBe('reopened')
        ->and($log->details['signed_by'])->toBe('Marta Pons');
    Storage::disk('local')->assertMissing($signed->pdf_path);
});

test('the job page lists its reports for the office', function () {
    $this->actingAs(User::factory()->office()->create())
        ->get(route('work-orders.show', $this->report->work_order_id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workOrder.data.reports.0.id', $this->report->id)
            ->where('workOrder.data.reports.0.technician', $this->technician->name)
            ->where('workOrder.data.reports.0.status.value', 'borrador'));
});
