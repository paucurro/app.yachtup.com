<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a report's history.
 *
 * @property int $id
 * @property int $report_id
 * @property int|null $user_id
 * @property string $action
 * @property array<string, mixed>|null $details
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'action', 'details'])]
class ReportLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Text for people, e.g. "Hours corrected".
     */
    public function label(): string
    {
        return match ($this->action) {
            'opened' => __('Report started'),
            'entry_added' => __('Time slot added by hand'),
            'entry_corrected' => __('Hours corrected'),
            'entry_deleted' => __('Time slot deleted'),
            'submitted' => __('Report sent'),
            'signed' => __('Report signed'),
            'emailed' => __('Report emailed to the client'),
            'reopened' => __('Report reopened'),
            default => $this->action,
        };
    }
}
