<?php

namespace Tests\Feature\Auth;

use App\Models\ActionLog;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\Auth\LoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email, string $password)
    {
        return $this->from('/login')->post('/login', ['email' => $email, 'password' => $password]);
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'prof@exemple.com',
            'password' => 'motdepasse1',
        ], $attributes));
    }

    public function test_un_compte_actif_se_connecte_avec_le_bon_mot_de_passe(): void
    {
        $user = $this->account();

        $this->login('prof@exemple.com', 'motdepasse1')->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_un_mauvais_mot_de_passe_est_refuse(): void
    {
        $this->account();

        $this->login('prof@exemple.com', 'faux')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => LoginService::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_une_adresse_inconnue_donne_le_meme_message(): void
    {
        $this->login('inconnu@exemple.com', 'motdepasse1')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => LoginService::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_un_compte_inactif_est_refuse_avec_le_meme_message(): void
    {
        $this->account(['is_active' => false]);

        $this->login('prof@exemple.com', 'motdepasse1')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => LoginService::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_l_adresse_est_insensible_a_la_casse(): void
    {
        $user = $this->account(['email' => 'Prof@Exemple.com']);

        $this->login('prof@exemple.com', 'motdepasse1')->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_une_connexion_reussie_remet_les_echecs_a_zero(): void
    {
        $user = $this->account(['failed_login_attempts' => 3]);

        $this->login('prof@exemple.com', 'motdepasse1');

        $user->refresh();
        $this->assertSame(0, $user->failed_login_attempts);
        $this->assertNotNull($user->last_login_at);
    }

    public function test_un_echec_est_journalise_sans_donnee_sensible(): void
    {
        $user = $this->account();

        $this->login('prof@exemple.com', 'secret-tape-par-erreur');

        $log = ActionLog::where('action', 'login.failed')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('wrong_password', $log->after_values['reason']);
        $this->assertStringNotContainsString('secret-tape-par-erreur', json_encode($log->toArray()));
        $this->assertStringNotContainsString('prof@exemple.com', json_encode($log->toArray()));
    }

    public function test_un_echec_sur_adresse_inconnue_est_journalise_sans_utilisateur(): void
    {
        $this->login('inconnu@exemple.com', 'motdepasse1');

        $log = ActionLog::where('action', 'login.failed')->firstOrFail();
        $this->assertNull($log->user_id);
        $this->assertSame('unknown_account', $log->after_values['reason']);
    }

    public function test_une_connexion_reussie_est_journalisee(): void
    {
        $user = $this->account();

        $this->login('prof@exemple.com', 'motdepasse1');

        $this->assertDatabaseHas('action_logs', [
            'action' => 'login.success',
            'user_id' => $user->id,
            'entity_type' => 'User',
        ]);
    }

    public function test_chaque_tentative_est_enregistree(): void
    {
        $this->account();

        $this->login('prof@exemple.com', 'faux');
        $this->login('prof@exemple.com', 'motdepasse1');

        $this->assertSame(2, LoginAttempt::count());
        $this->assertSame(1, LoginAttempt::where('successful', false)->count());
    }

    public function test_la_deconnexion_ferme_la_session_et_est_journalisee(): void
    {
        $user = User::factory()->create();
        /** @var User $user */
        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseHas('action_logs', ['action' => 'logout', 'user_id' => $user->id]);
    }

    public function test_les_champs_sont_obligatoires_et_l_adresse_doit_etre_valide(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);

        $this->from('/login')
            ->post('/login', ['email' => 'pas-une-adresse', 'password' => 'x'])
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }
}
