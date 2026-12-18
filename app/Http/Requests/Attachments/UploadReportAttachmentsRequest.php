<?php

namespace App\Http\Requests\Attachments;

use App\Models\Report;

class UploadReportAttachmentsRequest extends UploadAttachmentsRequest
{
    public function authorize(): bool
    {
        /** @var Report $report */
        $report = $this->route('report');

        return $this->user()->can('update', $report);
    }
}
