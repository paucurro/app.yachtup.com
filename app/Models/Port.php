<?php

namespace App\Models;

use Database\Factories\PortFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /**
     * @return HasMany<Boat, $this>
     */
    public function boats(): HasMany
    {
        return $this->hasMany(Boat::class)->orderBy('name');
    }
}
