<?php

namespace App\Models;

use App\Enums\WorkOrderStatus;
use Carbon\CarbonImmutable;
use Database\Factories\WorkOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A job for a client's boat ("trabajo"). Planned per day with technicians; each
 * technician fills one report per day assigned.
 *
 * @property int $id
 * @property string $code
 * @property int $year
 * @property int $sequence
 * @property int $client_id
 * @property int $boat_id
 * @property int $work_order_type_id
 * @property string $title
 * @property string|null $description
 * @property WorkOrderStatus $status
 * @property string|null $invoice_number
 * @property CarbonImmutable|null $invoiced_on
 * @property string|null $invoiced_amount
 * @property CarbonImmutable|null $paid_on
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Client $client
 * @property-read Boat $boat
 * @property-read WorkOrderType $type
 * @property-read User|null $creator
 * @property-read Collection<int, WorkOrderAssignment> $assignments
 * @property-read Collection<int, WorkOrderMaterial> $materials
 * @property-read Collection<int, Attachment> $attachments
 * @property-read Collection<int, Report> $reports
 */
#[Fillable(['client_id', 'boat_id', 'work_order_type_id', 'title', 'description'])]
class WorkOrder extends Model
{
    /** @use HasFactory<WorkOrderFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pendiente',
    ];

    protected static function booted(): void
    {
        // Attachments are polymorphic (no foreign key): delete them one by one so their files go too.
        static::deleting(fn (WorkOrder $workOrder) => $workOrder->attachments()->get()->each->delete());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WorkOrderStatus::class,
            'invoiced_on' => 'immutable_date',
            'invoiced_amount' => 'decimal:2',
            'paid_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Boat, $this>
     */
    public function boat(): BelongsTo
    {
        return $this->belongsTo(Boat::class);
    }

    /**
     * @return BelongsTo<WorkOrderType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(WorkOrderType::class, 'work_order_type_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<WorkOrderStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(WorkOrderStatusChange::class)->latest('id');
    }

    /**
     * @return HasMany<WorkOrderAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(WorkOrderAssignment::class)->orderBy('date')->orderBy('starts_at');
    }

    /**
     * @return HasMany<WorkOrderMaterial, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(WorkOrderMaterial::class)->orderBy('position');
    }

    /**
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class)->orderBy('date')->orderBy('id');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest('id');
    }

    /**
     * Technicians can still be planned until the job is finished.
     */
    public function canBePlanned(): bool
    {
        return in_array($this->status, WorkOrderStatus::plannable(), true);
    }
}
