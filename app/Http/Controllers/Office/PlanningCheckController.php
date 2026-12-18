<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Models\WorkOrder;
use App\Services\PlanningConflicts;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriodImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Warnings and blocks for a planning being prepared, so the office sees them while choosing
 * technicians and days, before saving.
 */
class PlanningCheckController extends Controller
{
    public function __invoke(Request $request, PlanningConflicts $conflicts): JsonResponse
    {
        Gate::authorize('viewAny', WorkOrder::class);

        $validated = $request->validate([
            'user_ids' => ['array', 'max:20'],
            'user_ids.*' => ['integer'],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'weekdays_only' => ['boolean'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i'],
            'work_order_id' => ['nullable', 'integer'],
            'assignment_id' => ['nullable', 'integer'],
        ]);

        $from = CarbonImmutable::parse($validated['from']);
        $to = CarbonImmutable::parse($validated['to'] ?? $validated['from']);

        if ($from->diffInDays($to) > 62) {
            return response()->json(['days' => 0, 'conflicts' => []]);
        }

        $dates = [];

        foreach (CarbonPeriodImmutable::create($from, $to) as $day) {
            if (! $request->boolean('weekdays_only') || ! $day->isWeekend()) {
                $dates[] = $day;
            }
        }

        $userIds = array_values(array_unique(array_map('intval', $validated['user_ids'] ?? [])));

        return response()->json([
            'days' => count($dates),
            'conflicts' => $conflicts->check(
                $userIds,
                $dates,
                $validated['starts_at'] ?? null,
                $validated['ends_at'] ?? null,
                isset($validated['work_order_id']) ? (int) $validated['work_order_id'] : null,
                isset($validated['assignment_id']) ? (int) $validated['assignment_id'] : null,
            ),
        ]);
    }
}
