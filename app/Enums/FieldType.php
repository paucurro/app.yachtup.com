<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kinds of field an admin can add to the report form of a job type.
 */
enum FieldType: string
{
    use HasOptions;

    case Text = 'texto';
    case Number = 'numero';
    case Select = 'selector';
    case Checkbox = 'casilla';

    public function label(): string
    {
        return match ($this) {
            self::Text => __('Text'),
            self::Number => __('Number'),
            self::Select => __('Selector'),
            self::Checkbox => __('Checkbox'),
        };
    }
}
