<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Life of a job, in order. The office moves it one step forward or back;
 * pending → planned and planned → in progress also happen on their own.
 */
enum WorkOrderStatus: string
{
    use HasOptions;

    case Pending = 'pendiente';
    case Planned = 'planificado';
    case InProgress = 'en_curso';
    case Finished = 'terminado';
    case Invoiced = 'facturado';
    case Paid = 'cobrado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Planned => __('Planned'),
            self::InProgress => __('In progress'),
            self::Finished => __('Finished'),
            self::Invoiced => __('Invoiced'),
            self::Paid => __('Paid'),
        };
    }

    /**
     * Badge colour; the label is always shown next to it.
     *
     * @return 'neutral'|'info'|'success'|'warning'|'danger'
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Planned, self::InProgress => 'info',
            self::Finished, self::Invoiced => 'neutral',
            self::Paid => 'success',
        };
    }

    /**
     * Statuses in which technicians can still be planned.
     *
     * @return list<self>
     */
    public static function plannable(): array
    {
        return [self::Pending, self::Planned, self::InProgress];
    }

    public function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    public function next(): ?self
    {
        return self::cases()[$this->position() + 1] ?? null;
    }

    public function previous(): ?self
    {
        return self::cases()[$this->position() - 1] ?? null;
    }

    public function isNextTo(self $other): bool
    {
        return abs($this->position() - $other->position()) === 1;
    }
}
