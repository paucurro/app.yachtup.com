<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a material line of a report comes from.
 */
enum MaterialOrigin: string
{
    use HasOptions;

    case Planned = 'previsto';
    case New = 'nuevo';

    /**
     * Most lines a report can have of each origin.
     */
    public const MAX_LINES = 10;

    public function label(): string
    {
        return match ($this) {
            self::Planned => __('Planned material'),
            self::New => __('New material'),
        };
    }
}
