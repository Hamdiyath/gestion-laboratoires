<?php

namespace App\Services\Auth;

use App\Enums\RoleName;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\Laboratory;
use App\Models\User;

class AccessScope
{
    /**
     * Laboratoires dont l'utilisateur peut voir et traiter les données métier
     * (matériel, consommables, séances, incidents).
     * L'administrateur technique n'en a aucun : il gère la structure, pas les données métier.
     *
     * @return list<int>
     */
    public function laboratoryIds(User $user): array
    {
        $ids = [];

        if ($user->department_id !== null) {
            if ($user->hasRole(RoleName::DepartmentHead)) {
                $ids = array_merge(
                    $ids,
                    Laboratory::where('department_id', $user->department_id)->pluck('id')->all(),
                );
            }

            if ($user->hasRole(RoleName::LaboratoryHead)) {
                $ids = array_merge(
                    $ids,
                    $user->laboratories()
                        ->where('laboratories.department_id', $user->department_id)
                        ->pluck('laboratories.id')
                        ->all(),
                );
            }
        }

        return $this->unique($ids);
    }

    /**
     * @return list<int>
     */
    public function filiereIds(User $user): array
    {
        $ids = [];

        if ($user->department_id !== null) {
            if ($user->hasRole(RoleName::DepartmentHead)) {
                $ids = array_merge(
                    $ids,
                    Filiere::where('department_id', $user->department_id)->pluck('id')->all(),
                );
            }

            if ($user->hasRole(RoleName::Teacher) || $user->hasRole(RoleName::ClassHead)) {
                $ids = array_merge(
                    $ids,
                    $user->filieres()
                        ->where('filieres.department_id', $user->department_id)
                        ->pluck('filieres.id')
                        ->all(),
                );
            }
        }

        return $this->unique($ids);
    }

    /**
     * Classes de l'utilisateur : celles qui lui sont attribuées directement
     * et toutes les classes de ses filières.
     *
     * @return list<int>
     */
    public function classeIds(User $user): array
    {
        $ids = [];

        if ($user->department_id !== null && ($user->hasRole(RoleName::Teacher) || $user->hasRole(RoleName::ClassHead))) {
            $ids = array_merge(
                $ids,
                $user->classes()
                    ->whereHas('filiere', fn ($query) => $query->where('filieres.department_id', $user->department_id))
                    ->pluck('classes.id')
                    ->all(),
            );
        }

        $filiereIds = $this->filiereIds($user);

        if ($filiereIds !== []) {
            $ids = array_merge($ids, Classe::whereIn('filiere_id', $filiereIds)->pluck('id')->all());
        }

        return $this->unique($ids);
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return list<int>
     */
    private function unique(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }
}
