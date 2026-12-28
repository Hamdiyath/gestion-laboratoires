<?php

namespace App\Services\Accounts;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use App\Services\Auth\PasswordLinkService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AccountService
{
    private const IDENTITY_FIELDS = ['name', 'first_name', 'email', 'phone'];

    public function __construct(
        private ActionLogger $logger,
        private PasswordLinkService $links,
    ) {}

    public function create(array $data, User $actor): User
    {
        $this->guardDepartmentHead(null, $data);

        return DB::transaction(function () use ($data, $actor) {
            $user = User::create([
                'name' => $data['name'],
                'first_name' => $data['first_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                // Mot de passe aléatoire que personne ne connaît : la personne choisira le sien par le lien d'invitation.
                'password' => Str::random(64),
                'department_id' => $data['department_id'] ?? null,
                'is_active' => true,
                'must_change_password' => true,
                'created_by' => $actor->id,
            ]);

            $this->syncAssignments($user, $data);

            $this->logger->record('account.created', 'users', $user, after: $this->snapshot($user), critical: true);

            return $user;
        });
    }

    public function update(User $user, array $data, User $actor): User
    {
        $before = $this->snapshot($user);

        $this->guardUpdate($user, $before, $data, $actor);
        $this->guardDepartmentHead($user, $data);

        return DB::transaction(function () use ($user, $data, $before) {
            $user->fill([
                'name' => $data['name'],
                'first_name' => $data['first_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'department_id' => $data['department_id'] ?? null,
            ])->save();

            $changedIdentity = array_values(array_intersect(array_keys($user->getChanges()), self::IDENTITY_FIELDS));

            $this->syncAssignments($user, $data);

            $this->logger->record(
                'account.updated',
                'users',
                $user,
                before: $before,
                after: $this->snapshot($user) + ['changed_fields' => $changedIdentity],
                critical: true,
            );

            return $user;
        });
    }

    public function setActive(User $user, bool $active, User $actor): User
    {
        if (! $active && $user->is_active && $this->isTechnicalAdmin($user) && $this->otherActiveAdmins($user) === 0) {
            throw ValidationException::withMessages([
                'is_active' => 'Le dernier administrateur technique actif ne peut pas être désactivé.',
            ]);
        }

        if ((bool) $user->is_active === $active) {
            return $user;
        }

        return DB::transaction(function () use ($user, $active) {
            $user->forceFill(['is_active' => $active])->save();

            if (! $active) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->tokens()->delete();
            }

            $this->logger->record(
                $active ? 'account.activated' : 'account.deactivated',
                'users',
                $user,
                before: ['is_active' => ! $active],
                after: ['is_active' => $active],
                critical: true,
            );

            return $user;
        });
    }

    /**
     * Renvoie une invitation. Retourne faux si l'e-mail n'a pas pu partir.
     */
    public function resendInvitation(User $user): bool
    {
        if (! $user->is_active) {
            throw ValidationException::withMessages(['invitation' => 'Ce compte est désactivé.']);
        }

        if ($user->last_login_at !== null) {
            throw ValidationException::withMessages([
                'invitation' => 'Ce compte s\'est déjà connecté : la personne peut utiliser « Mot de passe oublié ».',
            ]);
        }

        return $this->invite($user);
    }

    /**
     * Envoie l'invitation sans jamais faire échouer l'action en cours si la messagerie est indisponible.
     */
    public function invite(User $user): bool
    {
        try {
            $this->links->sendInvitation($user);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private function guardUpdate(User $user, array $before, array $data, User $actor): void
    {
        $newRoles = $this->normalize($data['roles']);
        $departmentId = $this->nullableInt($data['department_id'] ?? null);

        if ($actor->is($user)) {
            $changed = $this->normalize($before['roles']) !== $newRoles
                || $before['department_id'] !== $departmentId
                || $before['laboratory_ids'] !== $this->normalize(array_map('intval', $data['laboratory_ids'] ?? []))
                || $before['filiere_ids'] !== $this->normalize(array_map('intval', $data['filiere_ids'] ?? []))
                || $before['classe_ids'] !== $this->normalize(array_map('intval', $data['classe_ids'] ?? []));

            if ($changed) {
                throw ValidationException::withMessages([
                    'roles' => 'Vous ne pouvez pas modifier vos propres rôles ni votre périmètre.',
                ]);
            }
        }

        $wasAdmin = in_array(RoleName::TechnicalAdmin->value, $before['roles'], true);
        $staysAdmin = in_array(RoleName::TechnicalAdmin->value, $newRoles, true);

        if ($wasAdmin && ! $staysAdmin && $user->is_active && $this->otherActiveAdmins($user) === 0) {
            throw ValidationException::withMessages([
                'roles' => 'Le dernier administrateur technique actif ne peut pas perdre ce rôle.',
            ]);
        }

        $headed = Department::where('head_id', $user->id)->first();

        if ($headed !== null) {
            $stillHead = in_array(RoleName::DepartmentHead->value, $newRoles, true)
                && $departmentId === (int) $headed->id;

            if (! $stillHead) {
                throw ValidationException::withMessages([
                    'roles' => 'Ce compte est le chef du département « '.$headed->name.' ». Désignez d\'abord un autre chef (écran des départements).',
                ]);
            }
        }
    }

    private function guardDepartmentHead(?User $user, array $data): void
    {
        if (! in_array(RoleName::DepartmentHead->value, $data['roles'], true)) {
            return;
        }

        $departmentId = $this->nullableInt($data['department_id'] ?? null);

        if ($departmentId === null) {
            return;
        }

        $department = Department::find($departmentId);

        if ($department !== null && $department->head_id !== null && (int) $department->head_id !== (int) $user?->id) {
            throw ValidationException::withMessages([
                'department_id' => 'Le département « '.$department->name.' » a déjà un chef de département.',
            ]);
        }
    }

    private function syncAssignments(User $user, array $data): void
    {
        $roleIds = collect($data['roles'])
            ->map(fn (string $name) => Role::firstOrCreate(
                ['name' => $name],
                ['label' => RoleName::from($name)->label()],
            )->id)
            ->all();

        $user->roles()->sync($roleIds);
        $user->laboratories()->sync($data['laboratory_ids'] ?? []);
        $user->filieres()->sync($data['filiere_ids'] ?? []);
        $user->classes()->sync($data['classe_ids'] ?? []);

        if (in_array(RoleName::DepartmentHead->value, $data['roles'], true) && $user->department_id !== null) {
            Department::whereKey($user->department_id)->update(['head_id' => $user->id]);
        }
    }

    private function snapshot(User $user): array
    {
        return [
            'roles' => $user->roles()->pluck('roles.name')->sort()->values()->all(),
            'department_id' => $user->department_id === null ? null : (int) $user->department_id,
            'laboratory_ids' => $this->ids($user->laboratories()->pluck('laboratories.id')),
            'filiere_ids' => $this->ids($user->filieres()->pluck('filieres.id')),
            'classe_ids' => $this->ids($user->classes()->pluck('classes.id')),
            'is_active' => (bool) $user->is_active,
        ];
    }

    private function isTechnicalAdmin(User $user): bool
    {
        return $user->roles()->where('roles.name', RoleName::TechnicalAdmin->value)->exists();
    }

    private function otherActiveAdmins(User $user): int
    {
        return User::query()
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->whereHas('roles', fn ($query) => $query->where('roles.name', RoleName::TechnicalAdmin->value))
            ->count();
    }

    private function ids(Collection $ids): array
    {
        return $ids->map(fn ($id) => (int) $id)->sort()->values()->all();
    }

    private function normalize(array $values): array
    {
        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
