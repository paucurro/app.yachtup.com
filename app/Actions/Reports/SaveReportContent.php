<?php

namespace App\Actions\Reports;

use App\Models\Report;
use App\Services\ReportAnswers;
use Illuminate\Support\Facades\DB;

class SaveReportContent
{
    public function __construct(private ReportAnswers $answers) {}

    /**
     * Save what the technician has written so far. The material lines are replaced by
     * the ones sent, in their order.
     *
     * @param  array<string, mixed>  $answers
     * @param  list<array{origin: string, work_order_material_id: int|null, quantity: float|int|string, description: string}>  $materials
     */
    public function handle(Report $report, array $answers, ?string $freeText, array $materials): Report
    {
        return DB::transaction(function () use ($report, $answers, $freeText, $materials) {
            $report->update([
                'answers' => $this->answers->clean($report->workOrder->type, $answers),
                'free_text' => $freeText === null ? null : (trim($freeText) ?: null),
            ]);

            $report->materials()->delete();

            $positions = [];

            foreach ($materials as $material) {
                $positions[$material['origin']] = ($positions[$material['origin']] ?? -1) + 1;

                $report->materials()->create([...$material, 'position' => $positions[$material['origin']]]);
            }

            return $report;
        });
    }
}
