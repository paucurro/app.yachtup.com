<?php

namespace App\Http\Controllers;

use App\Http\Resources\MyAssignmentResource;
use App\Services\MyJobs;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Home page. Technicians see their jobs of the day first.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, MyJobs $myJobs): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'todayJobs' => $user->role->isTechnician()
                ? MyAssignmentResource::collection($myJobs->today($user))
                : null,
        ]);
    }
}
