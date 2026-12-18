<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\AbsenceTypes\SaveAbsenceTypeRequest;
use App\Http\Resources\AbsenceTypeResource;
use App\Models\AbsenceType;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AbsenceTypeController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AbsenceType::class);

        $sort = GridSort::fromRequest($request, ['name' => 'name', 'blocks_assignment' => 'blocks_assignment'], default: 'name');

        $absenceTypes = AbsenceType::query()
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('configuration/AbsenceTypes', [
            'absenceTypes' => Inertia::scroll(AbsenceTypeResource::collection($absenceTypes)),
            'filters' => ['sort' => $sort->value()],
        ]);
    }

    public function store(SaveAbsenceTypeRequest $request): RedirectResponse
    {
        AbsenceType::query()->create($request->validated());

        $this->toast(__('Absence type created.'));

        return back();
    }

    public function update(SaveAbsenceTypeRequest $request, AbsenceType $absenceType): RedirectResponse
    {
        $absenceType->update($request->validated());

        $this->toast(__('Changes saved.'));

        return back();
    }

    public function destroy(AbsenceType $absenceType): RedirectResponse
    {
        $response = Gate::inspect('delete', $absenceType);

        if ($response->denied()) {
            abort_if($response->message() === null, 403);
            $this->toast((string) $response->message(), 'error');

            return back();
        }

        $absenceType->delete();

        $this->toast(__('Absence type deleted.'));

        return back();
    }
}
