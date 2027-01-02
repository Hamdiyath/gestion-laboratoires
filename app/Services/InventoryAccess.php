<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Laboratory;
use App\Models\User;
use App\Services\Auth\AccessScope;

/**
 * Droits sur l'inventaire (CDC §6.4). AccessScope reste inchangé : l'accès de
 * l'administrateur technique ne vaut que pour l'inventaire.
 *
 * Le mode par défaut garde le comportement des API et des états de besoins. Les
 * écrans web passent par forRead() / forWrite() pour appliquer la matrice :
 * lecture pour l'administrateur et tous les rôles métier, écriture pour le chef
 * de laboratoire seulement.
 */
class InventoryAccess
{
    private const MODE_DEFAULT = 'default';

    private const MODE_READ = 'read';

    private const MODE_WRITE = 'write';

    public function __construct(private AccessScope $accessScope, private string $mode = self::MODE_DEFAULT) {}

    public function forRead(): self
    {
        return new self($this->accessScope, self::MODE_READ);
    }

    public function forWrite(): self
    {
        return new self($this->accessScope, self::MODE_WRITE);
    }

    /**
     * @return list<int>
     */
    public function labIds(bool $withAdmin = true): array
    {
        return match ($this->mode) {
            self::MODE_READ => $this->readLabIds(),
            self::MODE_WRITE => $this->writeLabIds(),
            default => $this->defaultLabIds($withAdmin),
        };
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

    /**
     * Lecture de l'inventaire : administrateur technique (tous les laboratoires),
     * chef de département (son département), chef de laboratoire (ses laboratoires),
     * professeur et responsable de filière/classe (laboratoires de leur département).
     *
     * @return list<int>
     */
    public function readLabIds(): array
    {
        $user = $this->user();
        abort_unless($user->is_active, 403, 'Accès refusé.');

        if ($user->hasRole(RoleName::TechnicalAdmin)) {
            return Laboratory::query()->pluck('id')->all();
        }

        if ($user->hasRole(RoleName::DepartmentHead) || $user->hasRole(RoleName::LaboratoryHead)) {
            return $this->accessScope->laboratoryIds($user);
        }

        abort_unless(
            $user->hasRole(RoleName::Teacher) || $user->hasRole(RoleName::ClassHead),
            403,
            'Accès refusé.'
        );

        return $this->departmentLabIds($user);
    }

    /**
     * Écriture de l'inventaire : chef de laboratoire seulement.
     *
     * @return list<int>
     */
    public function writeLabIds(): array
    {
        $user = $this->user();
        abort_unless($user->is_active && $user->hasRole(RoleName::LaboratoryHead), 403, 'Accès refusé.');

        return $this->accessScope->laboratoryIds($user);
    }

    public function canWrite(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && $user->hasRole(RoleName::LaboratoryHead);
    }

    public function canExport(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active
            && ($user->hasRole(RoleName::TechnicalAdmin) || $user->hasRole(RoleName::LaboratoryHead));
    }

    /**
     * @return list<int>
     */
    private function defaultLabIds(bool $withAdmin): array
    {
        $user = $this->user();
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

    /**
     * @return list<int>
     */
    private function departmentLabIds(User $user): array
    {
        if ($user->department_id === null) {
            return [];
        }

        return Laboratory::query()->where('department_id', $user->department_id)->pluck('id')->all();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403, 'Accès refusé.');

        return $user;
    }
}
