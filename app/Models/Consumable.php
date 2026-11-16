<?php

namespace App\Models;

use Database\Factories\ConsumableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consumable supplies (wires, chemical solutions…). Provisional: the inventory model (M3)
 * belongs to member 2; the fields follow section 4 of the work-split document.
 */
#[Fillable(['laboratory_id', 'name', 'category', 'quantity', 'unit', 'alert_threshold', 'expires_on', 'location'])]
class Consumable extends Model
{
    /** @use HasFactory<ConsumableFactory> */
    use HasFactory;

    /**
     * Consumables expiring within this many days are flagged.
     */
    public const EXPIRY_WARNING_DAYS = 30;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'alert_threshold' => 'decimal:2',
            'expires_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Laboratory, $this>
     */
    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function isLowStock(): bool
    {
        return $this->alert_threshold !== null && (float) $this->quantity <= (float) $this->alert_threshold;
    }

    public function isExpired(): bool
    {
        return $this->expires_on !== null && $this->expires_on->lt(today());
    }

    public function expiresSoon(): bool
    {
        return $this->expires_on !== null
            && ! $this->isExpired()
            && $this->expires_on->lte(today()->addDays(self::EXPIRY_WARNING_DAYS));
    }

    /**
     * "12,5 L" rather than "12.50 L".
     */
    public function formattedQuantity(): string
    {
        $number = rtrim(rtrim(number_format((float) $this->quantity, 2, ',', ' '), '0'), ',');

        return "{$number} {$this->unit}";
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
     * @return Builder<self>
     */
    #[Scope]
    protected function lowStock(Builder $query): Builder
    {
        return $query->whereNotNull('alert_threshold')->whereColumn('quantity', '<=', 'alert_threshold');
    }

    /**
     * @param  Builder<self>  $query
     * @param  array{search?: string, category?: string, laboratory_id?: int|string, low_stock?: bool}  $filters
     * @return Builder<self>
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['laboratory_id'] ?? null, fn (Builder $query, int|string $laboratoryId) => $query->where('laboratory_id', $laboratoryId))
            ->when($filters['low_stock'] ?? false, fn (Builder $query) => $query->lowStock());
    }
}
