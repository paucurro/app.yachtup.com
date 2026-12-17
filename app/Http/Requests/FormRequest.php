<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest as BaseFormRequest;
use Illuminate\Support\Str;

/**
 * Base request: field names in validation messages come from lang/{locale}/fields.php,
 * so "locality" reads "localidad" / "Ort". Nested keys (contacts.*.name) use their last segment.
 */
abstract class FormRequest extends BaseFormRequest
{
    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (array_keys($this->rules()) as $key) {
            $label = __('fields.'.Str::afterLast($key, '.'));

            if (is_string($label) && trans()->has('fields.'.Str::afterLast($key, '.'))) {
                $attributes[$key] = $label;
            }
        }

        return $attributes;
    }
}
