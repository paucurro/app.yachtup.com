<?php

namespace App\Http\Requests\Planning;

use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriodImmutable;
use Closure;

class AssignTechniciansRequest extends PlanningRequest
{
    /**
     * Longest span planned in one go.
     */
    public const MAX_DAYS = 62;

    public function authorize(): bool
    {
        return $this->user()->can('plan', $this->workOrder());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1', 'max:20'],
            'user_ids.*' => $this->technicianRule(),
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:from',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $from = CarbonImmutable::createFromFormat('Y-m-d', (string) $this->input('from'));
                    $to = CarbonImmutable::createFromFormat('Y-m-d', (string) $value);

                    if ($from && $to && $from->diffInDays($to) >= self::MAX_DAYS) {
                        $fail(__('Plan at most :count days at a time.', ['count' => self::MAX_DAYS]));
                    }
                },
            ],
            'weekdays_only' => ['boolean'],
            ...$this->timeRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_ids.*.exists' => __('Choose an active technician.'),
        ];
    }

    /**
     * @return list<int>
     */
    public function userIds(): array
    {
        return array_values(array_unique(array_map('intval', (array) $this->input('user_ids', []))));
    }

    /**
     * Every day from "from" to "to", skipping Saturdays and Sundays when asked to.
     *
     * @return list<CarbonImmutable>
     */
    public function dates(): array
    {
        $period = CarbonPeriodImmutable::create(
            CarbonImmutable::parse($this->string('from')->toString()),
            CarbonImmutable::parse($this->string('to')->toString()),
        );

        $dates = [];

        foreach ($period as $day) {
            if (! $this->boolean('weekdays_only') || ! $day->isWeekend()) {
                $dates[] = $day;
            }
        }

        return $dates;
    }

    protected function workOrder(): WorkOrder
    {
        /** @var WorkOrder */
        return $this->route('workOrder');
    }
}
