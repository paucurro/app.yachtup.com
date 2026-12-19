<?php

namespace App\Http\Controllers\Office;

use App\Actions\WorkOrders\CreateWorkOrder;
use App\Actions\WorkOrders\SyncPlannedMaterials;
use App\Enums\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\WorkOrders\SaveWorkOrderRequest;
use App\Http\Resources\WorkOrderResource;
use App\Models\Boat;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderType;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkOrderController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', WorkOrder::class);

        $search = trim((string) $request->query('search', ''));
        $status = WorkOrderStatus::tryFrom((string) $request->query('status', ''));
        $typeId = $request->integer('type') ?: null;
        $sort = GridSort::fromRequest($request, [
            'code' => fn (Builder $query, string $direction) => $query->orderBy('year', $direction)->orderBy('sequence', $direction),
            'title' => 'title',
            'client' => fn (Builder $query, string $direction) => $query->orderBy(
                Client::query()->select('name')->whereColumn('clients.id', 'work_orders.client_id'), $direction),
            'boat' => fn (Builder $query, string $direction) => $query->orderBy(
                Boat::query()->select('name')->whereColumn('boats.id', 'work_orders.boat_id'), $direction),
            'type' => fn (Builder $query, string $direction) => $query->orderBy(
                WorkOrderType::query()->select('name')->whereColumn('work_order_types.id', 'work_orders.work_order_type_id'), $direction),
            'status' => fn (Builder $query, string $direction) => $this->orderByWorkflow($query, $direction),
            'created_at' => 'created_at',
        ], default: '-code');

        $workOrders = WorkOrder::query()
            ->with(['client:id,name', 'boat:id,name,port_id', 'boat.port:id,name', 'type:id,name,color'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereAny(['code', 'title'], 'like', "%{$search}%")
                ->orWhereHas('client', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->orWhereHas('boat', fn ($query) => $query->where('name', 'like', "%{$search}%"))))
            ->when($status, fn ($query, WorkOrderStatus $status) => $query->where('status', $status))
            ->when($typeId, fn ($query, int $typeId) => $query->where('work_order_type_id', $typeId))
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('work-orders/Index', [
            'workOrders' => Inertia::scroll(WorkOrderResource::collection($workOrders)),
            'filters' => [
                'sort' => $sort->value(),
                'search' => $search,
                'status' => $status->value ?? '',
                'type' => $typeId ? (string) $typeId : '',
            ],
            'statuses' => WorkOrderStatus::options(),
            'types' => $this->typeOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', WorkOrder::class);

        $boat = Boat::query()->with('client:id,name')->find($request->integer('boat'));
        $client = $boat->client ?? Client::query()->find($request->integer('client'));

        return Inertia::render('work-orders/Create', [
            'client' => $client ? ['value' => $client->id, 'label' => $client->name] : null,
            'boat' => $boat ? ['value' => $boat->id, 'label' => $boat->name] : null,
            'types' => $this->typeOptions(activeOnly: true),
        ]);
    }

    public function store(SaveWorkOrderRequest $request, CreateWorkOrder $createWorkOrder, SyncPlannedMaterials $syncMaterials): RedirectResponse
    {
        /** @var array{client_id: int, boat_id: int, work_order_type_id: int, title: string, description?: string|null} $data */
        $data = $request->safe()->except('materials');

        $workOrder = DB::transaction(function () use ($data, $request, $createWorkOrder, $syncMaterials) {
            $workOrder = $createWorkOrder->handle($data, $request->user());
            $syncMaterials->handle($workOrder, $this->materials($request));

            return $workOrder;
        });

        $this->toast(__('Job :code created.', ['code' => $workOrder->code]));

        return to_route('work-orders.show', $workOrder);
    }

    public function show(Request $request, WorkOrder $workOrder): Response
    {
        Gate::authorize('view', $workOrder);

        return Inertia::render('work-orders/Show', [
            'workOrder' => WorkOrderResource::make($workOrder->load([
                'client', 'boat.port', 'type', 'creator', 'statusChanges.user', 'materials', 'attachments.uploader:id,name', 'reports.user:id,name',
                'assignments.user:id,name,color', 'assignments.forcer:id,name', 'assignments.report:id,work_order_assignment_id',
            ])),
            'technicians' => fn () => array_values(User::query()->technicians()->active()->orderBy('name')->get(['id', 'name', 'color'])
                ->map(fn (User $user) => ['value' => $user->id, 'label' => $user->name, 'color' => $user->color])
                ->all()),
            'can' => [
                'delete' => Gate::allows('delete', $workOrder),
                'plan' => Gate::allows('plan', $workOrder),
                'force' => $request->user()->role->isAdmin(),
            ],
        ]);
    }

    public function edit(WorkOrder $workOrder): Response
    {
        Gate::authorize('update', $workOrder);

        $workOrder->load(['client', 'boat', 'type', 'materials']);

        return Inertia::render('work-orders/Edit', [
            'workOrder' => WorkOrderResource::make($workOrder),
            'client' => ['value' => $workOrder->client->id, 'label' => $workOrder->client->name],
            'boat' => ['value' => $workOrder->boat->id, 'label' => $workOrder->boat->name],
            'types' => $this->typeOptions(activeOnly: true, include: $workOrder->work_order_type_id),
        ]);
    }

    public function update(SaveWorkOrderRequest $request, WorkOrder $workOrder, SyncPlannedMaterials $syncMaterials): RedirectResponse
    {
        DB::transaction(function () use ($request, $workOrder, $syncMaterials) {
            $workOrder->update($request->safe()->except('materials'));
            $syncMaterials->handle($workOrder, $this->materials($request));
        });

        $this->toast(__('Changes saved.'));

        return to_route('work-orders.show', $workOrder);
    }

    public function destroy(WorkOrder $workOrder): RedirectResponse
    {
        $response = Gate::inspect('delete', $workOrder);

        if ($response->denied()) {
            abort_if($response->message() === null, 403);
            $this->toast((string) $response->message(), 'error');

            return back();
        }

        $workOrder->delete();

        $this->toast(__('Job deleted.'));

        return to_route('work-orders.index');
    }

    /**
     * @return list<array{id?: int|null, quantity: float|int|string, description: string}>
     */
    private function materials(SaveWorkOrderRequest $request): array
    {
        /** @var list<array{id?: int|null, quantity: float|int|string, description: string}> */
        return array_values($request->validated('materials', []));
    }

    /**
     * Sort by the position of the status in the job's life (pending first), not alphabetically.
     *
     * @param  Builder<covariant Model>  $query
     * @param  'asc'|'desc'  $direction
     */
    private function orderByWorkflow(Builder $query, string $direction): void
    {
        $cases = WorkOrderStatus::cases();
        $sql = 'case status '.str_repeat('when ? then ? ', count($cases)).'end '.$direction;
        $bindings = array_merge(...array_map(fn (WorkOrderStatus $status) => [$status->value, $status->position()], $cases));

        $query->orderByRaw($sql, $bindings);
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function typeOptions(bool $activeOnly = false, ?int $include = null): array
    {
        $options = WorkOrderType::query()
            ->when($activeOnly, fn ($query) => $query->where(fn ($query) => $query
                ->where('active', true)
                ->when($include, fn ($query, int $id) => $query->orWhere('id', $id))))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (WorkOrderType $type) => ['value' => $type->id, 'label' => $type->name]);

        return array_values($options->all());
    }
}
