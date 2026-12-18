<?php

namespace App\Http\Controllers;

use App\Actions\Reports\TrackTime;
use App\Enums\TimeEntryType;
use App\Http\Requests\Reports\SaveTimeEntryRequest;
use App\Http\Requests\Reports\StartTimeEntryRequest;
use App\Http\Requests\Reports\StopTimeEntryRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Time slots of a report. Each answer is the whole report, as the page shows it.
 */
class ReportTimeEntryController extends Controller
{
    public function start(StartTimeEntryRequest $request, Report $report, TrackTime $trackTime): ReportResource
    {
        $trackTime->start(
            $report,
            $request->enum('type', TimeEntryType::class) ?? TimeEntryType::OnSiteWork,
            $request->moment(),
            $request->filled('vehicle_id') ? $request->integer('vehicle_id') : null,
            $request->filled('is_driver') ? $request->boolean('is_driver') : null,
        );

        return ReportResource::forPage($report);
    }

    public function stop(StopTimeEntryRequest $request, Report $report, TrackTime $trackTime): ReportResource
    {
        $trackTime->stop($report, $request->moment());

        return ReportResource::forPage($report);
    }

    public function store(SaveTimeEntryRequest $request, Report $report, TrackTime $trackTime): ReportResource
    {
        $trackTime->add($report, $request->attributesForEntry(), $request->user());

        return ReportResource::forPage($report);
    }

    public function update(SaveTimeEntryRequest $request, ReportTimeEntry $timeEntry, TrackTime $trackTime): ReportResource
    {
        $trackTime->correct($timeEntry, $request->attributesForEntry(), $request->user());

        return ReportResource::forPage($timeEntry->report);
    }

    public function destroy(Request $request, ReportTimeEntry $timeEntry, TrackTime $trackTime): ReportResource
    {
        Gate::authorize('update', $timeEntry->report);

        $trackTime->delete($timeEntry, $request->user());

        return ReportResource::forPage($timeEntry->report);
    }
}
