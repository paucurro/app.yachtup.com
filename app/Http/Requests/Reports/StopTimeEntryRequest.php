<?php

namespace App\Http\Requests\Reports;

use Illuminate\Validation\Validator;

/**
 * "Stop": closes the running slot without starting another.
 */
class StopTimeEntryRequest extends ReportRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->momentRules();
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $open = $this->report()->openEntry();

                if (! $open) {
                    $validator->errors()->add('at', __('No slot is running.'));
                } elseif ($this->moment()->lt($open->started_at)) {
                    $validator->errors()->add('at', __('The running slot started later than that.'));
                }
            },
        ];
    }
}
