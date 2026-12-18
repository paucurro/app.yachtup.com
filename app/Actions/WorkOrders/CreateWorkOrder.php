<?php

namespace App\Actions\WorkOrders;

use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

class CreateWorkOrder
{
    /**
     * Create a pending job with the next code of the year (T-2027-0001, T-2027-0002…).
     *
     * @param  array{client_id: int, boat_id: int, work_order_type_id: int, title: string, description?: string|null}  $data
     */
    public function handle(array $data, User $creator): WorkOrder
    {
        return DB::transaction(function () use ($data, $creator) {
            $year = (int) now()->year;

            $sequence = (int) WorkOrder::query()
                ->where('year', $year)
                ->lockForUpdate()
                ->max('sequence') + 1;

            $workOrder = new WorkOrder($data);
            $workOrder->forceFill([
                'year' => $year,
                'sequence' => $sequence,
                'code' => sprintf('T-%d-%04d', $year, $sequence),
                'status' => WorkOrderStatus::Pending,
                'created_by' => $creator->id,
            ])->save();

            $workOrder->statusChanges()->create([
                'from_status' => null,
                'to_status' => WorkOrderStatus::Pending,
                'user_id' => $creator->id,
                'automatic' => false,
            ]);

            return $workOrder;
        });
    }
}
