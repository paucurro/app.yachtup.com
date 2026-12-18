<?php

namespace App\Services;

use App\Enums\TimeEntryType;
use Carbon\CarbonImmutable;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * The hours report as an XLSX file: a summary sheet and a sheet with every slot.
 */
class HoursSpreadsheet
{
    public function __construct(private HoursReport $hours) {}

    /**
     * Write the file and return its path (a temporary file the caller sends and deletes).
     */
    public function write(CarbonImmutable $from, CarbonImmutable $to, ?int $userId, string $groupBy): string
    {
        $path = tempnam(sys_get_temp_dir(), 'horas').'.xlsx';
        $bold = new Style(fontBold: true);
        $hoursStyle = new Style(format: '0.00');
        $types = TimeEntryType::cases();

        $writer = new Writer;
        $writer->openToFile($path);

        $writer->getCurrentSheet()->setName($this->sheetName('Summary'));
        $writer->addRow(Row::fromValuesWithStyle([
            $this->text($groupBy === 'job' ? 'Job' : 'Technician'),
            ...($groupBy === 'job' ? [$this->text('Client').' · '.$this->text('Boat')] : []),
            ...array_map(fn (TimeEntryType $type) => $type->label().' (h)', $types),
            $this->text('Total').' (h)',
            $this->text('Days'),
            $this->text('Reports'),
        ], $bold));

        foreach ($this->hours->summary($from, $to, $userId, $groupBy) as $row) {
            $writer->addRow(Row::fromValuesWithStyles([
                $row['name'],
                ...($groupBy === 'job' ? [$row['detail'] ?? ''] : []),
                ...array_map(fn (TimeEntryType $type) => round($row['minutes'][$type->value] / 60, 2), $types),
                round($row['total'] / 60, 2),
                $row['days'],
                $row['reports'],
            ], $this->hourColumns($groupBy === 'job' ? 2 : 1, count($types) + 1, $hoursStyle)));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName($this->sheetName('Time slots'));
        $writer->addRow(Row::fromValuesWithStyle(array_map(fn (string $key) => $this->text($key), [
            'Date', 'Technician', 'Job', 'Client', 'Boat', 'Type', 'Start', 'End', 'Minutes', 'Hours', 'Vehicle', 'Driver', 'Report',
        ]), $bold));

        foreach ($this->hours->entries($from, $to, $userId) as $entry) {
            $report = $entry->report;
            $minutes = $entry->minutes() ?? 0;

            $writer->addRow(Row::fromValuesWithStyles([
                $report->date->toDateString(),
                $report->user->name,
                "{$report->workOrder->code} · {$report->workOrder->title}",
                $report->workOrder->client->name,
                $report->workOrder->boat->name,
                $entry->type->label(),
                $entry->started_at->format('H:i'),
                $entry->ended_at?->format('H:i') ?? '',
                $minutes,
                round($minutes / 60, 2),
                $entry->vehicle ? "{$entry->vehicle->name} ({$entry->vehicle->plate})" : '',
                $entry->is_driver === null ? '' : $this->text($entry->is_driver ? 'Yes' : 'No'),
                $report->status->label(),
            ], [9 => $hoursStyle]));
        }

        $writer->close();

        return $path;
    }

    /**
     * @return array<int, Style>
     */
    private function hourColumns(int $first, int $count, Style $style): array
    {
        return array_fill_keys(range($first, $first + $count - 1), $style);
    }

    private function sheetName(string $key): string
    {
        return mb_substr($this->text($key), 0, 31);
    }

    private function text(string $key): string
    {
        $line = __($key);

        return is_string($line) ? $line : $key;
    }
}
