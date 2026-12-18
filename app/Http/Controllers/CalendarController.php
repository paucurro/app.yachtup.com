<?php

namespace App\Http\Controllers;

use App\Enums\CalendarView;
use App\Models\User;
use App\Services\CalendarBoard;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The general calendar. Everyone signed in sees it; only the office plans from it.
 */
class CalendarController extends Controller
{
    public function __invoke(Request $request, CalendarBoard $board): Response
    {
        $view = CalendarView::tryFrom((string) $request->query('view')) ?? CalendarView::Week;
        $date = self::dateFrom($request->query('date'));
        $canPlan = Gate::allows('access-office');

        return Inertia::render('calendar/Index', [
            'board' => $board->build($view, $date, $request->user()),
            'views' => CalendarView::options(),
            'technicians' => fn () => $canPlan
                ? array_values(User::query()->technicians()->active()->orderBy('name')->get(['id', 'name', 'color'])
                    ->map(fn (User $user) => ['value' => $user->id, 'label' => $user->name, 'color' => $user->color])
                    ->all())
                : [],
            'can' => [
                'plan' => $canPlan,
                'force' => $request->user()->role->isAdmin(),
            ],
        ]);
    }

    /**
     * A valid YYYY-MM-DD from the query, or today.
     */
    public static function dateFrom(mixed $value): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

            if ($date !== null && $date->format('Y-m-d') === $value) {
                return $date;
            }
        }

        return CarbonImmutable::today();
    }
}
