<?php

namespace App\Http\Requests\ClientImports;

use App\Http\Requests\FormRequest;
use App\Models\Client;
use App\Services\Factusol\ClientSpreadsheet;
use Illuminate\Validation\Validator;

class RunClientImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Client::class);
    }

    /**
     * Which column fills each client field. The code is needed to match clients.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = ['mapping' => ['required', 'array']];

        foreach (array_keys(ClientSpreadsheet::FIELDS) as $field) {
            $rules["mapping.{$field}"] = $field === 'factusol_code'
                ? ['required', 'integer', 'min:0']
                : ['nullable', 'integer', 'min:0'];
        }

        return $rules;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $columns = array_filter($this->mapping(), fn (int $column, string $field) => $field !== 'mobile', ARRAY_FILTER_USE_BOTH);

                if (count($columns) !== count(array_unique($columns))) {
                    $validator->errors()->add('mapping', __('Each column can only fill one field.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mapping.factusol_code.required' => __('Choose the column with the Factusol code.'),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function mapping(): array
    {
        $mapping = [];

        foreach ((array) $this->input('mapping', []) as $field => $column) {
            if (is_string($field) && array_key_exists($field, ClientSpreadsheet::FIELDS) && is_numeric($column)) {
                $mapping[$field] = (int) $column;
            }
        }

        return $mapping;
    }
}
