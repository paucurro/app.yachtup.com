<?php

namespace App\Http\Requests\Ports;

use App\Http\Requests\FormRequest;
use App\Models\Port;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class SavePortRequest extends FormRequest
{
    public function authorize(): bool
    {
        $port = $this->route('port');

        return $port instanceof Port
            ? $this->user()->can('update', $port)
            : $this->user()->can('create', Port::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Port::class)->ignore($this->route('port'))],
            'locality' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
