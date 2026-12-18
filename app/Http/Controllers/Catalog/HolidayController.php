<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\HolidayScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Holidays\SaveHolidayRequest;
use App\Http\Resources\HolidayResource;
use App\Models\Holiday;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HolidayController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Holiday::class);

        $years = Holiday::query()
            ->selectRaw('distinct year(date) as year')
            ->pluck('year')
            ->map(fn ($year) => (int) $year)
            ->push((int) now()->year, (int) now()->addYear()->year)
            ->unique()
            ->sort()
            ->values();

        $year = in_array($request->integer('year'), $years->all(), true) ? $request->integer('year') : (int) now()->year;

        $sort = GridSort::fromRequest($request, ['date' => 'date', 'name' => 'name', 'scope' => 'scope'], default: 'date');

        $holidays = Holiday::query()
            ->whereYear('date', $year)
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('configuration/Holidays', [
            'holidays' => Inertia::scroll(HolidayResource::collection($holidays)),
            'filters' => ['sort' => $sort->value(), 'year' => (string) $year],
            'years' => $years->map(fn (int $year) => ['value' => (string) $year, 'label' => (string) $year])->all(),
            'scopes' => HolidayScope::options(),
        ]);
    }

    public function store(SaveHolidayRequest $request): RedirectResponse
    {
        Holiday::query()->create($request->validated());

        $this->toast(__('Holiday created.'));

        return back();
    }

    public function update(SaveHolidayRequest $request, Holiday $holiday): RedirectResponse
    {
        $holiday->update($request->validated());

        $this->toast(__('Changes saved.'));

        return back();
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        Gate::authorize('delete', $holiday);

        $holiday->delete();

        $this->toast(__('Holiday deleted.'));

        return back();
    }
}
