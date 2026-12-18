<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The technician's own assignments, grouped the way they work through them.
 */
class MyJobs
{
    /**
     * Days ahead shown as upcoming.
     */
    public const UPCOMING_DAYS = 14;

    /**
     * Days back in which an unfinished report is still pointed out.
     */
    public const PENDING_DAYS = 60;

    /**
     * @return array{today: Collection<int, WorkOrderAssignment>, upcoming: Collection<int, WorkOrderAssignment>, pending: Collection<int, WorkOrderAssignment>}
     */
    public function for(User $user): array
    {
        $today = today();

        return [
            'today' => $this->query($user)->whereDate('date', $today)->get(),
            'upcoming' => $this->query($user)
                ->whereDate('date', '>', $today)
                ->whereDate('date', '<=', $today->addDays(self::UPCOMING_DAYS))
                ->get(),
            // Past days whose report was never started or is still a draft.
            'pending' => $this->query($user)
                ->whereDate('date', '<', $today)
                ->whereDate('date', '>=', $today->subDays(self::PENDING_DAYS))
                ->whereHas('workOrder', fn (Builder $query) => $query->whereIn('status', WorkOrderStatus::plannable()))
                ->where(fn (Builder $query) => $query
                    ->whereDoesntHave('report')
                    ->orWhereHas('report', fn (Builder $report) => $report->where('status', ReportStatus::Draft)))
                ->reorder()
                ->orderByDesc('date')
                ->get(),
        ];
    }

    /**
     * Today's assignments only, for the home page.
     *
     * @return Collection<int, WorkOrderAssignment>
     */
    public function today(User $user): Collection
    {
        return $this->query($user)->whereDate('date', today())->get();
    }

    /**
     * @return Builder<WorkOrderAssignment>
     */
    private function query(User $user): Builder
    {
        return WorkOrderAssignment::query()
            ->where('user_id', $user->id)
            ->with(['workOrder.boat.port', 'workOrder.type', 'workOrder.client:id,name', 'report:id,work_order_assignment_id,status'])
            ->orderBy('date')
            ->orderByRaw('starts_at is null')
            ->orderBy('starts_at')
            ->orderBy('id');
    }
}
