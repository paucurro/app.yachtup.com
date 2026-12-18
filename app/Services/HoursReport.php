<?php

namespace App\Services;

use App\Enums\TimeEntryType;
use App\Models\ReportTimeEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * Hours of the reports in a period, by technician or by job, and every slot for the
 * Excel. Slots still running are left out until they are closed.
 */
class HoursReport
{
    /**
     * @return list<array{key: int, name: string, detail: string|null, minutes: array<string, int>, total: int, days: int, reports: int}>
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to, ?int $userId, string $groupBy): array
    {
        $byJob = $groupBy === 'job';
        $groupColumn = $byJob ? 'reports.work_order_id' : 'reports.user_id';

        $rows = $this->closedEntries($from, $to, $userId)
            ->toBase()
            ->select([
                DB::raw("{$groupColumn} as group_key"),
                'report_time_entries.type',
                DB::raw('sum(timestampdiff(minute, report_time_entries.started_at, report_time_entries.ended_at)) as minutes'),
            ])
            ->groupBy($groupColumn, 'report_time_entries.type')
            ->get();

        $counts = $this->closedEntries($from, $to, $userId)
            ->toBase()
            ->select([
                DB::raw("{$groupColumn} as group_key"),
                DB::raw('count(distinct reports.date) as days'),
                DB::raw('count(distinct reports.id) as reports'),
            ])
            ->groupBy($groupColumn)
            ->get()
            ->keyBy('group_key');

        $labels = $byJob
            ? DB::table('work_orders')
                ->join('clients', 'clients.id', '=', 'work_orders.client_id')
                ->join('boats', 'boats.id', '=', 'work_orders.boat_id')
                ->whereIn('work_orders.id', $rows->pluck('group_key')->unique())
                ->get(['work_orders.id', 'work_orders.code', 'work_orders.title', 'clients.name as client', 'boats.name as boat'])
                ->mapWithKeys(fn (object $job) => [$job->id => ["{$job->code} · {$job->title}", "{$job->client} · {$job->boat}"]])
            : DB::table('users')
                ->whereIn('id', $rows->pluck('group_key')->unique())
                ->pluck('name', 'id')
                ->map(fn (string $name) => [$name, null]);

        $summary = [];

        foreach ($rows as $row) {
            $key = (int) $row->group_key;
            $summary[$key] ??= [
                'key' => $key,
                'name' => (string) ($labels[$key][0] ?? '—'),
                'detail' => $labels[$key][1] ?? null,
                'minutes' => array_fill_keys(array_column(TimeEntryType::cases(), 'value'), 0),
                'total' => 0,
                'days' => (int) ($counts[$key]->days ?? 0),
                'reports' => (int) ($counts[$key]->reports ?? 0),
            ];
            $summary[$key]['minutes'][$row->type] = (int) $row->minutes;
            $summary[$key]['total'] += (int) $row->minutes;
        }

        $summary = array_values($summary);
        usort($summary, fn (array $a, array $b) => strnatcasecmp($a['name'], $b['name']));

        return $summary;
    }

    /**
     * Every closed slot of the period, oldest first, loaded a few at a time.
     *
     * @return LazyCollection<int, ReportTimeEntry>
     */
    public function entries(CarbonImmutable $from, CarbonImmutable $to, ?int $userId): LazyCollection
    {
        return $this->closedEntries($from, $to, $userId)
            ->select('report_time_entries.*')
            ->with(['vehicle:id,name,plate', 'report.user:id,name', 'report.workOrder.client:id,name', 'report.workOrder.boat:id,name'])
            ->orderBy('reports.date')
            ->orderBy('reports.user_id')
            ->orderBy('report_time_entries.started_at')
            ->orderBy('report_time_entries.id')
            ->lazy(500);
    }

    /**
     * @return Builder<ReportTimeEntry>
     */
    private function closedEntries(CarbonImmutable $from, CarbonImmutable $to, ?int $userId): Builder
    {
        return ReportTimeEntry::query()
            ->join('reports', 'reports.id', '=', 'report_time_entries.report_id')
            ->whereBetween('reports.date', [$from->toDateString(), $to->toDateString()])
            ->whereNotNull('report_time_entries.ended_at')
            ->when($userId, fn (Builder $query, int $id) => $query->where('reports.user_id', $id));
    }
}
