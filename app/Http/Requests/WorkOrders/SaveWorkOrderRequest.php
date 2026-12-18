<?php

namespace App\Http\Requests\WorkOrders;

use App\Http\Requests\FormRequest;
use App\Models\WorkOrder;
use Illuminate\Validation\Rule;

class SaveWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workOrder = $this->route('workOrder');

        return $workOrder instanceof WorkOrder
            ? $this->user()->can('update', $workOrder)
            : $this->user()->can('create', WorkOrder::class);
    }

    /**
     * The boat must belong to the chosen client. Inactive job types can't be picked,
     * except the one a job already has.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $workOrder = $this->route('workOrder');
        $currentTypeId = $workOrder instanceof WorkOrder ? $workOrder->work_order_type_id : null;

        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'boat_id' => [
                'required',
                'integer',
                Rule::exists('boats', 'id')->where('client_id', $this->integer('client_id')),
            ],
            'work_order_type_id' => [
                'required',
                'integer',
                Rule::exists('work_order_types', 'id')->where(fn ($query) => $query
                    ->where('active', true)
                    ->when($currentTypeId, fn ($query, int $id) => $query->orWhere('id', $id))),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'materials' => ['array', 'max:10'],
            'materials.*.id' => ['nullable', 'integer'],
            'materials.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'materials.*.description' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'boat_id.exists' => __('The boat does not belong to the selected client.'),
            'materials.max' => __('Up to :max planned materials.', ['max' => 10]),
        ];
    }
}
