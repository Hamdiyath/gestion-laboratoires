<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'lab_technician',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * The laboratories a lab technician is assigned to.
     *
     * @return BelongsToMany<Laboratory, $this>
     */
    public function laboratories(): BelongsToMany
    {
        return $this->belongsToMany(Laboratory::class)->withTimestamps();
    }

    /**
     * @return HasMany<Department, $this>
     */
    public function headedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'head_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Whether the user is a lab technician assigned to the laboratory.
     */
    public function worksIn(Laboratory $laboratory): bool
    {
        return $this->role === UserRole::LabTechnician
            && $this->laboratories()->whereKey($laboratory->id)->exists();
    }

    /**
     * Whether the user is the head of the laboratory's department.
     */
    public function headsDepartmentOf(Laboratory $laboratory): bool
    {
        return $this->role === UserRole::DepartmentHead
            && $this->headedDepartments()->whereKey($laboratory->department_id)->exists();
    }

    public function canAccess(Laboratory $laboratory): bool
    {
        return $this->isAdmin() || $this->worksIn($laboratory) || $this->headsDepartmentOf($laboratory);
    }

    /**
     * Whether the user may add to or change the laboratory's inventory.
     */
    public function canManage(Laboratory $laboratory): bool
    {
        return $this->isAdmin() || $this->worksIn($laboratory);
    }

    /**
     * Whether the user may add inventory to at least one laboratory.
     */
    public function managesInventory(): bool
    {
        return $this->isAdmin() || ($this->role === UserRole::LabTechnician && $this->laboratories()->exists());
    }
}
