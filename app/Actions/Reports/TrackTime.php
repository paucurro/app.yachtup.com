<?php

namespace App\Actions\Reports;

use App\Enums\TimeEntryType;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The time slots of a report. There is never more than one running: pressing the next
 * button closes the previous one at that moment. Every change by hand is logged.
 */
class TrackTime
{
    public function start(Report $report, TimeEntryType $type, CarbonImmutable $at, ?int $vehicleId, ?bool $isDriver): ReportTimeEntry
    {
        return DB::transaction(function () use ($report, $type, $at, $vehicleId, $isDriver) {
            Report::query()->whereKey($report->id)->lockForUpdate()->first();

            $this->closeRunning($report, $at);

            return $report->timeEntries()->create([
                'type' => $type,
                'started_at' => $at,
                'vehicle_id' => $type->needsVehicle() ? $vehicleId : null,
                'is_driver' => $type->needsVehicle() ? $isDriver : null,
            ]);
        });
    }

    public function stop(Report $report, CarbonImmutable $at): void
    {
        DB::transaction(function () use ($report, $at) {
            Report::query()->whereKey($report->id)->lockForUpdate()->first();

            $this->closeRunning($report, $at);
        });
    }

    /**
     * @param  array{type: string, started_at: CarbonImmutable, ended_at: CarbonImmutable|null, vehicle_id: int|null, is_driver: bool|null}  $attributes
     */
    public function add(Report $report, array $attributes, User $by): ReportTimeEntry
    {
        return DB::transaction(function () use ($report, $attributes, $by) {
            $entry = $report->timeEntries()->create($attributes);
            $report->log('entry_added', $by, ['after' => $entry->snapshot()]);

            return $entry;
        });
    }

    /**
     * @param  array{type: string, started_at: CarbonImmutable, ended_at: CarbonImmutable|null, vehicle_id: int|null, is_driver: bool|null}  $attributes
     */
    public function correct(ReportTimeEntry $entry, array $attributes, User $by): ReportTimeEntry
    {
        return DB::transaction(function () use ($entry, $attributes, $by) {
            $before = $entry->snapshot();
            $entry->update($attributes);

            if ($entry->snapshot() !== $before) {
                $entry->report->log('entry_corrected', $by, ['before' => $before, 'after' => $entry->snapshot()]);
            }

            return $entry;
        });
    }

    public function delete(ReportTimeEntry $entry, User $by): void
    {
        DB::transaction(function () use ($entry, $by) {
            $entry->report->log('entry_deleted', $by, ['before' => $entry->snapshot()]);
            $entry->delete();
        });
    }

    private function closeRunning(Report $report, CarbonImmutable $at): void
    {
        $report->timeEntries()->whereNull('ended_at')->update(['ended_at' => $at]);
    }
}
