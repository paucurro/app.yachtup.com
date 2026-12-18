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
            'invoice_number' => [Rule::requiredIf($this->movesTo(WorkOrderStatus::Invoiced)), 'nullable', 'string', 'max:50'],
            'invoiced_on' => [Rule::requiredIf($this->movesTo(WorkOrderStatus::Invoiced)), 'nullable', 'date', 'before_or_equal:today'],
            'invoiced_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'paid_on' => [
                Rule::requiredIf($this->movesTo(WorkOrderStatus::Paid)), 'nullable', 'date', 'before_or_equal:today',
                ...($this->workOrder()->invoiced_on ? ['after_or_equal:'.$this->workOrder()->invoiced_on->toDateString()] : []),
            ],
        ];
    }

    private function movesTo(WorkOrderStatus $status): bool
    {
        return $this->input('status') === $status->value;
    }

    /**
     * Invoice data when invoicing, payment date when collecting; nothing otherwise.
     * Going back keeps the data, so it is there if the job moves forward again.
     *
     * @return array<string, mixed>
     */
    public function billingAttributes(): array
    {
        return match ($this->newStatus()) {
            WorkOrderStatus::Invoiced => [
                'invoice_number' => trim($this->string('invoice_number')->toString()),
                'invoiced_on' => $this->date('invoiced_on'),
                'invoiced_amount' => $this->filled('invoiced_amount') ? $this->input('invoiced_amount') : null,
            ],
            WorkOrderStatus::Paid => ['paid_on' => $this->date('paid_on')],
            default => [],
        };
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
