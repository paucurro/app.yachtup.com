<?php

namespace App\Http\Requests\Absences;

use App\Enums\Role;
use App\Http\Requests\FormRequest;
use App\Models\Absence;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAbsenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $absence = $this->route('absence');

        return $absence instanceof Absence
            ? $this->user()->can('update', $absence)
            : $this->user()->can('create', Absence::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->boolean('half_day') && $this->filled('starts_on')) {
            $this->merge(['ends_on' => $this->input('starts_on')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', Role::Technician->value)->where('active', true),
            ],
            'absence_type_id' => ['required', 'integer', 'exists:absence_types,id'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'half_day' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Two absences of the same technician can't share a day.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $current = $this->route('absence');
                $currentId = $current instanceof Absence ? $current->id : null;

                $overlaps = Absence::query()
                    ->where('user_id', $this->integer('user_id'))
                    ->overlapping(
                        CarbonImmutable::parse($this->string('starts_on')->toString()),
                        CarbonImmutable::parse($this->string('ends_on')->toString()),
                    )
                    ->when($currentId, fn ($query, int $id) => $query->whereKeyNot($id))
                    ->exists();

                if ($overlaps) {
                    $validator->errors()->add('starts_on', __('The technician already has an absence on those days.'));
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
            'user_id.exists' => __('Choose an active technician.'),
        ];
    }
}
