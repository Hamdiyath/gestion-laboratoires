<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Laboratory;
use App\Services\Auth\AccessScope;

/**
 * Droits sur l'inventaire (section 3 de la répartition). AccessScope reste inchangé :
 * l'accès de l'administrateur technique ne vaut que pour l'inventaire.
 * Professeur : à ouvrir avec M6.
 */
class InventoryAccess
{
    public function __construct(private AccessScope $accessScope) {}

    /** @return list<int> */
    public function labIds(bool $withAdmin = true): array
    {
        $user = auth()->user();
        abort_unless($user->is_active, 403, 'Accès refusé.');

        if ($withAdmin && $user->hasRole(RoleName::TechnicalAdmin)) {
            return Laboratory::pluck('id')->all();
        }

        abort_unless(
            $user->hasRole(RoleName::DepartmentHead) || $user->hasRole(RoleName::LaboratoryHead),
            403,
            'Accès refusé.'
        );

        return $this->accessScope->laboratoryIds($user);
    }

    public function allows(int $laboratoryId): bool
    {
        return in_array($laboratoryId, $this->labIds(), true);
    }

    public function check(int $laboratoryId): void
    {
        abort_unless($this->allows($laboratoryId), 403, 'Ce laboratoire ne vous est pas accessible.');
    }

    public function scope($query, bool $withAdmin = true)
    {
        return $query->whereIn('laboratory_id', $this->labIds($withAdmin));
    }
}
