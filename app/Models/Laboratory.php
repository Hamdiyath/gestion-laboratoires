<?php

namespace App\Models;

use App\Enums\RoleName;
use App\Services\Auth\AccessScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Laboratory extends Model
{
    protected $fillable = [
        'department_id',
        'name',
        'code',
        'location',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'laboratory_user')->withPivot('created_at');
    }

    /**
     * Laboratoires qu'un utilisateur voit dans la structure : l'administrateur
     * technique les voit tous (référentiel), les autres seulement ceux de leur périmètre.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole(RoleName::TechnicalAdmin)) {
            return $query;
        }

        return $query->whereIn(
            $this->getTable().'.id',
            app(AccessScope::class)->laboratoryIds($user),
        );
    }
}
