<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Http\Resources\MyAssignmentResource;
use App\Models\WorkOrderAssignment;
use App\Services\MyJobs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "My jobs": what the technician has today, what comes next and the reports left to finish.
 */
class MyJobController extends Controller
{
    public function index(Request $request, MyJobs $myJobs): Response
    {
        $groups = $myJobs->for($request->user());

        return Inertia::render('my-jobs/Index', [
            'today' => MyAssignmentResource::collection($groups['today']),
            'upcoming' => MyAssignmentResource::collection($groups['upcoming']),
            'pending' => MyAssignmentResource::collection($groups['pending']),
            'upcomingDays' => MyJobs::UPCOMING_DAYS,
        ]);
    }

    public function show(Request $request, WorkOrderAssignment $assignment): Response
    {
        Gate::authorize('view', $assignment);

        $assignment->load([
            'workOrder.boat.port', 'workOrder.type', 'workOrder.client:id,name',
            'workOrder.materials', 'workOrder.attachments.uploader:id,name',
            'report:id,work_order_assignment_id,status',
        ]);

        // Who else goes to the same job that day.
        $teammates = WorkOrderAssignment::query()
            ->where('work_order_id', $assignment->work_order_id)
            ->whereDate('date', $assignment->date)
            ->whereKeyNot($assignment->id)
            ->with('user:id,name')
            ->get()
            ->map(fn (WorkOrderAssignment $other) => $other->user->name)
            ->sort()
            ->values()
            ->all();

        return Inertia::render('my-jobs/Show', [
            'assignment' => MyAssignmentResource::make($assignment),
            'teammates' => $teammates,
        ]);
    }
}
