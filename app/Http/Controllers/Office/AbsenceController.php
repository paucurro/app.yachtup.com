<?php

namespace App\Http\Controllers\Office;

use App\Enums\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Absences\SaveAbsenceRequest;
use App\Http\Resources\AbsenceResource;
use App\Http\Resources\WorkOrderAssignmentResource;
use App\Models\Absence;
use App\Models\AbsenceType;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AbsenceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Absence::class);

        $period = in_array($request->query('period'), ['upcoming', 'past', 'all'], true) ? (string) $request->query('period') : 'upcoming';
        $userId = $request->integer('user') ?: null;
        $typeId = $request->integer('type') ?: null;
        $today = now()->toDateString();

        $sort = GridSort::fromRequest($request, [
            'starts_on' => 'starts_on',
            'user' => fn (Builder $query, string $direction) => $query->orderBy(
                User::query()->select('name')->whereColumn('users.id', 'absences.user_id'), $direction),
            'type' => fn (Builder $query, string $direction) => $query->orderBy(
                AbsenceType::query()->select('name')->whereColumn('absence_types.id', 'absences.absence_type_id'), $direction),
        ], default: $period === 'upcoming' ? 'starts_on' : '-starts_on');

        $absences = Absence::query()
            ->with(['user:id,name,color', 'type'])
            ->addSelect(['affected_count' => WorkOrderAssignment::query()
                ->selectRaw('count(*)')
                ->whereColumn('work_order_assignments.user_id', 'absences.user_id')
                ->whereColumn('work_order_assignments.date', '>=', 'absences.starts_on')
                ->whereColumn('work_order_assignments.date', '<=', 'absences.ends_on')
                ->whereHas('workOrder', fn (Builder $query) => $query->whereIn('status', WorkOrderStatus::plannable())),
            ])
            ->when($period === 'upcoming', fn ($query) => $query->where('ends_on', '>=', $today))
            ->when($period === 'past', fn ($query) => $query->where('ends_on', '<', $today))
            ->when($userId, fn ($query, int $userId) => $query->where('user_id', $userId))
            ->when($typeId, fn ($query, int $typeId) => $query->where('absence_type_id', $typeId))
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('absences/Index', [
            'absences' => Inertia::scroll(AbsenceResource::collection($absences)),
            'filters' => [
                'sort' => $sort->value(),
                'period' => $period,
                'user' => $userId ? (string) $userId : '',
                'type' => $typeId ? (string) $typeId : '',
            ],
            'technicians' => $this->technicianOptions(),
            'types' => AbsenceType::query()->orderBy('name')->get()
                ->map(fn (AbsenceType $type) => [
                    'value' => $type->id,
                    'label' => $type->name,
                    'color' => $type->color,
                    'blocks_assignment' => $type->blocks_assignment,
                ])->values()->all(),
        ]);
    }

    public function store(SaveAbsenceRequest $request): RedirectResponse
    {
        $absence = new Absence($request->validated());
        $absence->created_by = $request->user()->id;
        $absence->save();

        return $this->afterSaving($absence, __('Absence recorded.'));
    }

    /**
     * The absence with the jobs planned on its days, to reassign or postpone them.
     */
    public function show(Request $request, Absence $absence): Response
    {
        Gate::authorize('view', $absence);

        return Inertia::render('absences/Show', [
            'absence' => AbsenceResource::make($absence->load(['user:id,name,color', 'type'])),
            'affected' => WorkOrderAssignmentResource::collection($absence->affectedAssignments()
                ->with(['workOrder:id,code,title,boat_id', 'workOrder.boat:id,name', 'user:id,name,color', 'report:id,work_order_assignment_id'])
                ->orderBy('date')
                ->orderBy('starts_at')
                ->get()),
            'technicians' => $this->technicianOptions(),
            'can' => ['force' => $request->user()->role->isAdmin()],
        ]);
    }

    public function update(SaveAbsenceRequest $request, Absence $absence): RedirectResponse
    {
        $absence->update($request->validated());

        return $this->afterSaving($absence, __('Changes saved.'));
    }

    /**
     * When the absence falls on planned jobs, go to its page to sort them out.
     */
    private function afterSaving(Absence $absence, string $message): RedirectResponse
    {
        $affected = $absence->affectedAssignments()->count();

        if ($affected === 0) {
            $this->toast($message);

            return back();
        }

        $this->toast(trans_choice('{1} The technician is planned on one job those days. Reassign or postpone it.|[2,*] The technician is planned on :count jobs those days. Reassign or postpone them.', $affected, ['count' => $affected]), 'warning');

        return to_route('absences.show', $absence);
    }

    public function destroy(Absence $absence): RedirectResponse
    {
        Gate::authorize('delete', $absence);

        $absence->delete();

        $this->toast(__('Absence deleted.'));

        return back();
    }

    /**
     * @return list<array{value: int, label: string, color: string|null}>
     */
    private function technicianOptions(): array
    {
        return array_values(User::query()->technicians()->active()->orderBy('name')->get(['id', 'name', 'color'])
            ->map(fn (User $user) => ['value' => $user->id, 'label' => $user->name, 'color' => $user->color])
            ->all());
    }
}
