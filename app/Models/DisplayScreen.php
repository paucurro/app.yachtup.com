<?php

namespace App\Models;

use App\Enums\CalendarView;
use Carbon\CarbonImmutable;
use Database\Factories\DisplayScreenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A screen that shows the calendar without logging in, through a secret link.
 * Changing the token or deactivating the screen cuts off the old link at once.
 *
 * @property int $id
 * @property string $name
 * @property string $token
 * @property CalendarView $default_view
 * @property int $idle_seconds
 * @property bool $active
 * @property CarbonImmutable|null $last_seen_at
 */
#[Fillable(['name', 'default_view', 'idle_seconds', 'active'])]
#[Hidden(['token'])]
class DisplayScreen extends Model
{
    /** @use HasFactory<DisplayScreenFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_view' => CalendarView::class,
            'idle_seconds' => 'integer',
            'active' => 'boolean',
            'last_seen_at' => 'immutable_datetime',
        ];
    }

    public static function newToken(): string
    {
        return Str::random(48);
    }

    public function url(): string
    {
        return route('display.show', $this->token);
    }
}
