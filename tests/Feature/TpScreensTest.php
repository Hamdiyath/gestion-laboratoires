<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TpScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_est_renvoye_a_la_connexion(): void
    {
        $this->get('/tp-sessions')->assertRedirect(route('login'));
    }

    public function test_un_professeur_voit_le_planning_et_le_formulaire(): void
    {
        $user = User::forceCreate([
            'name' => 'Test', 'first_name' => 'Prof', 'email' => 'prof@example.com', 'password' => 'secret-password', 'is_active' => true,
        ]);
        $role = DB::table('roles')->where('name', 'teacher')->value('id')
            ?? DB::table('roles')->insertGetId(['name' => 'teacher', 'label' => 'Professeur', 'created_at' => now()]);
        $user->roles()->attach($role, ['created_at' => now()]);

        $this->actingAs($user)->get('/tp-sessions')->assertOk();
        $this->actingAs($user)->get('/tp-sessions/create')->assertOk();
    }
}
