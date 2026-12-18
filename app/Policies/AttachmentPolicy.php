<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Report;
use App\Models\User;
use App\Models\WorkOrder;

class AttachmentPolicy
{
    /**
     * The office sees every file. A technician sees the files of the jobs they are
     * planned on and the photos of their own reports.
     */
    public function view(User $user, Attachment $attachment): bool
    {
        if ($user->role->canAccessOffice()) {
            return true;
        }

        $attachable = $attachment->attachable;

        return match (true) {
            $attachable instanceof WorkOrder => $attachable->assignments()->where('user_id', $user->id)->exists(),
            $attachable instanceof Report => $attachable->user_id === $user->id,
            default => false,
        };
    }

    /**
     * Files of a job are removed by the office; photos of a report, by whoever can still edit it.
     */
    public function delete(User $user, Attachment $attachment): bool
    {
        $attachable = $attachment->attachable;

        return match (true) {
            $attachable instanceof WorkOrder => $user->role->canAccessOffice(),
            $attachable instanceof Report => $user->can('update', $attachable),
            default => false,
        };
    }
}
