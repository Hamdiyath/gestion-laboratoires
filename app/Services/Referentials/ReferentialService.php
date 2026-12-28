<?php

namespace App\Services\Referentials;

use App\Enums\RoleName;
use App\Models\Classe;
use App\Models\Department;
use App\Models\Filiere;
use App\Models\Laboratory;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReferentialService
{
    public function __construct(private ActionLogger $logger) {}

    // Départements

    public function createDepartment(array $data): Department
    {
        return DB::transaction(function () use ($data) {
            $department = Department::create([
                'name' => $data['name'],
                'code' => $data['code'],
                'is_active' => true,
            ]);

            $this->logger->record('department.created', 'referentials', $department, after: $this->departmentSnapshot($department), critical: true);

            return $department;
        });
    }

    public function updateDepartment(Department $department, array $data): Department
    {
        $before = $this->departmentSnapshot($department);

        return DB::transaction(function () use ($department, $data, $before) {
            $department->fill([
                'name' => $data['name'],
                'code' => $data['code'],
                'head_id' => $data['head_id'] ?? null,
            ])->save();

            $this->logger->record('department.updated', 'referentials', $department, before: $before, after: $this->departmentSnapshot($department), critical: true);

            return $department;
        });
    }

    public function setDepartmentActive(Department $department, bool $active): Department
    {
        if (! $active) {
            $blockers = array_values(array_filter([
                Laboratory::where('department_id', $department->id)->where('is_active', true)->exists() ? 'laboratoires actifs' : null,
                Filiere::where('department_id', $department->id)->where('is_active', true)->exists() ? 'filières actives' : null,
                User::where('department_id', $department->id)->where('is_active', true)->exists() ? 'comptes actifs' : null,
            ]));

            if ($blockers !== []) {
                throw ValidationException::withMessages([
                    'is_active' => 'Ce département ne peut pas être désactivé : il a encore des '.implode(', ', $blockers).'.',
                ]);
            }
        }

        return $this->toggle($department, $active, 'department');
    }

    // Filières

    public function createFiliere(array $data): Filiere
    {
        return DB::transaction(function () use ($data) {
            $filiere = Filiere::create([
                'department_id' => $data['department_id'],
                'name' => $data['name'],
                'code' => $data['code'],
                'is_active' => true,
            ]);

            $this->syncResponsibles($filiere, $data['responsible_ids'] ?? []);

            $this->logger->record('filiere.created', 'referentials', $filiere, after: $this->filiereSnapshot($filiere), critical: true);

            return $filiere;
        });
    }

    public function updateFiliere(Filiere $filiere, array $data): Filiere
    {
        $before = $this->filiereSnapshot($filiere);

        return DB::transaction(function () use ($filiere, $data, $before) {
            $filiere->fill(['name' => $data['name'], 'code' => $data['code']])->save();

            $this->syncResponsibles($filiere, $data['responsible_ids'] ?? []);

            $this->logger->record('filiere.updated', 'referentials', $filiere, before: $before, after: $this->filiereSnapshot($filiere), critical: true);

            return $filiere;
        });
    }

    public function setFiliereActive(Filiere $filiere, bool $active): Filiere
    {
        if ($active && ! Department::whereKey($filiere->department_id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['is_active' => 'Le département de cette filière est désactivé.']);
        }

        if (! $active && Classe::where('filiere_id', $filiere->id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['is_active' => 'Cette filière ne peut pas être désactivée : elle a encore des classes actives.']);
        }

        return $this->toggle($filiere, $active, 'filiere');
    }

    /**
     * @return list<int>
     */
    public function responsibleIds(Filiere $filiere): array
    {
        return $filiere->users()
            ->whereHas('roles', fn ($query) => $query->where('roles.name', RoleName::ClassHead->value))
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();
    }

    // Classes

    public function createClasse(array $data): Classe
    {
        return DB::transaction(function () use ($data) {
            $classe = Classe::create([
                'filiere_id' => $data['filiere_id'],
                'name' => $data['name'],
                'code' => $data['code'],
                'level' => $data['level'],
                'is_active' => true,
            ]);

            $this->logger->record('classe.created', 'referentials', $classe, after: $this->classeSnapshot($classe), critical: true);

            return $classe;
        });
    }

    public function updateClasse(Classe $classe, array $data): Classe
    {
        $before = $this->classeSnapshot($classe);

        return DB::transaction(function () use ($classe, $data, $before) {
            $classe->fill([
                'name' => $data['name'],
                'code' => $data['code'],
                'level' => $data['level'],
            ])->save();

            $this->logger->record('classe.updated', 'referentials', $classe, before: $before, after: $this->classeSnapshot($classe), critical: true);

            return $classe;
        });
    }

    public function setClasseActive(Classe $classe, bool $active): Classe
    {
        if ($active && ! Filiere::whereKey($classe->filiere_id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['is_active' => 'La filière de cette classe est désactivée.']);
        }

        return $this->toggle($classe, $active, 'classe');
    }

    // Outils

    private function toggle(Model $model, bool $active, string $prefix): Model
    {
        if ((bool) $model->is_active === $active) {
            return $model;
        }

        return DB::transaction(function () use ($model, $active, $prefix) {
            $model->forceFill(['is_active' => $active])->save();

            $this->logger->record(
                $prefix.($active ? '.activated' : '.deactivated'),
                'referentials',
                $model,
                before: ['is_active' => ! $active],
                after: ['is_active' => $active],
                critical: true,
            );

            return $model;
        });
    }

    /**
     * Les responsables sont les comptes « responsable de filière ou de classe » rattachés à la filière.
     * Les autres comptes rattachés (professeurs) ne sont pas touchés.
     */
    private function syncResponsibles(Filiere $filiere, array $ids): void
    {
        $wanted = array_values(array_unique(array_map('intval', $ids)));

        $filiere->users()->detach(array_diff($this->responsibleIds($filiere), $wanted));
        $filiere->users()->syncWithoutDetaching($wanted);
    }

    private function departmentSnapshot(Department $department): array
    {
        return [
            'name' => $department->name,
            'code' => $department->code,
            'head_id' => $department->head_id === null ? null : (int) $department->head_id,
            'is_active' => (bool) $department->is_active,
        ];
    }

    private function filiereSnapshot(Filiere $filiere): array
    {
        return [
            'name' => $filiere->name,
            'code' => $filiere->code,
            'department_id' => (int) $filiere->department_id,
            'is_active' => (bool) $filiere->is_active,
            'responsible_ids' => $this->responsibleIds($filiere),
        ];
    }

    private function classeSnapshot(Classe $classe): array
    {
        return [
            'name' => $classe->name,
            'code' => $classe->code,
            'filiere_id' => (int) $classe->filiere_id,
            'level' => $classe->level,
            'is_active' => (bool) $classe->is_active,
        ];
    }
}
