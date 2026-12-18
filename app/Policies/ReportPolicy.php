<?php

namespace App\Policies;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * The office sees every report; a technician only their own.
     */
    public function view(User $user, Report $report): bool
    {
        return $user->role->canAccessOffice() || $report->user_id === $user->id;
    }

    /**
     * The technician writes their report while it is a draft. The office can also
     * correct it (hours, materials…) until the client signs it.
     */
    public function update(User $user, Report $report): bool
    {
        if ($user->role->canAccessOffice()) {
            return ! $report->isSigned();
        }

        return $report->user_id === $user->id && $report->isDraft();
    }

    public function submit(User $user, Report $report): bool
    {
        return $report->user_id === $user->id && $report->isDraft();
    }

    /**
     * The client signs on the technician's phone, right after the job or later.
     */
    public function sign(User $user, Report $report): bool
    {
        return $report->user_id === $user->id && ! $report->isSigned();
    }

    /**
     * A sent or signed report goes back to draft only from the office.
     */
    public function reopen(User $user, Report $report): bool
    {
        return $user->role->canAccessOffice() && $report->status !== ReportStatus::Draft;
    }
}
