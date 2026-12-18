<?php

use App\Enums\WorkOrderStatus;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2027-03-20 10:00');
    $this->office = User::factory()->office()->create();
});

test('invoicing a finished job asks for the invoice number and date; the amount is optional', function () {
    $workOrder = WorkOrder::factory()->create(['status' => WorkOrderStatus::Finished]);

    $this->actingAs($this->office)
        ->post(route('work-orders.status', $workOrder), ['status' => 'facturado'])
        ->assertSessionHasErrors(['invoice_number', 'invoiced_on']);

    $this->actingAs($this->office)
        ->post(route('work-orders.status', $workOrder), [
            'status' => 'facturado', 'invoice_number' => ' F-2027/0042 ', 'invoiced_on' => '2027-03-19', 'invoiced_amount' => '1250.40',
        ])
        ->assertSessionHasNoErrors();

    $workOrder->refresh();

    expect($workOrder->status)->toBe(WorkOrderStatus::Invoiced)
        ->and($workOrder->invoice_number)->toBe('F-2027/0042')
        ->and($workOrder->invoiced_on->toDateString())->toBe('2027-03-19')
        ->and($workOrder->invoiced_amount)->toBe('1250.40');
});

test('collecting asks for a payment date not before the invoice nor in the future', function () {
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Invoiced, 'invoice_number' => 'F-1', 'invoiced_on' => '2027-03-10',
    ]);
    $collect = fn (string $date) => $this->actingAs($this->office)
        ->post(route('work-orders.status', $workOrder), ['status' => 'cobrado', 'paid_on' => $date]);

    $collect('2027-03-09')->assertSessionHasErrors('paid_on');
    $collect('2027-03-21')->assertSessionHasErrors('paid_on');
    $collect('2027-03-15')->assertSessionHasNoErrors();

    expect($workOrder->fresh()->paid_on->toDateString())->toBe('2027-03-15');
});

test('going back from invoiced keeps the invoice data for the next time', function () {
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Invoiced, 'invoice_number' => 'F-7', 'invoiced_on' => '2027-03-10',
    ]);

    $this->actingAs($this->office)->post(route('work-orders.status', $workOrder), ['status' => 'terminado'])
        ->assertSessionHasNoErrors();

    expect($workOrder->fresh()->invoice_number)->toBe('F-7');
});

test('the billing page lists each tab with the hours of the reports and the unsigned ones', function () {
    $finished = WorkOrder::factory()->create(['status' => WorkOrderStatus::Finished]);
    $finished->statusChanges()->create(['from_status' => 'en_curso', 'to_status' => 'terminado', 'user_id' => $this->office->id]);
    $signed = Report::factory()->forAssignment(WorkOrderAssignment::factory()->for($finished)->on('2027-03-10')->create())->signed()->create();
    $draft = Report::factory()->forAssignment(WorkOrderAssignment::factory()->for($finished)->on('2027-03-11')->create())->create();
    ReportTimeEntry::factory()->for($signed)->between('2027-03-10 08:00', '2027-03-10 12:30')->create();
    ReportTimeEntry::factory()->for($draft)->between('2027-03-11 09:00', '2027-03-11 10:00')->create();
    ReportTimeEntry::factory()->for($draft)->between('2027-03-11 10:00', null)->create();
    WorkOrder::factory()->create(['status' => WorkOrderStatus::Invoiced, 'invoiced_amount' => 300]);
    WorkOrder::factory()->create(['status' => WorkOrderStatus::Invoiced, 'invoiced_amount' => 200.5]);
    WorkOrder::factory()->create(['status' => WorkOrderStatus::InProgress]);

    $this->actingAs($this->office)->get(route('billing.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('billing/Index')
            ->has('workOrders.data', 1)
            ->where('workOrders.data.0.id', $finished->id)
            ->where('workOrders.data.0.worked_minutes', 330)
            ->where('workOrders.data.0.reports_count', 2)
            ->where('workOrders.data.0.unsigned_reports_count', 1)
            ->where('tabs.1.count', 2)
            ->where('pendingAmount', 500.5));

    $this->actingAs($this->office)->get(route('billing.index', ['tab' => 'por_cobrar']))
        ->assertInertia(fn (Assert $page) => $page->has('workOrders.data', 2));

    $this->actingAs(User::factory()->technician()->create())->get(route('billing.index'))->assertForbidden();
});
