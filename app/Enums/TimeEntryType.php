<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kinds of time slot in a report. Travel also records the vehicle and who drove.
 */
enum TimeEntryType: string
{
    use HasOptions;

    case Travel = 'desplazamiento';
    case ShoppingStop = 'parada_compra';
    case LunchStop = 'parada_comida';
    case OnSiteWork = 'trabajo_in_situ';

    public function label(): string
    {
        return match ($this) {
            self::Travel => __('Travel'),
            self::ShoppingStop => __('Shopping stop'),
            self::LunchStop => __('Lunch stop'),
            self::OnSiteWork => __('Work on site'),
        };
    }

    public function needsVehicle(): bool
    {
        return $this === self::Travel;
    }
}
