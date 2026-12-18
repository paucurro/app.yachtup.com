<?php

namespace App\Http\Requests\Reports;

/**
 * "Send to the office" without the client's signature.
 */
class SubmitReportRequest extends CompleteReportRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submit', $this->report());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->completenessRules();
    }
}
