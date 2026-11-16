<?php

namespace App\Policies;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Section 3 of the work-split document: lab technicians manage their laboratory's inventory,
 * department heads only consult theirs, administrators manage everything.
 */
class EquipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Equipment $equipment): Response
    {
        return $user->canAccess($equipment->laboratory)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Also covers the Excel import. The target laboratory is checked by the request validation.
     */
    public function create(User $user): bool
    {
        return $user->managesInventory();
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $user->canManage($equipment->laboratory);
    }
}
