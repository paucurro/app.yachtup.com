<?php

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

beforeEach(function () {
    Storage::fake('local');
    $this->office = User::factory()->office()->create();
});

/**
 * An XLSX laid out like Factusol's export: title lines, then the headings, then the clients.
 *
 * @param  list<list<string|int|float|null>>  $rows
 */
function factusolFile(array $rows, array $headings = ['Cód', 'Nombre', 'Dirección', 'C.P.', 'Población', 'Provincia', 'Teléfono', 'N.I.F.']): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'factusol').'.xlsx';
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(['Náutica Demo S.L.']));
    $writer->addRow(Row::fromValues(['Listado de clientes']));
    $writer->addRow(Row::fromValues(['']));
    $writer->addRow(Row::fromValues($headings));

    foreach ($rows as $row) {
        $writer->addRow(Row::fromValues($row));
    }

    $writer->close();

    return new UploadedFile($path, 'Listado de clientes.XLSX', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

function uploadFactusol(UploadedFile $file): string
{
    $response = test()->actingAs(test()->office)
        ->post(route('clients.import.store'), ['file' => $file])
        ->assertSessionHasNoErrors();

    return basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
}

test('technicians can not import clients', function () {
    $this->actingAs(User::factory()->technician()->create())
        ->get(route('clients.import.create'))
        ->assertForbidden();
});

test('only XLSX files are accepted', function () {
    $this->actingAs($this->office)
        ->post(route('clients.import.store'), ['file' => UploadedFile::fake()->create('clientes.csv', 10, 'text/csv')])
        ->assertSessionHasErrors(['file' => 'Elige el archivo XLSX exportado de Factusol.']);
});

test('the preview finds the headings after the title lines and suggests the columns', function () {
    $token = uploadFactusol(factusolFile([
        [101, 'Varadero Llevant S.L.', 'Moll Vell 3', '07012', 'Palma', 'BALEARES', '971 000 001', 'B07000001'],
        [102, 'Joana Riera', null, null, 'Sóller', 'BALEARES', null, '43000000A'],
    ]));

    $this->actingAs($this->office)
        ->get(route('clients.import.show', $token))
        ->assertInertia(fn (Assert $page) => $page
            ->component('clients/Import')
            ->where('preview.rows', 2)
            ->where('preview.columns.0', 'Cód')
            ->where('preview.sample.0.0', '101')
            ->where('preview.mapping.factusol_code', 0)
            ->where('preview.mapping.tax_id', 7)
            ->where('preview.mapping.city', 4));
});

test('importing creates new clients, updates existing ones by code and reports wrong rows', function () {
    $existing = Client::factory()->create(['factusol_code' => '101', 'name' => 'Varadero Llevant', 'email' => 'flota@varadero.test', 'phone' => '600 000 000']);
    $untouched = Client::factory()->create(['factusol_code' => '999', 'name' => 'No viene en el archivo']);

    $token = uploadFactusol(factusolFile([
        [101, 'Varadero Llevant S.L.', 'Moll Vell 3', '07012', 'Palma', 'BALEARES', '', 'B07000001'],
        [102, 'Joana Riera', null, null, 'Sóller', 'BALEARES', null, '43000000A'],
        [null, 'Persona de contacto', null, null, null, null, '600 111 222', null],
        [103, '', null, null, null, null, null, null],
        [104, 'Código postal demasiado largo', null, '07012-ESPAÑA', null, null, null, null],
        [102, 'Repetido', null, null, null, null, null, null],
    ]));

    $this->actingAs($this->office)
        ->post(route('clients.import.run', $token), ['mapping' => [
            'factusol_code' => 0, 'name' => 1, 'address' => 2, 'postal_code' => 3,
            'city' => 4, 'province' => 5, 'phone' => 6, 'tax_id' => 7,
        ]])
        ->assertRedirect(route('clients.import.create'))
        ->assertInertiaFlash('importReport.created', 1)
        ->assertInertiaFlash('importReport.updated', 1)
        ->assertInertiaFlash('importReport.skipped', 1)
        ->assertInertiaFlash('importReport.errors.0.message', 'Un cliente nuevo necesita nombre.')
        ->assertInertiaFlash('importReport.errors.1.code', '104')
        ->assertInertiaFlash('importReport.errors.2.message', 'El código 102 está repetido en el archivo (fila 6).')
        ->assertInertiaFlash('toast.message', 'Importación terminada: 1 nuevos, 1 actualizados.');

    expect($existing->refresh())
        ->name->toBe('Varadero Llevant S.L.')
        ->address->toBe('Moll Vell 3')
        // Empty cells keep what was there.
        ->phone->toBe('600 000 000')
        ->email->toBe('flota@varadero.test')
        ->and(Client::query()->where('factusol_code', '102')->value('tax_id'))->toBe('43000000A')
        ->and($untouched->refresh()->name)->toBe('No viene en el archivo')
        ->and(Client::query()->count())->toBe(3);

    Storage::disk('local')->assertMissing("imports/{$token}.xlsx");
});

test('the extended contact list fills emails and uses the mobile when there is no phone', function () {
    $client = Client::factory()->create(['factusol_code' => '101', 'phone' => null, 'email' => null]);

    $token = uploadFactusol(factusolFile([
        [101, 'Varadero Llevant S.L.', '', '', '622 333 444', 'Flota@Varadero.test; admin@varadero.test'],
    ], ['Cód', 'Nombre/Contacto', 'Teléfonos', 'FAX', 'Móvil', 'E-Mail']));

    $this->actingAs($this->office)
        ->get(route('clients.import.show', $token))
        ->assertInertia(fn (Assert $page) => $page
            ->where('preview.mapping.mobile', 4)
            ->where('preview.mapping.email', 5));

    $this->actingAs($this->office)
        ->post(route('clients.import.run', $token), ['mapping' => ['factusol_code' => 0, 'name' => 1, 'phone' => 2, 'mobile' => 4, 'email' => 5]])
        ->assertSessionHasNoErrors();

    expect($client->refresh())
        ->phone->toBe('622 333 444')
        ->email->toBe('flota@varadero.test');
});

test('the code column is required and a column can only fill one field', function () {
    $token = uploadFactusol(factusolFile([[101, 'Varadero', null, null, null, null, null, null]]));

    $this->actingAs($this->office)
        ->post(route('clients.import.run', $token), ['mapping' => ['name' => 1, 'city' => 1]])
        ->assertSessionHasErrors([
            'mapping.factusol_code' => 'Elige la columna con el código de Factusol.',
            'mapping' => 'Cada columna solo puede rellenar un campo.',
        ]);
});

test('an import started by someone else is not available', function () {
    $token = uploadFactusol(factusolFile([[101, 'Varadero', null, null, null, null, null, null]]));

    $this->flushSession();

    $this->actingAs(User::factory()->office()->create())
        ->get(route('clients.import.show', $token))
        ->assertRedirect(route('clients.import.create'));
});
