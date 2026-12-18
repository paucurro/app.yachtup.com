<?php

namespace App\Http\Requests\Reports;

use App\Enums\TimeEntryType;
use App\Models\ReportTimeEntry;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A slot added by hand or corrected afterwards. It starts on the day of the report,
 * does not end in the future and does not overlap another slot.
 */
class SaveTimeEntryRequest extends ReportRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TimeEntryType::class)],
            'started_at' => ['required', 'date_format:Y-m-d\TH:i'],
            // Only the running slot may stay without end.
            'ended_at' => [$this->isRunningEntry() ? 'nullable' : 'required', 'date_format:Y-m-d\TH:i', 'after:started_at'],
            ...$this->vehicleRules(),
        ];
    }

    public function entry(): ?ReportTimeEntry
    {
        $entry = $this->route('timeEntry');

        return $entry instanceof ReportTimeEntry ? $entry : null;
    }

    private function isRunningEntry(): bool
    {
        $entry = $this->entry();

        return $entry !== null && $entry->ended_at === null;
    }

    public function startedAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d\TH:i', $this->string('started_at')->toString()) ?: CarbonImmutable::now();
    }

    public function endedAt(): ?CarbonImmutable
    {
        return $this->filled('ended_at')
            ? (CarbonImmutable::createFromFormat('Y-m-d\TH:i', $this->string('ended_at')->toString()) ?: null)
            : null;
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
                $start = $this->startedAt();
                $end = $this->endedAt();

                if (! $start->isSameDay($report->date)) {
                    $validator->errors()->add('started_at', __('The slot must start on the day of the report.'));

                    return;
                }

                if (($end ?? $start)->gt(CarbonImmutable::now()->endOfMinute())) {
                    $validator->errors()->add($end ? 'ended_at' : 'started_at', __('The slot can not end in the future.'));

                    return;
                }

                $overlap = $report->overlappingEntry($start, $end ?? CarbonImmutable::now(), $this->entry()?->id);

                if ($overlap) {
                    $validator->errors()->add('started_at', __('It overlaps another slot (:type, :from–:to).', [
                        'type' => $overlap->type->label(),
                        'from' => $overlap->started_at->format('H:i'),
                        'to' => $overlap->ended_at?->format('H:i') ?? __('running'),
                    ]));
                }
            },
        ];
    }

    /**
     * @return array{type: string, started_at: CarbonImmutable, ended_at: CarbonImmutable|null, vehicle_id: int|null, is_driver: bool|null}
     */
    public function attributesForEntry(): array
    {
        $isTravel = $this->string('type')->toString() === TimeEntryType::Travel->value;

        return [
            'type' => $this->string('type')->toString(),
            'started_at' => $this->startedAt(),
            'ended_at' => $this->endedAt(),
            'vehicle_id' => $isTravel ? $this->integer('vehicle_id') : null,
            'is_driver' => $isTravel ? $this->boolean('is_driver') : null,
        ];
    }
}
