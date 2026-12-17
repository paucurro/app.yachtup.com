<?php

namespace App\Models;

use Database\Factories\AbsenceTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $color
 * @property bool $blocks_assignment
 */
#[Fillable(['name', 'color', 'blocks_assignment'])]
class AbsenceType extends Model
{
    /** @use HasFactory<AbsenceTypeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'blocks_assignment' => 'boolean',
        ];
    }
}
