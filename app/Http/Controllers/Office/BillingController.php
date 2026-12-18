<?php

namespace App\Http\Controllers\Office;

use App\Enums\BillingTab;
use App\Enums\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\WorkOrderResource;
use App\Models\Client;
use App\Models\WorkOrder;
use App\Services\BillingQuery;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Billing: finished jobs to invoice, invoiced jobs to collect and the ones collected.
 * Invoicing and collecting go through the job's status, one step at a time.
 */
class BillingController extends Controller
{
    public function __invoke(Request $request, BillingQuery $billing): Response
    {
        Gate::authorize('viewAny', WorkOrder::class);

        $tab = BillingTab::tryFrom((string) $request->query('tab')) ?? BillingTab::ToInvoice;
        $search = trim((string) $request->query('search', ''));
        $sort = GridSort::fromRequest($request, [
            'code' => fn (Builder $query, string $direction) => $query->orderBy('year', $direction)->orderBy('sequence', $direction),
            'client' => fn (Builder $query, string $direction) => $query->orderBy(
                Client::query()->select('name')->whereColumn('clients.id', 'work_orders.client_id'), $direction),
            'finished_at' => fn (Builder $query, string $direction) => $query->orderBy('finished_at', $direction),
            'worked_minutes' => fn (Builder $query, string $direction) => $query->orderBy('worked_minutes', $direction),
            'invoice_number' => 'invoice_number',
            'invoiced_on' => 'invoiced_on',
            'invoiced_amount' => 'invoiced_amount',
            'paid_on' => 'paid_on',
        ], default: $tab === BillingTab::ToInvoice ? 'finished_at' : ($tab === BillingTab::ToCollect ? 'invoiced_on' : '-paid_on'));

        $workOrders = $billing->for($tab->status())
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereAny(['code', 'title', 'invoice_number'], 'like', "%{$search}%")
                ->orWhereHas('client', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->orWhereHas('boat', fn ($query) => $query->where('name', 'like', "%{$search}%"))))
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('billing/Index', [
            'workOrders' => Inertia::scroll(WorkOrderResource::collection($workOrders)),
            'filters' => ['tab' => $tab->value, 'sort' => $sort->value(), 'search' => $search],
            'tabs' => array_map(fn (BillingTab $item) => [
                'value' => $item->value,
                'label' => $item->label(),
                'count' => WorkOrder::query()->where('status', $item->status())->count(),
            ], BillingTab::cases()),
            'pendingAmount' => (float) WorkOrder::query()->where('status', WorkOrderStatus::Invoiced)->sum('invoiced_amount'),
        ]);
    }
}
