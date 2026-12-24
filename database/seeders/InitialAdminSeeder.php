<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class InitialAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('INITIAL_ADMIN_EMAIL');
        $password = env('INITIAL_ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('INITIAL_ADMIN_EMAIL ou INITIAL_ADMIN_PASSWORD absent du .env : aucun administrateur créé.');

            return;
        }

        if (strlen($password) < 8) {
            throw new RuntimeException('INITIAL_ADMIN_PASSWORD doit contenir au moins 8 caractères.');
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrateur',
                'first_name' => 'Technique',
                'password' => $password,
                'is_active' => true,
                'must_change_password' => true,
            ],
        );

        $role = Role::where('name', RoleName::TechnicalAdmin->value)->firstOrFail();
        $admin->roles()->syncWithoutDetaching([$role->id]);
    }
}
