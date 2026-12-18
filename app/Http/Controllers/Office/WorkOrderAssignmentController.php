<?php

namespace App\Http\Controllers\Office;

use App\Actions\Planning\AssignTechnicians;
use App\Actions\Planning\MoveAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\AssignTechniciansRequest;
use App\Http\Requests\Planning\MoveAssignmentRequest;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class WorkOrderAssignmentController extends Controller
{
    public function store(AssignTechniciansRequest $request, WorkOrder $workOrder, AssignTechnicians $assignTechnicians): RedirectResponse
    {
        $created = $assignTechnicians->handle(
            $workOrder,
            $request->userIds(),
            $request->dates(),
            $request->startsAt(),
            $request->endsAt(),
            $request->user(),
            $request->forceReason(),
        );

        $created > 0
            ? $this->toast(trans_choice('{1} One day planned.|[2,*] :count days planned.', $created, ['count' => $created]))
            : $this->toast(__('Nothing new to plan: those days were already planned.'), 'info');

        return back();
    }

    public function update(MoveAssignmentRequest $request, WorkOrderAssignment $assignment, MoveAssignment $moveAssignment): RedirectResponse
    {
        /** @var array{user_id: int, date: string, starts_at?: string|null, ends_at?: string|null} $data */
        $data = $request->safe()->only(['user_id', 'date', 'starts_at', 'ends_at']);

        $moveAssignment->handle($assignment, $data, $request->user(), $request->forceReason());

        $this->toast(__('Planning updated.'));

        return back();
    }

    public function destroy(WorkOrderAssignment $assignment): RedirectResponse
    {
        Gate::authorize('delete', $assignment);

        $assignment->delete();

        $this->toast(__('Technician removed from that day.'));

        return back();
    }
}
