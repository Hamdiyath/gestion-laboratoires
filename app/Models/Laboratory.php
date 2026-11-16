<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\LaboratoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Provisional: the laboratory administration (M2) belongs to member 1.
 */
#[Fillable(['department_id', 'name', 'code', 'location', 'description', 'is_active'])]
class Laboratory extends Model
{
    /** @use HasFactory<LaboratoryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * The lab technicians assigned to the laboratory.
     *
     * @return BelongsToMany<User, $this>
     */
    public function technicians(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * @return HasMany<Equipment, $this>
     */
    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    /**
     * @return HasMany<Consumable, $this>
     */
    public function consumables(): HasMany
    {
        return $this->hasMany(Consumable::class);
    }

    /**
     * Laboratories whose inventory the user may change: all for an administrator,
     * the assigned ones for a lab technician, none for a department head (read-only).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function manageableBy(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::Admin => $query,
            UserRole::LabTechnician => $query->whereHas('technicians', fn (Builder $technician) => $technician->whereKey($user->id)),
            UserRole::DepartmentHead => $query->whereKey([]),
        };
    }

    /**
     * Laboratories the user may see: all for an administrator, the department's for its head,
     * the assigned ones for a lab technician.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::Admin => $query,
            UserRole::DepartmentHead => $query->whereHas('department', fn (Builder $department) => $department->where('head_id', $user->id)),
            UserRole::LabTechnician => $query->whereHas('technicians', fn (Builder $technician) => $technician->whereKey($user->id)),
        };
    }
}
