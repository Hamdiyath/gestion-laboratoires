<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Incident;
use App\Models\User;
use App\Services\Auth\AccessScope;
use Illuminate\Auth\Access\Response;

class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $this->hasIncidentAccess($user);
    }

    public function view(User $user, Incident $incident): Response
    {
        return $user->is_active && Incident::query()->visibleTo($user)->whereKey($incident->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $this->hasIncidentAccess($user);
    }

    public function handle(User $user, Incident $incident): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasRole(RoleName::TechnicalAdmin)) {
            return true;
        }

        if (! $user->hasRole(RoleName::DepartmentHead) && ! $user->hasRole(RoleName::LaboratoryHead)) {
            return false;
        }

        return in_array($incident->laboratory_id, app(AccessScope::class)->laboratoryIds($user), true);
    }

    public function comment(User $user, Incident $incident): bool
    {
        return $this->view($user, $incident)->allowed();
    }

    private function hasIncidentAccess(User $user): bool
    {
        foreach (RoleName::cases() as $role) {
            if ($user->hasRole($role)) {
                return true;
            }
        }

        return false;
    }
}
