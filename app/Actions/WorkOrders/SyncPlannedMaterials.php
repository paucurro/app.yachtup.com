<?php

namespace App\Actions\WorkOrders;

use App\Models\WorkOrder;

class SyncPlannedMaterials
{
    /**
     * Save the planned materials as listed: rows keep their id (so reports keep the link),
     * new rows are added and missing ones removed.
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

        $workOrder->materials()->whereNotIn('id', $kept)->delete();
    }
}
