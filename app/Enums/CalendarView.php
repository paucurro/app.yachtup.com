<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Spans the calendar can show. Rows are technicians, columns are days.
 */
enum CalendarView: string
{
    use HasOptions;

    case Day = 'day';
    case Week = 'week';
    case TwoWeeks = '2weeks';
    case Month = 'month';

    public function label(): string
    {
        return match ($this) {
            self::Day => __('Day'),
            self::Week => __('Week'),
            self::TwoWeeks => __('2 weeks'),
            self::Month => __('Month'),
        };
    }

    /**
     * First and last day shown around a date. Weeks start on Monday.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(CarbonImmutable $date): array
    {
        return match ($this) {
            self::Day => [$date->startOfDay(), $date->startOfDay()],
            self::Week => [$date->startOfWeek(CarbonInterface::MONDAY), $date->startOfWeek(CarbonInterface::MONDAY)->addDays(6)],
            self::TwoWeeks => [$date->startOfWeek(CarbonInterface::MONDAY), $date->startOfWeek(CarbonInterface::MONDAY)->addDays(13)],
            self::Month => [$date->startOfMonth(), $date->endOfMonth()->startOfDay()],
        };
    }

    /**
     * The date to jump to with the previous (-1) or next (+1) arrow.
     */
    public function shift(CarbonImmutable $date, int $direction): CarbonImmutable
    {
        return match ($this) {
            self::Day => $date->addDays($direction),
            self::Week => $date->addWeeks($direction),
            self::TwoWeeks => $date->addWeeks(2 * $direction),
            self::Month => $date->startOfMonth()->addMonths($direction),
        };
    }
}
