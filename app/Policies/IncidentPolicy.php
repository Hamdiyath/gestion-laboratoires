<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Incident;
use App\Models\User;
use App\Services\Auth\AccessScope;
use Illuminate\Auth\Access\Response;

/**
 * Droits sur les incidents (CDC §6.4) : administrateur R ; chef de laboratoire
 * C + R + U + V ; professeur, chef de département et responsable de filière/classe C + R.
 */
class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->hasRole(RoleName::TechnicalAdmin) || $this->canDeclare($user));
    }

    public function view(User $user, Incident $incident): Response
    {
        return $user->is_active && Incident::query()->visibleTo($user)->whereKey($incident->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $this->canDeclare($user);
    }

    public function handle(User $user, Incident $incident): bool
    {
        if (! $user->is_active || ! $user->hasRole(RoleName::LaboratoryHead)) {
            return false;
        }

        return in_array($incident->laboratory_id, app(AccessScope::class)->laboratoryIds($user), true);
    }

    public function comment(User $user, Incident $incident): bool
    {
        return $user->is_active
            && $this->canDeclare($user)
            && $this->view($user, $incident)->allowed();
    }

    /**
     * Rôles métier qui déclarent un incident. L'administrateur technique n'en fait pas partie : il lit seulement.
     */
    private function canDeclare(User $user): bool
    {
        foreach ([RoleName::DepartmentHead, RoleName::LaboratoryHead, RoleName::Teacher, RoleName::ClassHead] as $role) {
            if ($user->hasRole($role)) {
                return true;
            }
        }

        return false;
    }
}
