<?php

namespace App\Http\Controllers\Office;

use App\Enums\TimeEntryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hours\HoursReportRequest;
use App\Models\User;
use App\Services\HoursReport;
use App\Services\HoursSpreadsheet;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Hours worked from the reports, on screen and in Excel.
 */
class HoursReportController extends Controller
{
    public function index(HoursReportRequest $request, HoursReport $hours): Response
    {
        $from = $request->from();
        $to = $request->to();

        return Inertia::render('hours/Index', [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'user' => $request->userId() ? (string) $request->userId() : '',
                'group' => $request->groupBy(),
            ],
            'rows' => $hours->summary($from, $to, $request->userId(), $request->groupBy()),
            'types' => TimeEntryType::options(),
            'technicians' => fn () => array_values(User::query()->technicians()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name])
                ->all()),
        ]);
    }

    public function export(HoursReportRequest $request, HoursSpreadsheet $spreadsheet): BinaryFileResponse
    {
        $from = $request->from();
        $to = $request->to();

        $path = $spreadsheet->write($from, $to, $request->userId(), $request->groupBy());

        return response()
            ->download($path, "horas-{$from->toDateString()}-{$to->toDateString()}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }
}
