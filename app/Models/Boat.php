<?php

namespace App\Models;

use Database\Factories\BoatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $client_id
 * @property string $name
 * @property string|null $model
 * @property string|null $registration
 * @property int|null $port_id
 * @property string|null $pontoon
 * @property string|null $berth
 * @property array{engine_oil_liters?: float|int|null, engine_oil_type?: string|null, filters?: list<array{name: string, reference?: string|null}>, materials?: string|null}|null $tech_sheet
 * @property string|null $notes
 * @property-read Client $client
 * @property-read Port|null $port
 */
#[Fillable(['client_id', 'name', 'model', 'registration', 'port_id', 'pontoon', 'berth', 'tech_sheet', 'notes'])]
class Boat extends Model
{
    /** @use HasFactory<BoatFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tech_sheet' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Port, $this>
     */
    public function port(): BelongsTo
    {
        return $this->belongsTo(Port::class);
    }
}
