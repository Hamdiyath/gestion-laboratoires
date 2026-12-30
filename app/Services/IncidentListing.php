<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

/**
 * Search and pagination rules for the incident lists (M5), independent from the
 * inventory listing service owned by the M3/M4 backend module.
 *
 * @template T of \Illuminate\Database\Eloquent\Model
 */
final class IncidentListing
{
    public const DEFAULT_PER_PAGE = 25;

    public const MAX_PER_PAGE = 100;

    /**
     * Case-insensitive "contains" on the given columns, with SQL wildcards escaped.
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

    public static function perPage(mixed $requested): int
    {
        $value = is_numeric($requested) ? (int) $requested : self::DEFAULT_PER_PAGE;

        return max(1, min($value, self::MAX_PER_PAGE));
    }
}
