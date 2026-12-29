<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consumable extends Model
{
    // quantity n'est pas modifiable directement : elle passe par StockService.
    protected $fillable = ['laboratory_id', 'category_id', 'name', 'unit_id', 'alert_threshold', 'expires_at'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'alert_threshold' => 'float', 'expires_at' => 'date:Y-m-d'];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function laboratory()
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'alert_threshold');
    }
}
