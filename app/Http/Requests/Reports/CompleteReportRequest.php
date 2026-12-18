<?php

namespace App\Http\Requests\Reports;

use App\Enums\WorkOrderTypeMode;
use App\Http\Requests\FormRequest;
use App\Models\Report;
use App\Services\ReportAnswers;
use Illuminate\Validation\Validator;

/**
 * Checks done when a report leaves the draft (sent or signed): the required fields of
 * the form, the text when the job type is free text, and finished time slots.
 * They are checked against what is saved, not against the request.
 */
abstract class CompleteReportRequest extends FormRequest
{
    public function report(): Report
    {
        /** @var Report */
        return $this->route('report');
    }

    /**
     * @return array<string, mixed>
     */
    protected function completenessRules(): array
    {
        $report = $this->report();

        if (! $report->isDraft()) {
            return [];
        }

        $type = $report->workOrder->type;

        return [
            ...app(ReportAnswers::class)->rules($type, enforceRequired: true),
            'free_text' => [$type->mode === WorkOrderTypeMode::FreeText ? 'required' : 'nullable', 'string'],
        ];
    }

    /**
     * The saved report, plus whatever the request itself sends (signature, email…).
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        $report = $this->report();

        return [
            ...parent::validationData(),
            'answers' => $report->answers ?? [],
            'free_text' => $report->free_text,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            ...app(ReportAnswers::class)->attributes($this->report()->workOrder->type),
            'free_text' => __('description of the work'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $report = $this->report();

                if (! $report->isDraft()) {
                    return;
                }

                if (! $report->timeEntries()->exists()) {
                    $validator->errors()->add('time_entries', __('Add at least one time slot.'));
                } elseif ($report->openEntry()) {
                    $validator->errors()->add('time_entries', __('Stop the running slot first.'));
                }
            },
        ];
    }
}
