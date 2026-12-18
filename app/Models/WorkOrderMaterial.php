<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A material the office plans for a job.
 *
 * @property int $id
 * @property int $work_order_id
 * @property int $position
 * @property string $quantity
 * @property string $description
 * @property-read WorkOrder $workOrder
 */
#[Fillable(['position', 'quantity', 'description'])]
class WorkOrderMaterial extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<WorkOrder, $this>
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
