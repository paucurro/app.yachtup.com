<?php

namespace App\Http\Controllers\Office;

use App\Actions\Attachments\StoreAttachments;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attachments\UploadWorkOrderAttachmentsRequest;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;

class WorkOrderAttachmentController extends Controller
{
    public function store(UploadWorkOrderAttachmentsRequest $request, WorkOrder $workOrder, StoreAttachments $storeAttachments): RedirectResponse
    {
        $stored = $storeAttachments->handle($workOrder, $request->uploadedFiles(), $request->user());

        $this->toast(trans_choice('{1} One file attached.|[2,*] :count files attached.', count($stored), ['count' => count($stored)]));

        return back();
    }
}
