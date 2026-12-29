<?php

namespace App\Services\Referentials;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Laboratory;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Droits et règles de gestion des laboratoires. */
class LaboratoryService
{
    public function __construct(private ActionLogger $logger) {}

    /** Création : administrateur technique ou chef de département. */
    public function canCreate(User $user): bool
    {
        return $user->hasRole(RoleName::TechnicalAdmin)
            || ($user->hasRole(RoleName::DepartmentHead) && $user->department_id !== null);
    }

    /** Gestion complète : administrateur, ou chef du département du laboratoire. */
    public function canManage(User $user, Laboratory $laboratory): bool
    {
        return $user->hasRole(RoleName::TechnicalAdmin)
            || ($user->hasRole(RoleName::DepartmentHead)
                && (int) $user->department_id === (int) $laboratory->department_id);
    }

    /** Hors périmètre : 404, pour ne pas révéler que le laboratoire existe. */
    public function ensureVisible(User $user, Laboratory $laboratory): void
    {
        abort_unless(Laboratory::visibleTo($user)->whereKey($laboratory->id)->exists(), 404);
    }

    public function create(array $data): Laboratory
    {
        return DB::transaction(function () use ($data) {
            $laboratory = Laboratory::create([
                'department_id' => $data['department_id'],
                'name' => $data['name'],
                'code' => $data['code'],
                'location' => $data['location'] ?? null,
                'description' => $data['description'] ?? null,
                'is_active' => true,
            ]);

            $this->syncHeads($laboratory, $data['user_ids'] ?? []);
            $this->log('laboratory.created', $laboratory);

            return $laboratory;
        });
    }

    /** Sans gestion complète, seuls la localisation et la description changent. */
    public function update(Laboratory $laboratory, array $data, bool $full): Laboratory
    {
        $before = $this->snapshot($laboratory);

        return DB::transaction(function () use ($laboratory, $data, $full, $before) {
            $fields = $full ? ['name', 'code', 'location', 'description'] : ['location', 'description'];

            foreach ($fields as $field) {
                if (array_key_exists($field, $data)) {
                    $laboratory->{$field} = $data[$field];
                }
            }

            $laboratory->save();

            if ($full) {
                $this->syncHeads($laboratory, $data['user_ids'] ?? []);
            }

            $this->log('laboratory.updated', $laboratory, $before);

            return $laboratory;
        });
    }

    public function setActive(Laboratory $laboratory, bool $active): void
    {
        if ($active && ! Department::whereKey($laboratory->department_id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['is_active' => 'Le département de ce laboratoire est désactivé.']);
        }

        if ((bool) $laboratory->is_active === $active) {
            return;
        }

        DB::transaction(function () use ($laboratory, $active) {
            $before = $this->snapshot($laboratory);
            $laboratory->forceFill(['is_active' => $active])->save();
            $this->log($active ? 'laboratory.activated' : 'laboratory.deactivated', $laboratory, $before);
        });
    }

    /** Identifiants des chefs de laboratoire affectés. */
    public function headIds(Laboratory $laboratory): array
    {
        return $laboratory->users()
            ->whereHas('roles', fn ($query) => $query->where('roles.name', RoleName::LaboratoryHead->value))
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();
    }

    /** Met à jour les chefs ; aucun ne doit se retrouver sans laboratoire. */
    private function syncHeads(Laboratory $laboratory, array $ids): void
    {
        $wanted = array_values(array_unique(array_map('intval', $ids)));
        $removed = array_diff($this->headIds($laboratory), $wanted);

        foreach (User::whereIn('id', $removed)->get() as $head) {
            if ($head->laboratories()->where('laboratories.id', '!=', $laboratory->id)->doesntExist()) {
                throw ValidationException::withMessages([
                    'user_ids' => $head->name.' '.$head->first_name.' n\'aurait plus aucun laboratoire.',
                ]);
            }
        }

        $laboratory->users()->detach($removed);
        $laboratory->users()->syncWithoutDetaching($wanted);
    }

    private function log(string $action, Laboratory $laboratory, ?array $before = null): void
    {
        $this->logger->record($action, 'referentials', $laboratory, before: $before, after: $this->snapshot($laboratory), critical: true);
    }

    private function snapshot(Laboratory $laboratory): array
    {
        return $laboratory->only(['name', 'code', 'location', 'description', 'department_id', 'is_active'])
            + ['head_ids' => $this->headIds($laboratory)];
    }
}
