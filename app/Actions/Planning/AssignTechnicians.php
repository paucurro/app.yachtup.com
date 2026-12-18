<?php

namespace App\Actions\Planning;

use App\Actions\WorkOrders\ChangeWorkOrderStatus;
use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Services\PlanningConflicts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AssignTechnicians
{
    public function __construct(
        private readonly PlanningConflicts $conflicts,
        private readonly ChangeWorkOrderStatus $changeStatus,
    ) {}

    /**
     * Plan technicians on a job for some days (one row per technician and day). Days a
     * technician already has on this job are skipped. Planning over a blocking absence
     * keeps the reason and who forced it. The first assignment moves a pending job to planned.
     *
     * @param  list<int>  $userIds
     * @param  list<CarbonImmutable>  $dates
     * @return int assignments created
     */
    public function handle(
        WorkOrder $workOrder,
        array $userIds,
        array $dates,
        ?string $startsAt,
        ?string $endsAt,
        User $by,
        ?string $forceReason = null,
    ): int {
        return DB::transaction(function () use ($workOrder, $userIds, $dates, $startsAt, $endsAt, $by, $forceReason) {
            $blocked = collect($this->conflicts->check($userIds, $dates, $startsAt, $endsAt, $workOrder->id))
                ->filter(fn (array $conflict) => $conflict['blocking'])
                ->map(fn (array $conflict) => $conflict['user_id'].'|'.$conflict['date'])
                ->flip();

            $existing = $workOrder->assignments()
                ->whereIn('user_id', $userIds)
                ->get(['user_id', 'date'])
                ->map(fn (WorkOrderAssignment $assignment) => $assignment->user_id.'|'.$assignment->date->toDateString())
                ->flip();

            $created = 0;

            foreach ($dates as $date) {
                foreach ($userIds as $userId) {
                    $key = $userId.'|'.$date->toDateString();

                    if ($existing->has($key)) {
                        continue;
                    }

                    $assignment = new WorkOrderAssignment([
                        'user_id' => $userId,
                        'date' => $date->toDateString(),
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                    ]);
                    $assignment->forceFill([
                        'work_order_id' => $workOrder->id,
                        'created_by' => $by->id,
                        'forced_reason' => $blocked->has($key) ? $forceReason : null,
                        'forced_by' => $blocked->has($key) ? $by->id : null,
                    ])->save();

                    $created++;
                }
            }

            if ($created > 0 && $workOrder->status === WorkOrderStatus::Pending) {
                $this->changeStatus->handle($workOrder, WorkOrderStatus::Planned, $by, automatic: true);
            }

            return $created;
        });
    }
}
