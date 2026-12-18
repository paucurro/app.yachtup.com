<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absences\SaveAbsenceRequest;
use App\Http\Resources\AbsenceResource;
use App\Models\Absence;
use App\Models\AbsenceType;
use App\Models\User;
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

        $this->toast(__('Absence recorded.'));

        return back();
    }

    public function update(SaveAbsenceRequest $request, Absence $absence): RedirectResponse
    {
        $absence->update($request->validated());

        $this->toast(__('Changes saved.'));

        return back();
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
