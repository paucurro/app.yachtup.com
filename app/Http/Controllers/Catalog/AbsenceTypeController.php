<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\AbsenceTypes\SaveAbsenceTypeRequest;
use App\Http\Resources\AbsenceTypeResource;
use App\Models\AbsenceType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AbsenceTypeController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', AbsenceType::class);

        return Inertia::render('configuration/AbsenceTypes', [
            'absenceTypes' => AbsenceTypeResource::collection(AbsenceType::query()->orderBy('name')->get()),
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
        Gate::authorize('delete', $absenceType);

        $absenceType->delete();

        $this->toast(__('Absence type deleted.'));

        return back();
    }
}
