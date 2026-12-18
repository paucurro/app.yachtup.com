<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\WorkOrderAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A technician planned on a job for one day, optionally with a time slot.
 *
 * @property int $id
 * @property int $work_order_id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property string|null $starts_at
 * @property string|null $ends_at
 * @property string|null $forced_reason
 * @property int|null $forced_by
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read WorkOrder $workOrder
 * @property-read User $user
 * @property-read User|null $forcer
 * @property-read Report|null $report
 */
#[Fillable(['work_order_id', 'user_id', 'date', 'starts_at', 'ends_at'])]
class WorkOrderAssignment extends Model
{
    /** @use HasFactory<WorkOrderAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<WorkOrder, $this>
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function forcer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forced_by');
    }

    /**
     * @return HasOne<Report, $this>
     */
    public function report(): HasOne
    {
        return $this->hasOne(Report::class);
    }

    /**
     * The technician can start the report from the planned day on, while the job is open.
     */
    public function canOpenReport(): bool
    {
        return $this->date->lte(today()) && $this->workOrder->canBePlanned();
    }

    /**
     * "09:00" from the stored "09:00:00".
     */
    public function startTime(): ?string
    {
        return $this->starts_at ? substr($this->starts_at, 0, 5) : null;
    }

    public function endTime(): ?string
    {
        return $this->ends_at ? substr($this->ends_at, 0, 5) : null;
    }
}
