<?php

namespace App\Http\Controllers\Office;

use App\Enums\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Type-ahead search of the jobs that can still be planned (to plan from the calendar).
 */
class WorkOrderLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', WorkOrder::class);

        $search = trim((string) $request->query('q', ''));

        $workOrders = WorkOrder::query()
            ->with('boat:id,name')
            ->whereIn('status', WorkOrderStatus::plannable())
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereAny(['code', 'title'], 'like', "%{$search}%")
                ->orWhereHas('boat', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->orWhereHas('client', fn ($query) => $query->where('name', 'like', "%{$search}%"))))
            ->orderByDesc('year')
            ->orderByDesc('sequence')
            ->limit(20)
            ->get(['id', 'code', 'title', 'boat_id'])
            ->map(fn (WorkOrder $workOrder) => [
                'value' => $workOrder->id,
                'label' => "{$workOrder->code} · {$workOrder->title}",
                'detail' => $workOrder->boat->name,
            ]);

        return response()->json($workOrders);
    }
}
