<?php

namespace App\Http\Requests\Reports;

use App\Http\Requests\FormRequest;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use Carbon\CarbonImmutable;

/**
 * Changes to a report the user can still edit. Answers JSON, so the report page
 * (and later its offline queue) works from its own copy.
 */
abstract class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->report());
    }

    public function report(): Report
    {
        $report = $this->route('report');

        if ($report instanceof Report) {
            return $report;
        }

        $entry = $this->route('timeEntry');

        return $entry instanceof ReportTimeEntry ? $entry->report : abort(404);
    }

    /**
     * The moment the technician pressed the button: sent by the phone (it may have been
     * offline) or now. Never later than now.
     */
    public function moment(): CarbonImmutable
    {
        $now = CarbonImmutable::now();

        if (! $this->filled('at')) {
            return $now->startOfMinute();
        }

        $at = CarbonImmutable::parse($this->string('at')->toString())->setTimezone(config('app.timezone'));

        return ($at->gt($now) ? $now : $at)->startOfMinute();
    }

    /**
     * @return array<string, mixed>
     */
    protected function momentRules(): array
    {
        return ['at' => ['nullable', 'date']];
    }

    /**
     * Rules for the vehicle and driver of a travel slot.
     *
     * @return array<string, mixed>
     */
    protected function vehicleRules(): array
    {
        return [
            'vehicle_id' => ['nullable', 'required_if:type,desplazamiento', 'integer', 'exists:vehicles,id'],
            'is_driver' => ['nullable', 'required_if:type,desplazamiento', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vehicle_id.required_if' => __('Choose the vehicle of the travel.'),
            'is_driver.required_if' => __('Say whether you drive.'),
        ];
    }
}
