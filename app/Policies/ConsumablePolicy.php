<?php

namespace App\Policies;

use App\Models\Consumable;
use App\Models\User;

/**
 * Same rights as the durable equipment (see EquipmentPolicy).
 */
class ConsumablePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Also covers the Excel import. The target laboratory is checked by the request validation.
     */
    public function create(User $user): bool
    {
        return $user->managesInventory();
    }

    public function update(User $user, Consumable $consumable): bool
    {
        return $user->canManage($consumable->laboratory);
    }
}
