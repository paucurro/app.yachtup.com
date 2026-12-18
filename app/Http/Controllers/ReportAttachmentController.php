<?php

namespace App\Http\Controllers;

use App\Actions\Attachments\StoreAttachments;
use App\Http\Requests\Attachments\UploadReportAttachmentsRequest;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;

/**
 * Photos of the work, taken with the phone and shrunk to 1600 px before upload.
 */
class ReportAttachmentController extends Controller
{
    public function store(UploadReportAttachmentsRequest $request, Report $report, StoreAttachments $storeAttachments): RedirectResponse
    {
        $stored = $storeAttachments->handle($report, $request->uploadedFiles(), $request->user());

        $this->toast(trans_choice('{1} One file attached.|[2,*] :count files attached.', count($stored), ['count' => count($stored)]));

        return back();
    }
}
