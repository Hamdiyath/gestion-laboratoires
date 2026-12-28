<?php

namespace App\Http\Controllers\Referentials;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait FiltersReferentials
{
    protected function validatedFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'in:0,1'],
        ]);
    }

    protected function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';

                $query->where(function (Builder $query) use ($like) {
                    $query->whereRaw("lower(name) like ? escape '\\'", [$like])
                        ->orWhereRaw("lower(code) like ? escape '\\'", [$like]);
                });
            })
            ->when(isset($filters['is_active']), fn (Builder $query) => $query->where('is_active', (bool) $filters['is_active']));
    }
}
