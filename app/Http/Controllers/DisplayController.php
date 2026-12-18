<?php

namespace App\Http\Controllers;

use App\Enums\CalendarView;
use App\Models\DisplayScreen;
use App\Services\CalendarBoard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The workshop screen: the calendar in read only, without login, from a secret link.
 * It shows boats and ports, never phone numbers, amounts or why someone is absent.
 */
class DisplayController extends Controller
{
    public function __invoke(Request $request, string $token, CalendarBoard $board): Response
    {
        $screen = DisplayScreen::query()->where('token', $token)->where('active', true)->first();

        abort_if($screen === null, 404);

        if ($screen->last_seen_at === null || $screen->last_seen_at->lt(now()->subMinute())) {
            $screen->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        $view = CalendarView::tryFrom((string) $request->query('view')) ?? $screen->default_view;

        return Inertia::render('display/Show', [
            'screen' => [
                'name' => $screen->name,
                'default_view' => $screen->default_view->value,
                'idle_seconds' => $screen->idle_seconds,
            ],
            'board' => $board->build($view, CalendarController::dateFrom($request->query('date')), null),
            'views' => CalendarView::options(),
        ]);
    }
}
