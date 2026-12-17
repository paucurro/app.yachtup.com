<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * How the technician fills in the report for a type of job.
 */
enum WorkOrderTypeMode: string
{
    use HasOptions;

    case Fields = 'campos';
    case FreeText = 'texto_libre';

    public function label(): string
    {
        return match ($this) {
            self::Fields => __('Form fields'),
            self::FreeText => __('Free text'),
        };
    }
}
