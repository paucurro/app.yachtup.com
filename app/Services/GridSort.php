<?php

namespace App\Services;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Column sorting of a list from the ?sort= query: "name" sorts ascending, "-name" descending.
 * Only the columns a list allows can be used; anything else falls back to its default.
 */
final class GridSort
{
    /**
     * Rows loaded per request by the infinite-scroll lists.
     */
    public const PAGE_SIZE = 100;

    /**
     * @param  array<string, string|Closure(Builder<covariant Model>, 'asc'|'desc'): mixed>  $columns
     * @param  'asc'|'desc'  $direction
     */
    private function __construct(
        private readonly array $columns,
        public readonly string $column,
        public readonly string $direction,
    ) {}

    /**
     * @param  array<string, string|Closure(Builder<covariant Model>, 'asc'|'desc'): mixed>  $columns  sort key => database column, or a callback for computed orders
     */
    public static function fromRequest(Request $request, array $columns, string $default): self
    {
        $value = $request->query('sort');
        $value = is_string($value) && array_key_exists(ltrim($value, '-'), $columns) ? $value : $default;

        return new self($columns, ltrim($value, '-'), str_starts_with($value, '-') ? 'desc' : 'asc');
    }

    /**
     * Apply the order, with the primary key as tie-breaker so pages never repeat or skip rows.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(Builder $query): Builder
    {
        $sorter = $this->columns[$this->column];

        if ($sorter instanceof Closure) {
            $sorter($query, $this->direction);
        } else {
            $query->orderBy($sorter, $this->direction);
        }

        return $query->orderBy($query->getModel()->getQualifiedKeyName(), $this->direction);
    }

    /**
     * The value to send back to the page, in the same "-column" format.
     */
    public function value(): string
    {
        return ($this->direction === 'desc' ? '-' : '').$this->column;
    }
}
