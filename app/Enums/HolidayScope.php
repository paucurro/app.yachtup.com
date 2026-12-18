<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Who a public holiday applies to: all of Spain, the Balearic Islands, or one municipality.
 */
enum HolidayScope: string
{
    use HasOptions;

    case National = 'nacional';
    case Regional = 'autonomico';
    case Local = 'local';

    public function label(): string
    {
        return match ($this) {
            self::National => __('National'),
            self::Regional => __('Balearic Islands'),
            self::Local => __('Local'),
        };
    }
}
