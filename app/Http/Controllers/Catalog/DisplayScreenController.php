<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\CalendarView;
use App\Http\Controllers\Controller;
use App\Http\Requests\DisplayScreens\SaveDisplayScreenRequest;
use App\Http\Resources\DisplayScreenResource;
use App\Models\DisplayScreen;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DisplayScreenController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', DisplayScreen::class);

        $sort = GridSort::fromRequest($request, ['name' => 'name', 'last_seen_at' => 'last_seen_at'], default: 'name');

        $screens = DisplayScreen::query()
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('configuration/DisplayScreens', [
            'screens' => Inertia::scroll(DisplayScreenResource::collection($screens)),
            'filters' => ['sort' => $sort->value()],
            'views' => CalendarView::options(),
        ]);
    }

    public function store(SaveDisplayScreenRequest $request): RedirectResponse
    {
        $screen = new DisplayScreen($request->validated());
        $screen->token = DisplayScreen::newToken();
        $screen->save();

        $this->toast(__('Screen created. Open its link on the screen.'));

        return back();
    }

    public function update(SaveDisplayScreenRequest $request, DisplayScreen $displayScreen): RedirectResponse
    {
        $displayScreen->update($request->validated());

        $this->toast(__('Changes saved.'));

        return back();
    }

    /**
     * A new secret link: the old one stops working straight away.
     */
    public function regenerateToken(DisplayScreen $displayScreen): RedirectResponse
    {
        Gate::authorize('update', $displayScreen);

        $displayScreen->forceFill(['token' => DisplayScreen::newToken()])->save();

        $this->toast(__('New link created. The old one no longer works.'));

        return back();
    }

    public function destroy(DisplayScreen $displayScreen): RedirectResponse
    {
        Gate::authorize('delete', $displayScreen);

        $displayScreen->delete();

        $this->toast(__('Screen deleted.'));

        return back();
    }
}
