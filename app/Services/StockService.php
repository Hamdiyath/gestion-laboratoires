<?php

namespace App\Services;

use App\Models\Consumable;
use App\Models\StockMovement;
use App\Services\Audit\ActionLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Utilisable par M6 : app(StockService::class)->move($id, 'usage', 3, $tpId) */
class StockService
{
    public function move(int $consumableId, string $type, float $quantity, ?int $tpId = null, ?string $note = null): StockMovement
    {
        if (! in_array($type, ['entry', 'usage'], true) || $quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Mouvement invalide.']);
        }

        return DB::transaction(function () use ($consumableId, $type, $quantity, $tpId, $note) {
            $item = Consumable::lockForUpdate()->findOrFail($consumableId);
            $old = $item->quantity;
            $new = round($type === 'entry' ? $old + $quantity : $old - $quantity, 3);

            if ($new < 0) {
                throw ValidationException::withMessages(['quantity' => "Stock insuffisant (disponible : $old)."]);
            }

            $item->quantity = $new;
            $item->save();

            $movement = $item->movements()->create([
                'type' => $type, 'quantity' => $quantity, 'stock_after' => $new,
                'tp_id' => $tpId, 'user_id' => auth()->id(), 'note' => $note,
            ]);

            app(ActionLogger::class)->record($type, 'inventory', $item, ['quantity' => $old], ['quantity' => $new]);

            return $movement;
        });
    }
}
