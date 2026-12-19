<?php

namespace App\Actions\Reports;

use App\Actions\WorkOrders\ChangeWorkOrderStatus;
use App\Enums\WorkOrderStatus;
use App\Models\Report;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use Illuminate\Support\Facades\DB;

class OpenReport
{
    public function __construct(private ChangeWorkOrderStatus $changeStatus) {}

    /**
     * Return the report of the assignment, starting it if needed. The first report
     * of a planned job moves the job to "in progress" on its own.
     */
    public function handle(WorkOrderAssignment $assignment, User $user): Report
    {
        $existing = $assignment->report;

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($assignment, $user) {
            // A double tap sends two requests: the second waits here and finds the report.
            WorkOrderAssignment::query()->whereKey($assignment->id)->lockForUpdate()->first();
            $existing = Report::query()->where('work_order_assignment_id', $assignment->id)->first();

            if ($existing) {
                return $existing;
            }

            $report = new Report;
            $report->forceFill([
                'work_order_assignment_id' => $assignment->id,
                'work_order_id' => $assignment->work_order_id,
                'user_id' => $assignment->user_id,
                'date' => $assignment->date,
            ])->save();

            $report->log('opened', $user);

            $workOrder = $assignment->workOrder;

            if ($workOrder->status === WorkOrderStatus::Planned) {
                $this->changeStatus->handle($workOrder, WorkOrderStatus::InProgress, $user, automatic: true);
            }

            return $report;
        });
    }
}
