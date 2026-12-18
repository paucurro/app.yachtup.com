<?php

namespace App\Http\Requests\Reports;

use App\Enums\MaterialOrigin;
use App\Services\ReportAnswers;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The autosave of the report: answers, free text and materials. Nothing is required
 * yet; that is checked when the report is sent.
 */
class SaveReportRequest extends ReportRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $report = $this->report();

        return [
            ...app(ReportAnswers::class)->rules($report->workOrder->type, enforceRequired: false),
            'free_text' => ['nullable', 'string', 'max:20000'],
            'materials' => ['array', 'max:'.(MaterialOrigin::MAX_LINES * 2)],
            'materials.*.origin' => ['required', Rule::enum(MaterialOrigin::class)],
            'materials.*.work_order_material_id' => [
                'nullable', 'required_if:materials.*.origin,previsto', 'integer', 'distinct',
                Rule::exists('work_order_materials', 'id')->where('work_order_id', $report->work_order_id),
            ],
            'materials.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'materials.*.description' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), ...app(ReportAnswers::class)->attributes($this->report()->workOrder->type)];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $counts = array_count_values(array_map(
                    fn (mixed $material) => is_array($material) ? (string) ($material['origin'] ?? '') : '',
                    (array) $this->input('materials', []),
                ));

                foreach (MaterialOrigin::cases() as $origin) {
                    if (($counts[$origin->value] ?? 0) > MaterialOrigin::MAX_LINES) {
                        $validator->errors()->add('materials', __('Up to :max materials of each kind.', ['max' => MaterialOrigin::MAX_LINES]));
                    }
                }
            },
        ];
    }

    /**
     * @return list<array{origin: string, work_order_material_id: int|null, quantity: float|int|string, description: string}>
     */
    public function materials(): array
    {
        /** @var list<array{origin: string, work_order_material_id?: int|null, quantity: float|int|string, description: string}> $materials */
        $materials = array_values($this->validated('materials', []));

        return array_map(fn (array $material) => [
            'origin' => $material['origin'],
            'work_order_material_id' => $material['origin'] === MaterialOrigin::Planned->value ? ($material['work_order_material_id'] ?? null) : null,
            'quantity' => $material['quantity'],
            'description' => trim($material['description']),
        ], $materials);
    }
}
