<?php

namespace App\Models;

use App\Enums\TimeEntryType;
use Carbon\CarbonImmutable;
use Database\Factories\ReportTimeEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A time slot of a report. An entry without end is the one running now.
 *
 * @property int $id
 * @property int $report_id
 * @property TimeEntryType $type
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $ended_at
 * @property int|null $vehicle_id
 * @property bool|null $is_driver
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Report $report
 * @property-read Vehicle|null $vehicle
 */
#[Fillable(['type', 'started_at', 'ended_at', 'vehicle_id', 'is_driver'])]
class ReportTimeEntry extends Model
{
    /** @use HasFactory<ReportTimeEntryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TimeEntryType::class,
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'is_driver' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Whole minutes of a closed slot; null while it runs.
     */
    public function minutes(): ?int
    {
        return $this->ended_at ? (int) $this->started_at->diffInMinutes($this->ended_at) : null;
    }

    /**
     * What the log keeps of the slot, to show what changed.
     *
     * @return array{type: string, started_at: string, ended_at: string|null, vehicle_id: int|null, is_driver: bool|null}
     */
    public function snapshot(): array
    {
        return [
            'type' => $this->type->value,
            'started_at' => $this->started_at->format('Y-m-d H:i'),
            'ended_at' => $this->ended_at?->format('Y-m-d H:i'),
            'vehicle_id' => $this->vehicle_id,
            'is_driver' => $this->is_driver,
        ];
    }
}
