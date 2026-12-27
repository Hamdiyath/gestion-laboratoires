<?php

namespace App\Services\Inventory;

use Illuminate\Database\Eloquent\Builder;

/**
 * Shared rules for inventory lists and exports: SQL wildcards are escaped,
 * sorting uses a whitelist and pagination is bounded (BOSSA module's Listing).
 *
 * @template T of \Illuminate\Database\Eloquent\Model
 */
final class InventoryListing
{
    public const DEFAULT_PER_PAGE = 25;

    public const MAX_PER_PAGE = 100;

    /** Page sizes offered on every list (CDC fonctionnel §6.2). */
    public const PER_PAGE_OPTIONS = [25, 50, 100];

    /**
     * Case-insensitive "contains" on any of the columns. The wildcard characters typed by the
     * user are escaped, and the cast lets PostgreSQL search numbers too.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns
     * @return Builder<TModel>
     */
    public static function search(Builder $query, array $columns, string $term): Builder
    {
        $like = '%'.addcslashes(trim($term), '%_\\').'%';
        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        foreach ($columns as $column) {
            $wrapped = $query->getGrammar()->wrap($query->qualifyColumn($column));
            $query->orWhereRaw("cast({$wrapped} as text) {$operator} ? escape '\\'", [$like]);
        }

        return $query;
    }

    /**
     * A leading "-" means descending. Unknown columns are ignored so a client
     * can never inject SQL through the sort parameter.
     *
     * @param  Builder<T>  $query
     * @param  list<string>  $allowed
     */
    public static function applySort(Builder $query, ?string $sort, array $allowed): void
    {
        if ($sort === null || $sort === '') {
            return;
        }

        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (in_array($column, $allowed, true)) {
            $query->orderBy($column, $direction)->orderBy('id');
        }
    }

    public static function perPage(mixed $requested): int
    {
        $value = is_numeric($requested) ? (int) $requested : self::DEFAULT_PER_PAGE;

        return max(1, min($value, self::MAX_PER_PAGE));
    }
}
