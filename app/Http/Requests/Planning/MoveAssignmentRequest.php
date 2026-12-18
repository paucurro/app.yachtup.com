<?php

namespace App\Http\Requests\Planning;

use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/**
 * Change the technician, day or hours of one assignment (to reassign or postpone it).
 */
class MoveAssignmentRequest extends PlanningRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->assignment());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                ...$this->technicianRule(),
                Rule::unique('work_order_assignments')
                    ->ignore($this->assignment())
                    ->where('work_order_id', $this->assignment()->work_order_id)
                    ->where('date', (string) $this->input('date')),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
            ...$this->timeRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.exists' => __('Choose an active technician.'),
            'user_id.unique' => __('That technician is already on this job that day.'),
        ];
    }

    public function assignment(): WorkOrderAssignment
    {
        /** @var WorkOrderAssignment */
        return $this->route('assignment');
    }

    /**
     * @return list<int>
     */
    public function userIds(): array
    {
        return [$this->integer('user_id')];
    }

    /**
     * @return list<CarbonImmutable>
     */
    public function dates(): array
    {
        return [CarbonImmutable::parse($this->string('date')->toString())];
    }

    protected function workOrder(): WorkOrder
    {
        return $this->assignment()->workOrder;
    }

    protected function conflictKey(): string
    {
        return 'user_id';
    }

    protected function ignoredAssignmentId(): ?int
    {
        return $this->assignment()->id;
    }
}
