<?php

namespace App\Models;

use App\Enums\MaterialOrigin;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A material used in a report: a planned one of the job (confirmed) or a new one.
 *
 * @property int $id
 * @property int $report_id
 * @property int|null $work_order_material_id
 * @property MaterialOrigin $origin
 * @property string $quantity
 * @property string $description
 * @property int $position
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Report $report
 */
#[Fillable(['work_order_material_id', 'origin', 'quantity', 'description', 'position'])]
class ReportMaterial extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => MaterialOrigin::class,
            'quantity' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
