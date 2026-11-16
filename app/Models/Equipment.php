<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentStatus;
use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Durable equipment. Provisional: the inventory model (M3) belongs to member 2;
 * the fields follow section 4 of the work-split document.
 */
#[Fillable([
    'laboratory_id', 'inventory_code', 'name', 'category', 'manufacturer', 'model',
    'manufacture_year', 'serial_number', 'specifications', 'educational_use',
    'photo_path', 'location', 'acquired_on',
])]
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'in_service',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EquipmentStatus::class,
            'manufacture_year' => 'integer',
            'acquired_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Laboratory, $this>
     */
    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    /**
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function hasActiveIncident(): bool
    {
        return $this->incidents()->whereIn('status', IncidentStatus::active())->exists();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        return $query->whereIn('laboratory_id', Laboratory::query()->visibleTo($user)->select('id'));
    }

    /**
     * @param  Builder<self>  $query
     * @param  array{search?: string, category?: string, status?: string, laboratory_id?: int|string}  $filters
     * @return Builder<self>
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('inventory_code', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%"),
            ))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['laboratory_id'] ?? null, fn (Builder $query, int|string $laboratoryId) => $query->where('laboratory_id', $laboratoryId));
    }
}
