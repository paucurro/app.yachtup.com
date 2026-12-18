<?php

namespace App\Http\Requests\Holidays;

use App\Enums\HolidayScope;
use App\Http\Requests\FormRequest;
use App\Models\Holiday;
use Illuminate\Validation\Rule;

class SaveHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        $holiday = $this->route('holiday');

        return $holiday instanceof Holiday
            ? $this->user()->can('update', $holiday)
            : $this->user()->can('create', Holiday::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('scope') !== HolidayScope::Local->value) {
            $this->merge(['locality' => null]);
        }
    }

    /**
     * A local holiday needs its municipality. The same day can't be entered twice for the same place.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique(Holiday::class)
                    ->ignore($this->route('holiday'))
                    ->where(fn ($query) => $this->filled('locality')
                        ? $query->where('locality', $this->string('locality')->toString())
                        : $query->whereNull('locality')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'scope' => ['required', Rule::enum(HolidayScope::class)],
            'locality' => ['nullable', 'required_if:scope,local', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.unique' => __('There is already a holiday on that day.'),
            'locality.required_if' => __('Enter the municipality of a local holiday.'),
        ];
    }
}
