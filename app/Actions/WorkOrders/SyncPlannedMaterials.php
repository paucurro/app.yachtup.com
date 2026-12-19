<?php

namespace App\Actions\WorkOrders;

use App\Enums\MaterialOrigin;
use App\Models\ReportMaterial;
use App\Models\WorkOrder;

class SyncPlannedMaterials
{
    /**
     * Save the planned materials as listed: rows keep their id (so reports keep the link),
     * new rows are added and missing ones removed. A removed row that a report used stays
     * in that report as a new material.
     *
     * @param  list<array{id?: int|null, quantity: float|int|string, description: string}>  $materials
     */
    public function handle(WorkOrder $workOrder, array $materials): void
    {
        $kept = [];

        foreach ($materials as $position => $material) {
            $attributes = [
                'position' => $position,
                'quantity' => $material['quantity'],
                'description' => trim($material['description']),
            ];

            $existing = isset($material['id']) ? $workOrder->materials()->find($material['id']) : null;

            $kept[] = $existing
                ? tap($existing)->update($attributes)->id
                : $workOrder->materials()->create($attributes)->id;
        }

        $removed = $workOrder->materials()->whereNotIn('id', $kept)->pluck('id');

        // Reports that already used a removed material keep it, as a material of their own.
        ReportMaterial::query()
            ->whereIn('work_order_material_id', $removed)
            ->update(['origin' => MaterialOrigin::New->value, 'work_order_material_id' => null]);

        $workOrder->materials()->whereKey($removed)->delete();
    }
}
