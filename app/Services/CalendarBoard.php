<?php

namespace App\Services;

use App\Enums\CalendarView;
use App\Models\Absence;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriodImmutable;
use Illuminate\Support\Collection;

/**
 * The planning board: a row per active technician and a column per day, with their jobs,
 * absences and the public holidays. Shared by the calendar and the workshop screen.
 *
 * Who sees what: the office sees every absence type; anyone else (technicians, the
 * workshop screen) only sees "Absent" for other people, never the reason.
 *
 * @phpstan-type BoardAssignment array{id: int, work_order_id: int, code: string, title: string, boat: string, port: string|null, type: string, color: string, status: string, starts_at: string|null, ends_at: string|null}
 * @phpstan-type BoardAbsence array{id: int, label: string, color: string, half_day: bool}
 * @phpstan-type BoardDay array{date: string, is_weekend: bool, is_today: bool, holidays: list<string>}
 * @phpstan-type BoardRow array{user: array{id: int, name: string, color: string|null}, cells: array<string, array{assignments: list<BoardAssignment>, absences: list<BoardAbsence>}>}
 */
class CalendarBoard
{
    /**
     * @return array{period: array{view: string, date: string, from: string, to: string, prev: string, next: string, today: string}, days: list<BoardDay>, rows: list<BoardRow>}
     */
    public function build(CalendarView $view, CarbonImmutable $date, ?User $viewer): array
    {
        [$from, $to] = $view->range($date);
        $today = CarbonImmutable::today();

        $technicians = User::query()->technicians()->active()->orderBy('name')->get(['id', 'name', 'color']);
        $ids = $technicians->modelKeys();

        $assignments = WorkOrderAssignment::query()
            ->with(['workOrder:id,code,title,status,boat_id,work_order_type_id', 'workOrder.boat:id,name,port_id', 'workOrder.boat.port:id,name', 'workOrder.type:id,name,color'])
            ->whereIn('user_id', $ids)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')
            ->orderByRaw('starts_at is null, starts_at')
            ->get()
            ->groupBy(fn (WorkOrderAssignment $assignment) => $assignment->user_id.'|'.$assignment->date->toDateString());

        $absences = Absence::query()
            ->with('type')
            ->whereIn('user_id', $ids)
            ->overlapping($from, $to)
            ->get()
            ->groupBy('user_id');

        $holidays = Holiday::query()->between($from, $to)->orderBy('date')->get()
            ->groupBy(fn (Holiday $holiday) => $holiday->date->toDateString());

        $dates = array_map(
            fn (CarbonImmutable $day) => $day,
            iterator_to_array(CarbonPeriodImmutable::create($from, $to), false),
        );

        $days = array_map(fn (CarbonImmutable $day) => [
            'date' => $day->toDateString(),
            'is_weekend' => $day->isWeekend(),
            'is_today' => $day->isSameDay($today),
            'holidays' => array_values($holidays->get($day->toDateString(), collect())->map(fn (Holiday $holiday) => $holiday->displayName())->all()),
        ], $dates);

        $rows = [];

        foreach ($technicians as $technician) {
            $cells = [];

            foreach ($dates as $day) {
                $key = $day->toDateString();

                /** @var Collection<int, WorkOrderAssignment> $dayAssignments */
                $dayAssignments = $assignments->get($technician->id.'|'.$key, collect());

                /** @var Collection<int, Absence> $userAbsences */
                $userAbsences = $absences->get($technician->id, collect());

                $cells[$key] = [
                    'assignments' => array_values($dayAssignments->map(fn (WorkOrderAssignment $assignment) => $this->assignmentData($assignment))->all()),
                    'absences' => array_values($userAbsences
                        ->filter(fn (Absence $absence) => $absence->covers($day))
                        ->map(fn (Absence $absence) => $this->absenceData($absence, $viewer, $technician))
                        ->all()),
                ];
            }

            $rows[] = ['user' => ['id' => $technician->id, 'name' => $technician->name, 'color' => $technician->color], 'cells' => $cells];
        }

        if ($view === CalendarView::Day) {
            $rows = $this->sortByFirstStart($rows, $from->toDateString());
        }

        return [
            'period' => [
                'view' => $view->value,
                'date' => $date->toDateString(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'prev' => $view->shift($date, -1)->toDateString(),
                'next' => $view->shift($date, 1)->toDateString(),
                'today' => $today->toDateString(),
            ],
            'days' => $days,
            'rows' => $rows,
        ];
    }

    /**
     * Day view: whoever starts earliest goes first; people without a set time, then those
     * with nothing planned, go last. Ties keep the alphabetical order.
     *
     * @param  list<BoardRow>  $rows
     * @return list<BoardRow>
     */
    private function sortByFirstStart(array $rows, string $date): array
    {
        $rank = function (array $row) use ($date): string {
            $assignments = $row['cells'][$date]['assignments'];

            if ($assignments === []) {
                return '3';
            }

            $starts = array_filter(array_column($assignments, 'starts_at'));

            return $starts === [] ? '2' : '1'.min($starts);
        };

        $positions = array_flip(array_map(fn (array $row) => $row['user']['id'], $rows));

        usort($rows, fn (array $a, array $b) => [$rank($a), $positions[$a['user']['id']]] <=> [$rank($b), $positions[$b['user']['id']]]);

        return $rows;
    }

    /**
     * @return BoardAssignment
     */
    private function assignmentData(WorkOrderAssignment $assignment): array
    {
        $workOrder = $assignment->workOrder;

        return [
            'id' => $assignment->id,
            'work_order_id' => $workOrder->id,
            'code' => $workOrder->code,
            'title' => $workOrder->title,
            'boat' => $workOrder->boat->name,
            'port' => $workOrder->boat->port?->name,
            'type' => $workOrder->type->name,
            'color' => $workOrder->type->color,
            'status' => $workOrder->status->label(),
            'starts_at' => $assignment->startTime(),
            'ends_at' => $assignment->endTime(),
        ];
    }

    /**
     * @return BoardAbsence
     */
    private function absenceData(Absence $absence, ?User $viewer, User $technician): array
    {
        $detailed = $viewer !== null && ($viewer->role->canAccessOffice() || $viewer->id === $technician->id);

        return [
            'id' => $absence->id,
            'label' => $detailed ? $absence->type->name : __('Absent'),
            'color' => $detailed ? $absence->type->color : '#64748b',
            'half_day' => $absence->half_day,
        ];
    }
}
