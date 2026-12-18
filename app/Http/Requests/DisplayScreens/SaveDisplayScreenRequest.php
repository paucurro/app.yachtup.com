<?php

namespace App\Http\Requests\DisplayScreens;

use App\Enums\CalendarView;
use App\Http\Requests\FormRequest;
use App\Models\DisplayScreen;
use Illuminate\Validation\Rule;

class SaveDisplayScreenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $screen = $this->route('displayScreen');

        return $screen instanceof DisplayScreen
            ? $this->user()->can('update', $screen)
            : $this->user()->can('create', DisplayScreen::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'default_view' => ['required', Rule::enum(CalendarView::class)],
            'idle_seconds' => ['required', 'integer', 'min:15', 'max:3600'],
            'active' => ['boolean'],
        ];
    }
}
