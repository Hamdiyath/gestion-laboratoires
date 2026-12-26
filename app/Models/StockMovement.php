<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['consumable_id', 'type', 'quantity', 'stock_after', 'tp_id', 'user_id', 'note'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'stock_after' => 'float'];
    }

    public function consumable()
    {
        return $this->belongsTo(Consumable::class);
    }
}
