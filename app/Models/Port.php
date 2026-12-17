<?php

namespace App\Models;

use Database\Factories\PortFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $locality
 * @property string|null $notes
 */
#[Fillable(['name', 'locality', 'notes'])]
class Port extends Model
{
    /** @use HasFactory<PortFactory> */
    use HasFactory;
}
