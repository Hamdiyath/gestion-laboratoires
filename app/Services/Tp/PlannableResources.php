<?php

namespace App\Services\Tp;

use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\Incident;
use Illuminate\Database\Eloquent\Builder;

class PlannableResources
{
    /** Matériels en service et sans incident non résolu. */
    public static function equipment(array $laboratoryIds): Builder
    {
        return Equipment::query()
            ->whereIn('laboratory_id', $laboratoryIds)
            ->where('status', 'in_service')
            ->whereNotIn('id', Incident::query()->unresolved()->whereNotNull('equipment_id')->select('equipment_id'));
    }

    /** Listes proposées dans le formulaire de programmation. */
    public static function forForm(array $laboratoryIds): array
    {
        return [
            'equipment' => self::equipment($laboratoryIds)->orderBy('name')->get(),
            'consumables' => Consumable::with('unit')->whereIn('laboratory_id', $laboratoryIds)->orderBy('name')->get(),
        ];
    }
}
