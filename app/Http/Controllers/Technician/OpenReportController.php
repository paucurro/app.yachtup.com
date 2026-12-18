<?php

namespace App\Http\Controllers\Technician;

use App\Actions\Reports\OpenReport;
use App\Http\Controllers\Controller;
use App\Models\WorkOrderAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * "Start report" / "Continue report" on an assignment.
 */
class OpenReportController extends Controller
{
    public function __invoke(Request $request, WorkOrderAssignment $assignment, OpenReport $openReport): RedirectResponse
    {
        Gate::authorize('openReport', $assignment);

        $report = $openReport->handle($assignment, $request->user());

        return to_route('reports.show', $report);
    }
}
