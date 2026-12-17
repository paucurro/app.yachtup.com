<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum VehicleType: string
{
    use HasOptions;

    case Van = 'furgoneta';
    case Car = 'coche';
    case Tender = 'embarcacion';

    public function label(): string
    {
        return match ($this) {
            self::Van => __('Van'),
            self::Car => __('Car'),
            self::Tender => __('Tender'),
        };
    }
}
