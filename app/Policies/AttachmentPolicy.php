<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;
use App\Models\WorkOrder;

class AttachmentPolicy
{
    /**
     * The office sees every file. A technician sees the files of the jobs they are planned on.
     */
    public function view(User $user, Attachment $attachment): bool
    {
        if ($user->role->canAccessOffice()) {
            return true;
        }

        $attachable = $attachment->attachable;

        return $attachable instanceof WorkOrder
            && $attachable->assignments()->where('user_id', $user->id)->exists();
    }

    /**
     * Files of a job are removed by the office.
     */
    public function delete(User $user, Attachment $attachment): bool
    {
        return $user->role->canAccessOffice() && $attachment->attachable instanceof WorkOrder;
    }
}
