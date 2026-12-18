<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\WorkOrderTypes\SaveWorkOrderType;
use App\Enums\FieldType;
use App\Enums\WorkOrderTypeMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\WorkOrderTypes\SaveWorkOrderTypeRequest;
use App\Http\Resources\WorkOrderTypeResource;
use App\Models\WorkOrderType;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkOrderTypeController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', WorkOrderType::class);

        $sort = GridSort::fromRequest($request, ['name' => 'name', 'mode' => 'mode', 'active' => 'active'], default: 'name');

        $workOrderTypes = WorkOrderType::query()
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('configuration/work-order-types/Index', [
            'workOrderTypes' => Inertia::scroll(WorkOrderTypeResource::collection($workOrderTypes)),
            'filters' => ['sort' => $sort->value()],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', WorkOrderType::class);

        return Inertia::render('configuration/work-order-types/Create', $this->formOptions());
    }

    public function store(SaveWorkOrderTypeRequest $request, SaveWorkOrderType $saveWorkOrderType): RedirectResponse
    {
        /** @var array{name: string, color: string, mode: string, active: bool, fields?: list<array{key?: string|null, label: string, type: string, required: bool, options?: list<string>}>} $data */
        $data = $request->validated();

        $saveWorkOrderType->handle($data);

        $this->toast(__('Job type created.'));

        return to_route('work-order-types.index');
    }

    public function edit(WorkOrderType $workOrderType): Response
    {
        Gate::authorize('update', $workOrderType);

        return Inertia::render('configuration/work-order-types/Edit', [
            'workOrderType' => WorkOrderTypeResource::make($workOrderType),
            ...$this->formOptions(),
        ]);
    }

    public function update(SaveWorkOrderTypeRequest $request, WorkOrderType $workOrderType, SaveWorkOrderType $saveWorkOrderType): RedirectResponse
    {
        /** @var array{name: string, color: string, mode: string, active: bool, fields?: list<array{key?: string|null, label: string, type: string, required: bool, options?: list<string>}>} $data */
        $data = $request->validated();

        $saveWorkOrderType->handle($data, $workOrderType);

        $this->toast(__('Changes saved.'));

        return to_route('work-order-types.index');
    }

    public function destroy(WorkOrderType $workOrderType): RedirectResponse
    {
        Gate::authorize('delete', $workOrderType);

        $workOrderType->delete();

        $this->toast(__('Job type deleted.'));

        return to_route('work-order-types.index');
    }

    /**
     * @return array{modes: list<array{value: string, label: string}>, fieldTypes: list<array{value: string, label: string}>}
     */
    private function formOptions(): array
    {
        return [
            'modes' => WorkOrderTypeMode::options(),
            'fieldTypes' => FieldType::options(),
        ];
    }
}
