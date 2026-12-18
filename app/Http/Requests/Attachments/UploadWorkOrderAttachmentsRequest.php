<?php

namespace App\Http\Requests\Attachments;

use App\Models\WorkOrder;

class UploadWorkOrderAttachmentsRequest extends UploadAttachmentsRequest
{
    public function authorize(): bool
    {
        /** @var WorkOrder $workOrder */
        $workOrder = $this->route('workOrder');

        return $this->user()->can('update', $workOrder);
    }
}
