<?php

namespace App\Http\Requests\Reports;

use App\Enums\TimeEntryType;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A slot button: closes the running slot at that moment and starts the new one.
 */
class StartTimeEntryRequest extends ReportRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TimeEntryType::class)],
            ...$this->vehicleRules(),
            ...$this->momentRules(),
        ];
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

                $report = $this->report();
                $moment = $this->moment();

                if (! $moment->isSameDay($report->date)) {
                    $validator->errors()->add('type', __('The buttons only work on the day of the report. Add the slots by hand.'));

                    return;
                }

                $open = $report->openEntry();

                if ($open && $moment->lt($open->started_at)) {
                    $validator->errors()->add('type', __('The running slot started later than that.'));

                    return;
                }

                // A press sent late (kept on the phone without coverage) can not land on a closed slot.
                $overlap = $report->overlappingEntry($moment, CarbonImmutable::now(), $open?->id);

                if ($overlap) {
                    $validator->errors()->add('type', __('It overlaps another slot (:type, :from–:to).', [
                        'type' => $overlap->type->label(),
                        'from' => $overlap->started_at->format('H:i'),
                        'to' => $overlap->ended_at?->format('H:i') ?? __('running'),
                    ]));
                }
            },
        ];
    }
}
