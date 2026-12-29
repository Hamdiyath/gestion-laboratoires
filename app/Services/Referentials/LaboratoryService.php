<?php

namespace App\Services\Referentials;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Laboratory;
use App\Services\Audit\ActionLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaboratoryService
{
    public function __construct(private ActionLogger $logger) {}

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

            $this->logger->record('laboratory.created', 'referentials', $laboratory, after: $this->snapshot($laboratory), critical: true);

            return $laboratory;
        });
    }

    public function update(Laboratory $laboratory, array $data): Laboratory
    {
        $before = $this->snapshot($laboratory);

        return DB::transaction(function () use ($laboratory, $data, $before) {
            $laboratory->fill([
                'name' => $data['name'],
                'code' => $data['code'],
                'location' => $data['location'] ?? null,
                'description' => $data['description'] ?? null,
            ])->save();

            $this->syncHeads($laboratory, $data['user_ids'] ?? []);

            $this->logger->record('laboratory.updated', 'referentials', $laboratory, before: $before, after: $this->snapshot($laboratory), critical: true);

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
            $laboratory->forceFill(['is_active' => $active])->save();

            $this->logger->record(
                'laboratory.'.($active ? 'activated' : 'deactivated'),
                'referentials',
                $laboratory,
                before: ['is_active' => ! $active],
                after: ['is_active' => $active],
                critical: true,
            );
        });
    }

    /**
     * @return list<int>
     */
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

    // Seuls les chefs sont remplacés : les autres comptes rattachés ne sont pas touchés.
    private function syncHeads(Laboratory $laboratory, array $ids): void
    {
        $wanted = array_values(array_unique(array_map('intval', $ids)));

        $laboratory->users()->detach(array_diff($this->headIds($laboratory), $wanted));
        $laboratory->users()->syncWithoutDetaching($wanted);
    }

    private function snapshot(Laboratory $laboratory): array
    {
        return [
            'name' => $laboratory->name,
            'code' => $laboratory->code,
            'department_id' => (int) $laboratory->department_id,
            'location' => $laboratory->location,
            'description' => $laboratory->description,
            'is_active' => (bool) $laboratory->is_active,
            'head_ids' => $this->headIds($laboratory),
        ];
    }
}
