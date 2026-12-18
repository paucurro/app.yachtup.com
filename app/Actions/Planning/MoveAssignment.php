<?php

namespace App\Actions\Planning;

use App\Models\User;
use App\Models\WorkOrderAssignment;
use App\Services\PlanningConflicts;
use Carbon\CarbonImmutable;

class MoveAssignment
{
    public function __construct(private readonly PlanningConflicts $conflicts) {}

    /**
     * Give the assignment another technician, day or hours. Moving it over a blocking
     * absence records the admin's reason; moving it somewhere clear removes the old one.
     *
     * @param  array{user_id: int, date: string, starts_at?: string|null, ends_at?: string|null}  $data
     */
    public function handle(WorkOrderAssignment $assignment, array $data, User $by, ?string $forceReason = null): WorkOrderAssignment
    {
        $startsAt = $data['starts_at'] ?? null;
        $endsAt = $data['ends_at'] ?? null;

        $blocking = collect($this->conflicts->check(
            [$data['user_id']],
            [CarbonImmutable::parse($data['date'])],
            $startsAt,
            $endsAt,
            $assignment->work_order_id,
            $assignment->id,
        ))->contains(fn (array $conflict) => $conflict['blocking']);

        $assignment->fill([
            'user_id' => $data['user_id'],
            'date' => $data['date'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ])->forceFill([
            'forced_reason' => $blocking ? $forceReason : null,
            'forced_by' => $blocking ? $by->id : null,
        ])->save();

        return $assignment;
    }
}
