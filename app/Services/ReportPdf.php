<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Localizable;

/**
 * The PDF of a signed report, in the app's default language (it goes to the client).
 */
class ReportPdf
{
    use Localizable;

    public function store(Report $report): string
    {
        $path = "reports/{$report->id}/".$this->fileName($report);

        Storage::disk('local')->put($path, $this->render($report));

        return $path;
    }

    public function fileName(Report $report): string
    {
        $report->loadMissing('workOrder');

        return Str::slug("parte {$report->workOrder->code} {$report->date->toDateString()}").'.pdf';
    }

    public function render(Report $report): string
    {
        $report->loadMissing(['user', 'workOrder.client', 'workOrder.type', 'workOrder.boat.port', 'timeEntries.vehicle', 'materials']);

        return $this->withLocale(config('app.locale'), function () use ($report) {
            $signature = $report->signature_path && Storage::disk('local')->exists($report->signature_path)
                ? 'data:image/png;base64,'.base64_encode((string) Storage::disk('local')->get($report->signature_path))
                : null;

            return Pdf::loadView('reports.pdf', [
                'report' => $report,
                'answers' => $this->answers($report),
                'totalMinutes' => $report->timeEntries->sum(fn (ReportTimeEntry $entry) => $entry->minutes() ?? 0),
                'signature' => $signature,
            ])->setPaper('a4')->output();
        });
    }

    /**
     * Label and printable value of each answered field, in the form's order.
     *
     * @return list<array{label: string, value: string}>
     */
    private function answers(Report $report): array
    {
        $rows = [];

        foreach ($report->workOrder->type->fields_schema ?? [] as $field) {
            $value = $report->answers[$field['key']] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $rows[] = [
                'label' => $field['label'],
                'value' => match (true) {
                    $field['type'] === FieldType::Checkbox->value => $this->line($value ? 'Yes' : 'No'),
                    $field['type'] === FieldType::Number->value && is_numeric($value) => Number::format((float) $value, maxPrecision: 2, locale: App::getLocale()) ?: (string) $value,
                    default => (string) $value,
                },
            ];
        }

        return $rows;
    }

    private function line(string $key): string
    {
        $line = __($key);

        return is_string($line) ? $line : $key;
    }
}
