<?php

namespace App\Actions\Clients;

use App\Models\Client;
use App\Services\Factusol\ClientSpreadsheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Creates or updates clients from a Factusol export, matching them by their Factusol code.
 *
 * - Only the mapped columns are written, and an empty cell never wipes a value already stored.
 * - Clients that are not in the file are left alone.
 * - Rows without a code (contact lines of the extended list, subtotals…) are skipped.
 * - A row with wrong data is reported and the rest are still imported.
 *
 * @phpstan-type ImportReport array{created: int, updated: int, unchanged: int, skipped: int, errors: list<array{row: int, code: string, name: string, message: string}>}
 */
class ImportFactusolClients
{
    /**
     * @var array<string, list<string>>
     */
    private const RULES = [
        'factusol_code' => ['required', 'string', 'max:20'],
        'name' => ['nullable', 'string', 'max:255'],
        'tax_id' => ['nullable', 'string', 'max:20'],
        'phone' => ['nullable', 'string', 'max:30'],
        'email' => ['nullable', 'email', 'max:255'],
        'address' => ['nullable', 'string', 'max:255'],
        'postal_code' => ['nullable', 'string', 'max:10'],
        'city' => ['nullable', 'string', 'max:100'],
        'province' => ['nullable', 'string', 'max:100'],
    ];

    /**
     * @param  array<string, int>  $mapping  field => column index
     * @return ImportReport
     */
    public function handle(ClientSpreadsheet $spreadsheet, int $headerRow, array $mapping): array
    {
        $report = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'errors' => []];
        $seen = [];

        foreach ($spreadsheet->dataRows($headerRow) as $rowNumber => $cells) {
            $data = $this->rowData($cells, $mapping);
            $code = $data['factusol_code'] ?? '';
            $name = $data['name'] ?? '';

            if ($code === '') {
                $report['skipped']++;

                continue;
            }

            if (isset($seen[$code])) {
                $report['errors'][] = $this->error($rowNumber, $code, $name, __('The code :code is repeated in the file (row :row).', ['code' => $code, 'row' => $seen[$code]]));

                continue;
            }

            $seen[$code] = $rowNumber;

            $validator = Validator::make($data, self::RULES, [], trans('fields'));

            if ($validator->fails()) {
                $report['errors'][] = $this->error($rowNumber, $code, $name, implode(' ', $validator->errors()->all()));

                continue;
            }

            $client = Client::query()->where('factusol_code', $code)->first();

            if ($client === null && $name === '') {
                $report['errors'][] = $this->error($rowNumber, $code, $name, __('A new client needs a name.'));

                continue;
            }

            $values = array_filter($data, fn (?string $value) => $value !== null && $value !== '');

            DB::transaction(function () use ($client, $values, &$report) {
                if ($client === null) {
                    Client::query()->create($values);
                    $report['created']++;

                    return;
                }

                $client->fill($values);

                if ($client->isDirty()) {
                    $client->save();
                    $report['updated']++;
                } else {
                    $report['unchanged']++;
                }
            });
        }

        return $report;
    }

    /**
     * @param  list<string>  $cells
     * @param  array<string, int>  $mapping
     * @return array<string, string>
     */
    private function rowData(array $cells, array $mapping): array
    {
        $data = [];

        foreach ($mapping as $field => $column) {
            if ($field === 'mobile') {
                continue;
            }

            $data[$field] = $cells[$column] ?? '';
        }

        if (isset($mapping['mobile']) && ($data['phone'] ?? '') === '') {
            $data['phone'] = $cells[$mapping['mobile']] ?? '';
        }

        // Factusol fields sometimes hold several values ("a@x.es; b@x.es", "971 000 000 / 600 000 000"):
        // the first one is kept.
        if (($data['email'] ?? '') !== '') {
            $data['email'] = mb_strtolower(Str::before(str_replace([',', ' '], ';', $data['email']), ';'));
        }

        if (mb_strlen($data['phone'] ?? '') > 30) {
            $data['phone'] = trim(Str::before(str_replace([',', ';'], '/', $data['phone']), '/'));
        }

        return $data;
    }

    /**
     * @return array{row: int, code: string, name: string, message: string}
     */
    private function error(int $row, string $code, string $name, string $message): array
    {
        return ['row' => $row, 'code' => $code, 'name' => $name, 'message' => $message];
    }
}
