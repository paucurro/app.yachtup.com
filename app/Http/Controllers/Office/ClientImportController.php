<?php

namespace App\Http\Controllers\Office;

use App\Actions\Clients\ImportFactusolClients;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClientImports\RunClientImportRequest;
use App\Http\Requests\ClientImports\UploadClientImportRequest;
use App\Models\Client;
use App\Services\Factusol\ClientSpreadsheet;
use App\Services\UploadStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Factusol client import in three steps: upload the XLSX, check the preview and the
 * column of each field, then import and read the report.
 */
class ClientImportController extends Controller
{
    private const DIRECTORY = 'imports';

    public function create(): Response
    {
        Gate::authorize('create', Client::class);

        return Inertia::render('clients/Import', [
            'preview' => null,
            'fields' => $this->fieldOptions(),
        ]);
    }

    public function store(UploadClientImportRequest $request): RedirectResponse
    {
        $token = (string) Str::uuid();
        $path = UploadStorage::put($request->upload(), self::DIRECTORY, "{$token}.xlsx");

        if ((new ClientSpreadsheet(Storage::disk('local')->path($path)))->header() === null) {
            Storage::disk('local')->delete(self::DIRECTORY."/{$token}.xlsx");

            throw ValidationException::withMessages([
                'file' => __('The column headings were not found. Export the client list from Factusol again.'),
            ]);
        }

        $request->session()->put("client_imports.{$token}", $request->file('file')->getClientOriginalName());

        return to_route('clients.import.show', $token);
    }

    public function show(Request $request, string $import): Response|RedirectResponse
    {
        Gate::authorize('create', Client::class);

        $spreadsheet = $this->spreadsheet($request, $import);

        if ($spreadsheet === null) {
            $this->toast(__('That import is no longer available. Upload the file again.'), 'warning');

            return to_route('clients.import.create');
        }

        $header = $spreadsheet->header();
        $columns = $header['columns'] ?? [];
        $sample = [];
        $rows = 0;

        foreach ($spreadsheet->dataRows($header['row'] ?? 0) as $cells) {
            if (count($sample) < 8) {
                $sample[] = $cells;
            }

            $rows++;
        }

        return Inertia::render('clients/Import', [
            'preview' => [
                'token' => $import,
                'file_name' => (string) $request->session()->get("client_imports.{$import}"),
                'columns' => $columns,
                'sample' => $sample,
                'rows' => $rows,
                'mapping' => (object) $spreadsheet->suggestMapping($columns),
                'existing' => Client::query()->whereNotNull('factusol_code')->count(),
            ],
            'fields' => $this->fieldOptions(),
        ]);
    }

    public function run(RunClientImportRequest $request, string $import, ImportFactusolClients $importClients): RedirectResponse
    {
        $spreadsheet = $this->spreadsheet($request, $import);

        if ($spreadsheet === null) {
            $this->toast(__('That import is no longer available. Upload the file again.'), 'warning');

            return to_route('clients.import.create');
        }

        $report = $importClients->handle($spreadsheet, $spreadsheet->header()['row'] ?? 0, $request->mapping());

        Storage::disk('local')->delete(self::DIRECTORY."/{$import}.xlsx");
        $request->session()->forget("client_imports.{$import}");

        Inertia::flash('importReport', $report);
        $this->toast(__('Import finished: :created new, :updated updated.', ['created' => $report['created'], 'updated' => $report['updated']]));

        return to_route('clients.import.create');
    }

    /**
     * The uploaded file, only for the person who uploaded it in this session.
     */
    private function spreadsheet(Request $request, string $token): ?ClientSpreadsheet
    {
        if (! Str::isUuid($token) || ! $request->session()->has("client_imports.{$token}")) {
            return null;
        }

        $path = self::DIRECTORY."/{$token}.xlsx";

        return Storage::disk('local')->exists($path)
            ? new ClientSpreadsheet(Storage::disk('local')->path($path))
            : null;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function fieldOptions(): array
    {
        $labels = [
            'factusol_code' => __('Factusol code'),
            'name' => __('Name'),
            'tax_id' => __('Tax ID'),
            'address' => __('Address'),
            'postal_code' => __('Postal code'),
            'city' => __('City'),
            'province' => __('Province'),
            'phone' => __('Phone'),
            'mobile' => __('Mobile (if there is no phone)'),
            'email' => __('Email'),
        ];

        return array_map(fn (string $field) => ['value' => $field, 'label' => $labels[$field]], array_keys(ClientSpreadsheet::FIELDS));
    }
}
