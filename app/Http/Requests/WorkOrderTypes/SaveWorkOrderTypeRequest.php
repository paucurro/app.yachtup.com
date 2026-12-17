<?php

namespace App\Http\Requests\WorkOrderTypes;

use App\Enums\FieldType;
use App\Enums\WorkOrderTypeMode;
use App\Http\Requests\FormRequest;
use App\Models\WorkOrderType;
use Illuminate\Validation\Rule;

class SaveWorkOrderTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workOrderType = $this->route('workOrderType');

        return $workOrderType instanceof WorkOrderType
            ? $this->user()->can('update', $workOrderType)
            : $this->user()->can('create', WorkOrderType::class);
    }

    /**
     * Selector options are typed one per line: blank lines are dropped, and
     * fields that are not selectors carry no options at all.
     */
    protected function prepareForValidation(): void
    {
        $fields = $this->input('fields');

        if (! is_array($fields)) {
            return;
        }

        $this->merge(['fields' => array_map(function (mixed $field): mixed {
            if (! is_array($field)) {
                return $field;
            }

            $options = $field['options'] ?? null;
            unset($field['options']);

            if (($field['type'] ?? null) === FieldType::Select->value && is_array($options)) {
                $options = array_map(fn (mixed $option) => is_string($option) ? trim($option) : $option, $options);
                $field['options'] = array_values(array_filter($options, fn (mixed $option) => $option !== '' && $option !== null));
            }

            return $field;
        }, $fields)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(WorkOrderType::class)->ignore($this->route('workOrderType'))],
            'color' => ['required', 'hex_color'],
            'mode' => ['required', Rule::enum(WorkOrderTypeMode::class)],
            'active' => ['required', 'boolean'],
            'fields' => ['exclude_unless:mode,'.WorkOrderTypeMode::Fields->value, 'required', 'array', 'min:1', 'max:30'],
            'fields.*.key' => ['nullable', 'string', 'max:60'],
            'fields.*.label' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'fields.*.type' => ['required', Rule::enum(FieldType::class)],
            'fields.*.required' => ['required', 'boolean'],
            'fields.*.options' => ['required_if:fields.*.type,'.FieldType::Select->value, 'array', 'min:2', 'max:30'],
            'fields.*.options.*' => ['string', 'max:100', 'distinct:ignore_case'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fields.required' => __('Add at least one field, or choose free text.'),
            'fields.min' => __('Add at least one field, or choose free text.'),
            'fields.*.label.distinct' => __('Two fields have the same name.'),
            'fields.*.options.required_if' => __('A selector needs at least two options.'),
            'fields.*.options.min' => __('A selector needs at least two options.'),
            'fields.*.options.*.distinct' => __('An option is repeated.'),
        ];
    }
}
