<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Enums\WorkOrderStatus;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusChange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Jobs at the end of their life with what the office needs to invoice them: when they
 * were finished, the hours of their reports and how many reports are still unsigned.
 */
class BillingQuery
{
    /**
     * @return Builder<WorkOrder>
     */
    public function for(WorkOrderStatus $status): Builder
    {
        return WorkOrder::query()
            ->where('status', $status)
            ->with(['client:id,name', 'boat:id,name,port_id', 'boat.port:id,name', 'type:id,name,color'])
            ->withCount('reports')
            ->addSelect([
                'finished_at' => WorkOrderStatusChange::query()
                    ->selectRaw('max(created_at)')
                    ->whereColumn('work_order_id', 'work_orders.id')
                    ->where('to_status', WorkOrderStatus::Finished),
                'worked_minutes' => ReportTimeEntry::query()
                    ->join('reports', 'reports.id', '=', 'report_time_entries.report_id')
                    ->whereColumn('reports.work_order_id', 'work_orders.id')
                    ->whereNotNull('report_time_entries.ended_at')
                    ->select(DB::raw('coalesce(sum(timestampdiff(minute, report_time_entries.started_at, report_time_entries.ended_at)), 0)')),
                'unsigned_reports_count' => Report::query()
                    ->selectRaw('count(*)')
                    ->whereColumn('work_order_id', 'work_orders.id')
                    ->where('status', '!=', ReportStatus::Signed),
            ]);
    }
}
