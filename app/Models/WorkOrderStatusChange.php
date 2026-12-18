<?php

namespace App\Models;

use App\Enums\WorkOrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a job's status history: who moved it, from where to where, and when.
 *
 * @property int $id
 * @property int $work_order_id
 * @property WorkOrderStatus|null $from_status
 * @property WorkOrderStatus $to_status
 * @property int|null $user_id
 * @property bool $automatic
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 */
#[Fillable(['from_status', 'to_status', 'user_id', 'automatic'])]
class WorkOrderStatusChange extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => WorkOrderStatus::class,
            'to_status' => WorkOrderStatus::class,
            'automatic' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
