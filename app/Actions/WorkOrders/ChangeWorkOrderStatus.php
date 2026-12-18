<?php

namespace App\Actions\WorkOrders;

use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ChangeWorkOrderStatus
{
    /**
     * Move a job to the next or previous status and record who did it.
     * Automatic changes (first assignment, first report) carry the user that triggered them.
     */
    public function handle(WorkOrder $workOrder, WorkOrderStatus $to, ?User $user, bool $automatic = false): WorkOrder
    {
        if (! $workOrder->status->isNextTo($to)) {
            throw new InvalidArgumentException("A job cannot go from {$workOrder->status->value} to {$to->value}.");
        }

        return DB::transaction(function () use ($workOrder, $to, $user, $automatic) {
            $from = $workOrder->status;

            $workOrder->forceFill(['status' => $to])->save();

            $workOrder->statusChanges()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $user?->id,
                'automatic' => $automatic,
            ]);

            return $workOrder;
        });
    }
}
