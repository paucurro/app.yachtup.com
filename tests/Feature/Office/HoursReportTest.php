<?php

use App\Enums\TimeEntryType;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Reader\XLSX\Reader;

beforeEach(function () {
    Carbon::setTestNow('2027-03-20 10:00');
    $this->office = User::factory()->office()->create();
    $this->ana = User::factory()->technician()->create(['name' => 'Ana Riera']);
    $this->biel = User::factory()->technician()->create(['name' => 'Biel Mas']);

    $report = fn (User $user, string $date) => Report::factory()
        ->forAssignment(WorkOrderAssignment::factory()->for($user)->on($date)->create())
        ->create();

    $anaMonday = $report($this->ana, '2027-03-08');
    ReportTimeEntry::factory()->for($anaMonday)->create(['type' => TimeEntryType::Travel, 'started_at' => '2027-03-08 08:00', 'ended_at' => '2027-03-08 08:30']);
    ReportTimeEntry::factory()->for($anaMonday)->between('2027-03-08 08:30', '2027-03-08 13:00')->create();
    ReportTimeEntry::factory()->for($report($this->ana, '2027-03-09'))->between('2027-03-09 09:00', '2027-03-09 11:00')->create();
    ReportTimeEntry::factory()->for($report($this->biel, '2027-03-09'))->between('2027-03-09 09:00', '2027-03-09 10:00')->create();
    // Running and out of the period: not counted.
    ReportTimeEntry::factory()->for($report($this->biel, '2027-03-20'))->between('2027-03-20 08:00', null)->create();
    ReportTimeEntry::factory()->for($report($this->biel, '2027-02-27'))->between('2027-02-27 08:00', '2027-02-27 12:00')->create();
});

test('the hours report adds up the closed slots of the period by technician', function () {
    $this->actingAs($this->office)->get(route('hours.index', ['from' => '2027-03-01', 'to' => '2027-03-31']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('hours/Index')
            ->has('rows', 2)
            ->where('rows.0.name', 'Ana Riera')
            ->where('rows.0.minutes.desplazamiento', 30)
            ->where('rows.0.minutes.trabajo_in_situ', 390)
            ->where('rows.0.total', 420)
            ->where('rows.0.days', 2)
            ->where('rows.0.reports', 2)
            ->where('rows.1.name', 'Biel Mas')
            ->where('rows.1.total', 60));
});

test('the report can show one technician, group by job and defaults to the current month', function () {
    $this->actingAs($this->office)->get(route('hours.index', ['user' => $this->biel->id, 'group' => 'job']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.from', '2027-03-01')
            ->where('filters.to', '2027-03-31')
            ->has('rows', 1)
            ->where('rows.0.total', 60)
            ->where('rows.0.name', fn (string $name) => str_starts_with($name, 'T-')));

    $this->actingAs($this->office)->get(route('hours.index', ['from' => '2027-03-10', 'to' => '2027-03-01']))
        ->assertSessionHasErrors('to');
    $this->actingAs($this->office)->get(route('hours.index', ['from' => 'abc', 'to' => '2027-13-45']))
        ->assertSessionHasErrors(['from', 'to']);
    $this->actingAs(User::factory()->technician()->create())->get(route('hours.index'))->assertForbidden();
});

test('the Excel has a summary sheet and one row per slot', function () {
    $response = $this->actingAs($this->office)
        ->get(route('hours.export', ['from' => '2027-03-01', 'to' => '2027-03-31']))
        ->assertOk()
        ->assertDownload('horas-2027-03-01-2027-03-31.xlsx');

    $sheets = readSpreadsheet($response->baseResponse->getFile()->getPathname());

    expect(array_keys($sheets))->toBe(['Resumen', 'Tramos'])
        ->and($sheets['Resumen'])->toHaveCount(3)
        ->and($sheets['Resumen'][1][0])->toBe('Ana Riera')
        ->and($sheets['Resumen'][1][5])->toEqual(7)
        ->and($sheets['Tramos'])->toHaveCount(5)
        ->and($sheets['Tramos'][1][0])->toBe('2027-03-08')
        ->and($sheets['Tramos'][1][5])->toBe('Desplazamiento')
        ->and($sheets['Tramos'][1][8])->toEqual(30);
});

test('text that looks like a formula is written as plain text', function () {
    $this->ana->update(['name' => '=HYPERLINK("http://example.test","Ver")']);

    $response = $this->actingAs($this->office)
        ->get(route('hours.export', ['from' => '2027-03-01', 'to' => '2027-03-31']))
        ->assertOk();

    // Readers turn any "=" text into a formula again, so look at the sheet itself.
    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    $summary = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    unlink($response->baseResponse->getFile()->getPathname());

    expect($summary)->not->toContain('<f>')
        ->and($summary)->toContain('=HYPERLINK(&quot;http://example.test&quot;,&quot;Ver&quot;)');
});

/**
 * @return array<string, list<list<mixed>>>
 */
function readSpreadsheet(string $file): array
{
    $path = tempnam(sys_get_temp_dir(), 'test').'.xlsx';
    copy($file, $path);

    $reader = new Reader;
    $reader->open($path);
    $sheets = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        $rows = [];

        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }

        $sheets[$sheet->getName()] = $rows;
    }

    $reader->close();
    unlink($path);
    unlink($file);

    return $sheets;
}
