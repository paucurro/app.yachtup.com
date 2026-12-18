<?php

namespace App\Models;

use App\Enums\HolidayScope;
use Carbon\CarbonImmutable;
use Database\Factories\HolidayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A public holiday. Shown on the calendar; planning on one warns but is allowed.
 *
 * @property int $id
 * @property CarbonImmutable $date
 * @property string $name
 * @property HolidayScope $scope
 * @property string|null $locality
 */
#[Fillable(['date', 'name', 'scope', 'locality'])]
class Holiday extends Model
{
    /** @use HasFactory<HolidayFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'scope' => HolidayScope::class,
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function between(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->whereBetween('date', [$from->toDateString(), $to->toDateString()]);
    }

    /**
     * "Sant Sebastià (Palma)" for a local holiday, the plain name otherwise.
     */
    public function displayName(): string
    {
        return $this->locality ? "{$this->name} ({$this->locality})" : $this->name;
    }
}
