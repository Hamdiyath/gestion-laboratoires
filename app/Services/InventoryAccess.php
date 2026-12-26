<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Laboratory;

/** Droits sur l'inventaire (section 3 du document). Professeur : à ouvrir avec M6. */
class InventoryAccess
{
    /** @return array<int>|null null = tous les laboratoires */
    public function labIds(bool $withAdmin = true): ?array
    {
        $user = auth()->user();

        if ($withAdmin && $user->hasRole(RoleName::TechnicalAdmin)) {
            return null;
        }

        $head = $user->hasRole(RoleName::DepartmentHead);
        $lab = $user->hasRole(RoleName::LaboratoryHead);
        abort_unless($head || $lab, 403, 'Accès refusé.');

        $ids = [];
        if ($head && $user->headedDepartment) {
            $ids = Laboratory::where('department_id', $user->headedDepartment->id)->pluck('id')->all();
        }
        if ($lab) {
            $ids = array_merge($ids, $user->laboratories()->pluck('laboratories.id')->all());
        }

        return array_values(array_unique($ids));
    }

    public function allows(int $laboratoryId): bool
    {
        $ids = $this->labIds();

        return $ids === null || in_array($laboratoryId, $ids, true);
    }

    public function check(int $laboratoryId): void
    {
        abort_unless($this->allows($laboratoryId), 403, 'Ce laboratoire ne vous est pas accessible.');
    }

    public function scope($query, bool $withAdmin = true)
    {
        $ids = $this->labIds($withAdmin);

        return $ids === null ? $query : $query->whereIn('laboratory_id', $ids);
    }
}
