<?php

namespace App\Http\Requests\Vehicles;

use App\Enums\VehicleType;
use App\Http\Requests\FormRequest;
use App\Models\Vehicle;
use Illuminate\Validation\Rule;

class SaveVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle');

        return $vehicle instanceof Vehicle
            ? $this->user()->can('update', $vehicle)
            : $this->user()->can('create', Vehicle::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('plate'))) {
            $this->merge(['plate' => mb_strtoupper(trim($this->input('plate')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'plate' => ['required', 'string', 'max:20', Rule::unique(Vehicle::class)->ignore($this->route('vehicle'))],
            'type' => ['required', Rule::enum(VehicleType::class)],
        ];
    }
}
