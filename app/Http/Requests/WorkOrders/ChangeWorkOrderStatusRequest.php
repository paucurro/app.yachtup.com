<?php

namespace App\Http\Requests\WorkOrders;

use App\Enums\WorkOrderStatus;
use App\Http\Requests\FormRequest;
use App\Models\WorkOrder;
use Closure;
use Illuminate\Validation\Rule;

class ChangeWorkOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->workOrder());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::enum(WorkOrderStatus::class),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $to = WorkOrderStatus::tryFrom((string) $value);

                    if ($to && ! $this->workOrder()->status->isNextTo($to)) {
                        $fail(__('A job can only move one step forward or back.'));
                    }
                },
            ],
        ];
    }

    public function workOrder(): WorkOrder
    {
        /** @var WorkOrder */
        return $this->route('workOrder');
    }

    public function newStatus(): WorkOrderStatus
    {
        return WorkOrderStatus::from($this->string('status')->toString());
    }
}
