<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * The work report a technician fills in on the boat for one assignment.
 *
 * @property int $id
 * @property int $work_order_assignment_id
 * @property int $work_order_id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property ReportStatus $status
 * @property array<string, string|int|float|bool|null>|null $answers
 * @property string|null $free_text
 * @property CarbonImmutable|null $submitted_at
 * @property string|null $signature_path
 * @property string|null $signed_by
 * @property CarbonImmutable|null $signed_at
 * @property string|null $pdf_path
 * @property CarbonImmutable|null $reopened_at
 * @property int|null $reopened_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read WorkOrderAssignment $assignment
 * @property-read WorkOrder $workOrder
 * @property-read User $user
 * @property-read User|null $reopener
 * @property-read Collection<int, ReportTimeEntry> $timeEntries
 * @property-read Collection<int, ReportMaterial> $materials
 * @property-read Collection<int, ReportLog> $logs
 * @property-read Collection<int, Attachment> $attachments
 */
#[Fillable(['answers', 'free_text'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'borrador',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'status' => ReportStatus::class,
            'answers' => 'array',
            'submitted_at' => 'immutable_datetime',
            'signed_at' => 'immutable_datetime',
            'reopened_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<WorkOrderAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(WorkOrderAssignment::class, 'work_order_assignment_id');
    }

    /**
     * @return BelongsTo<WorkOrder, $this>
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reopener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    /**
     * @return HasMany<ReportTimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(ReportTimeEntry::class)->orderBy('started_at')->orderBy('id');
    }

    /**
     * @return HasMany<ReportMaterial, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(ReportMaterial::class)->orderBy('origin', 'desc')->orderBy('position');
    }

    /**
     * @return HasMany<ReportLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ReportLog::class)->latest('id');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest('id');
    }

    public function isDraft(): bool
    {
        return $this->status === ReportStatus::Draft;
    }

    public function isSigned(): bool
    {
        return $this->status === ReportStatus::Signed;
    }

    /**
     * The time slot still running, if any (there is never more than one).
     */
    public function openEntry(): ?ReportTimeEntry
    {
        return $this->timeEntries()->whereNull('ended_at')->first();
    }

    /**
     * A slot of this report that overlaps the given span (a running slot counts until now).
     */
    public function overlappingEntry(CarbonImmutable $from, CarbonImmutable $to, ?int $ignoreId = null): ?ReportTimeEntry
    {
        return $this->timeEntries()
            ->when($ignoreId, fn ($query, int $id) => $query->whereKeyNot($id))
            ->where('started_at', '<', $to)
            ->where(function ($query) use ($from) {
                $query->where('ended_at', '>', $from);

                // The running slot lasts until now.
                if (now()->gt($from)) {
                    $query->orWhereNull('ended_at');
                }
            })
            ->first();
    }

    /**
     * Record who did what and when.
     *
     * @param  array<string, mixed>  $details
     */
    public function log(string $action, ?User $user, array $details = []): ReportLog
    {
        return $this->logs()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'details' => $details === [] ? null : $details,
        ]);
    }
}
