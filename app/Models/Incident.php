<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\RoleName;
use App\Services\Auth\AccessScope;
use App\Services\Inventory\InventoryListing;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A breakdown, loss or incident; its state only changes through IncidentWorkflow.
 */
#[Fillable(['code', 'equipment_id', 'laboratory_id', 'reported_by', 'type', 'severity', 'occurred_on', 'description'])]
class Incident extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => 'unresolved',
        'severity' => 'medium',
    ];

    protected function casts(): array
    {
        return [
            'type' => IncidentType::class,
            'severity' => IncidentSeverity::class,
            'status' => IncidentStatus::class,
            'equipment_outcome' => EquipmentStatus::class,
            'occurred_on' => 'date',
            'resolved_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Equipment, $this> */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /**
     * RG-INC-02: the laboratory at the time of the report, even after a transfer.
     *
     * @return BelongsTo<Laboratory, $this>
     */
    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** @return HasMany<IncidentUpdate, $this> */
    public function updates(): HasMany
    {
        return $this->hasMany(IncidentUpdate::class)->oldest()->oldest('id');
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function isUnresolved(): bool
    {
        return $this->status === IncidentStatus::Unresolved;
    }

    public function ageInDays(): int
    {
        return (int) $this->occurred_on->diffInDays(today());
    }

    /**
     * Managers see incidents from their laboratories; other users see incidents they reported.
     * Technical administrators can see every incident.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole(RoleName::TechnicalAdmin)) {
            return $query;
        }

        $laboratoryIds = app(AccessScope::class)->laboratoryIds($user);

        return $query->where(fn (Builder $query) => $query
            ->whereIn('laboratory_id', $laboratoryIds)
            ->orWhere('reported_by', $user->id));
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function unresolved(Builder $query): Builder
    {
        return $query->where('status', IncidentStatus::Unresolved->value);
    }

    /**
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<self>
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => InventoryListing::search($query, ['code'], $search)
                    ->orWhereHas('equipment', fn (Builder $equipment) => $equipment->where(
                        fn (Builder $equipment) => InventoryListing::search($equipment, ['name', 'inventory_code'], $search),
                    ))
                    ->orWhereHas('reporter', fn (Builder $reporter) => $reporter->where(
                        fn (Builder $reporter) => InventoryListing::search($reporter, ['name', 'first_name'], $search),
                    )),
            ))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['severity'] ?? null, fn (Builder $query, string $severity) => $query->where('severity', $severity))
            ->when($filters['laboratory_id'] ?? null, fn (Builder $query, int|string $id) => $query->where('laboratory_id', $id))
            ->when($filters['equipment_id'] ?? null, fn (Builder $query, int|string $id) => $query->where('equipment_id', $id))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('occurred_on', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('occurred_on', '<=', $to));
    }
}
