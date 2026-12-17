<?php

namespace App\Http\Requests\Boats;

use App\Http\Requests\FormRequest;
use App\Models\Boat;

class SaveBoatRequest extends FormRequest
{
    public function authorize(): bool
    {
        $boat = $this->route('boat');

        return $boat instanceof Boat
            ? $this->user()->can('update', $boat)
            : $this->user()->can('create', Boat::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'registration' => ['nullable', 'string', 'max:50'],
            'port_id' => ['nullable', 'integer', 'exists:ports,id'],
            'pontoon' => ['nullable', 'string', 'max:50'],
            'berth' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'tech_sheet' => ['nullable', 'array'],
            'tech_sheet.engine_oil_liters' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'tech_sheet.engine_oil_type' => ['nullable', 'string', 'max:100'],
            'tech_sheet.filters' => ['nullable', 'array', 'max:30'],
            'tech_sheet.filters.*.name' => ['required', 'string', 'max:100'],
            'tech_sheet.filters.*.reference' => ['nullable', 'string', 'max:100'],
            'tech_sheet.materials' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * The technical sheet is stored only when something was filled in.
     *
     * @return array<string, mixed>
     */
    public function boatData(): array
    {
        $data = $this->validated();

        /** @var array<string, mixed> $sheet */
        $sheet = $data['tech_sheet'] ?? [];
        $sheet = array_filter($sheet, fn ($value) => $value !== null && $value !== '' && $value !== []);

        if (isset($sheet['engine_oil_liters']) && is_numeric($sheet['engine_oil_liters'])) {
            $sheet['engine_oil_liters'] = (float) $sheet['engine_oil_liters'];
        }

        $data['tech_sheet'] = $sheet === [] ? null : $sheet;

        return $data;
    }
}
