<?php

namespace App\Http\Requests\AbsenceTypes;

use App\Http\Requests\FormRequest;
use App\Models\AbsenceType;
use Illuminate\Validation\Rule;

class SaveAbsenceTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $absenceType = $this->route('absenceType');

        return $absenceType instanceof AbsenceType
            ? $this->user()->can('update', $absenceType)
            : $this->user()->can('create', AbsenceType::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(AbsenceType::class)->ignore($this->route('absenceType'))],
            'color' => ['required', 'hex_color'],
            'blocks_assignment' => ['required', 'boolean'],
        ];
    }
}
