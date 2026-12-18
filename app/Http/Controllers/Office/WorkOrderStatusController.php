<?php

namespace App\Http\Controllers\Office;

use App\Actions\WorkOrders\ChangeWorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\WorkOrders\ChangeWorkOrderStatusRequest;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;

class WorkOrderStatusController extends Controller
{
    public function __invoke(ChangeWorkOrderStatusRequest $request, WorkOrder $workOrder, ChangeWorkOrderStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($workOrder, $request->newStatus(), $request->user(), attributes: $request->billingAttributes());

        $this->toast(__('Status changed to :status.', ['status' => $workOrder->status->label()]));

        return back();
    }
}
