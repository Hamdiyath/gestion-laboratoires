<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    private function account(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['email' => 'a@exemple.com', 'password' => 'motdepasse1']);
    }

    private function login(string $password = 'motdepasse1')
    {
        return $this->postJson('/api/login', ['email' => 'a@exemple.com', 'password' => $password]);
    }

    public function test_la_connexion_donne_un_jeton_qui_ouvre_me(): void
    {
        $this->account();

        $token = $this->login()->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('email', 'a@exemple.com');
    }

    public function test_un_mauvais_mot_de_passe_ou_un_compte_impose_ne_donne_pas_de_jeton(): void
    {
        $user = $this->account(['must_change_password' => true]);

        $this->login('faux')->assertStatus(422);
        $this->login()->assertForbidden();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_la_deconnexion_revoque_le_jeton(): void
    {
        $user = $this->account();
        $token = $this->login()->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
    }
}
