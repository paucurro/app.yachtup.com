<?php

namespace App\Models;

use App\Enums\WorkOrderTypeMode;
use Carbon\CarbonImmutable;
use Database\Factories\WorkOrderTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A kind of job (engine service, gearbox change…) and the form its report uses.
 *
 * The key of a field never changes once created, so reports keep their answers
 * when a label is renamed.
 *
 * @property int $id
 * @property string $name
 * @property string $color
 * @property WorkOrderTypeMode $mode
 * @property list<array{key: string, label: string, type: string, required: bool, options?: list<string>}>|null $fields_schema
 * @property bool $active
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Fillable(['name', 'color', 'mode', 'fields_schema', 'active'])]
class WorkOrderType extends Model
{
    /** @use HasFactory<WorkOrderTypeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => WorkOrderTypeMode::class,
            'fields_schema' => 'array',
            'active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }
}
