<?php

namespace App\Models;

use App\Enums\WorkOrderStatus;
use Carbon\CarbonImmutable;
use Database\Factories\AbsenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Days a technician is away (holidays, sick leave, training…), both ends included.
 *
 * @property int $id
 * @property int $user_id
 * @property int $absence_type_id
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property bool $half_day
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User $user
 * @property-read AbsenceType $type
 */
#[Fillable(['user_id', 'absence_type_id', 'starts_on', 'ends_on', 'half_day', 'notes'])]
class Absence extends Model
{
    /** @use HasFactory<AbsenceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'half_day' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<AbsenceType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(AbsenceType::class, 'absence_type_id');
    }

    /**
     * Absences that touch any day between $from and $to (both included).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where('starts_on', '<=', $to->toDateString())
            ->where('ends_on', '>=', $from->toDateString());
    }

    /**
     * Whether it stops the technician from being planned that day. A half day never
     * blocks: the other half can still be worked, so the office only gets a warning.
     */
    public function blocksAssignment(): bool
    {
        return $this->type->blocks_assignment && ! $this->half_day;
    }

    /**
     * Days the technician is planned on jobs that are not finished yet, during this absence.
     *
     * @return Builder<WorkOrderAssignment>
     */
    public function affectedAssignments(): Builder
    {
        return WorkOrderAssignment::query()
            ->where('user_id', $this->user_id)
            ->whereBetween('date', [$this->starts_on->toDateString(), $this->ends_on->toDateString()])
            ->whereHas('workOrder', fn (Builder $query) => $query->whereIn('status', WorkOrderStatus::plannable()));
    }

    public function covers(CarbonImmutable $day): bool
    {
        return $day->betweenIncluded($this->starts_on, $this->ends_on);
    }

    public function days(): int
    {
        return (int) $this->starts_on->diffInDays($this->ends_on) + 1;
    }
}
