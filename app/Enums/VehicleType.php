<?php

namespace App\Enums;

enum VehicleType: string
{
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
