<?php

namespace App\Services;

use App\Models\Absence;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use Carbon\CarbonImmutable;

/**
 * What stands in the way of planning technicians on some days:
 *
 * - an absence: blocks if its type blocks planning (and it is not a half day), warns otherwise;
 * - a public holiday: warns;
 * - another job the same day whose hours overlap: warns;
 * - the same job already planned that day: noted, and skipped when saving.
 *
 * @phpstan-type Conflict array{user_id: int|null, date: string, kind: 'absence'|'holiday'|'overlap'|'duplicate', blocking: bool, message: string}
 */
class PlanningConflicts
{
    /**
     * @param  list<int>  $userIds
     * @param  list<CarbonImmutable>  $dates
     * @param  int|null  $workOrderId  job being planned (to spot days it already has)
     * @param  int|null  $ignoreAssignmentId  assignment being moved (it never conflicts with itself)
     * @return list<Conflict>
     */
    public function check(
        array $userIds,
        array $dates,
        ?string $startsAt = null,
        ?string $endsAt = null,
        ?int $workOrderId = null,
        ?int $ignoreAssignmentId = null,
    ): array {
        if ($userIds === [] || $dates === []) {
            return [];
        }

        $from = min($dates);
        $to = max($dates);

        $users = User::query()->whereIn('id', $userIds)->pluck('name', 'id');

        $absences = Absence::query()
            ->with('type')
            ->whereIn('user_id', $userIds)
            ->overlapping($from, $to)
            ->get();

        $holidays = Holiday::query()->between($from, $to)->orderBy('date')->get();

        $assignments = WorkOrderAssignment::query()
            ->with('workOrder:id,code')
            ->whereIn('user_id', $userIds)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($ignoreAssignmentId, fn ($query, int $id) => $query->whereKeyNot($id))
            ->get();

        $conflicts = [];

        foreach ($dates as $date) {
            $day = $date->toDateString();
            $dayLabel = $this->dayLabel($date);

            foreach ($holidays->filter(fn (Holiday $holiday) => $holiday->date->isSameDay($date)) as $holiday) {
                $conflicts[] = [
                    'user_id' => null,
                    'date' => $day,
                    'kind' => 'holiday',
                    'blocking' => false,
                    'message' => __(':day is a holiday: :name.', ['day' => $dayLabel, 'name' => $holiday->displayName()]),
                ];
            }

            foreach ($userIds as $userId) {
                $name = (string) ($users[$userId] ?? '');

                foreach ($absences->filter(fn (Absence $absence) => $absence->user_id === $userId && $absence->covers($date)) as $absence) {
                    $blocking = $absence->blocksAssignment();

                    $conflicts[] = [
                        'user_id' => $userId,
                        'date' => $day,
                        'kind' => 'absence',
                        'blocking' => $blocking,
                        'message' => __($absence->half_day ? ':name: :absence (half day) on :day.' : ':name: :absence on :day.', [
                            'name' => $name,
                            'absence' => $absence->type->name,
                            'day' => $dayLabel,
                        ]).($blocking ? ' '.__('It blocks planning.') : ''),
                    ];
                }

                foreach ($assignments->filter(fn (WorkOrderAssignment $assignment) => $assignment->user_id === $userId && $assignment->date->isSameDay($date)) as $assignment) {
                    if ($workOrderId !== null && $assignment->work_order_id === $workOrderId) {
                        $conflicts[] = [
                            'user_id' => $userId,
                            'date' => $day,
                            'kind' => 'duplicate',
                            'blocking' => false,
                            'message' => __(':name is already on this job on :day.', ['name' => $name, 'day' => $dayLabel]),
                        ];

                        continue;
                    }

                    if ($this->hoursOverlap($startsAt, $endsAt, $assignment->startTime(), $assignment->endTime())) {
                        $conflicts[] = [
                            'user_id' => $userId,
                            'date' => $day,
                            'kind' => 'overlap',
                            'blocking' => false,
                            'message' => __(':name already has :code from :start to :end on :day.', [
                                'name' => $name,
                                'code' => $assignment->workOrder->code,
                                'start' => (string) $assignment->startTime(),
                                'end' => (string) $assignment->endTime(),
                                'day' => $dayLabel,
                            ]),
                        ];
                    }
                }
            }
        }

        return $conflicts;
    }

    /**
     * Both slots need start and end times to compare; touching ends (9–13 and 13–17) don't overlap.
     */
    private function hoursOverlap(?string $startsAt, ?string $endsAt, ?string $otherStartsAt, ?string $otherEndsAt): bool
    {
        if ($startsAt === null || $endsAt === null || $otherStartsAt === null || $otherEndsAt === null) {
            return false;
        }

        return substr($startsAt, 0, 5) < $otherEndsAt && $otherStartsAt < substr($endsAt, 0, 5);
    }

    /**
     * "mié 5 may": abbreviations without their dots, as the label sits inside a sentence.
     */
    private function dayLabel(CarbonImmutable $date): string
    {
        return str_replace('.', '', $date->settings(['locale' => app()->getLocale()])->isoFormat('ddd D MMM'));
    }
}
