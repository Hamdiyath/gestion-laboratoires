<?php

namespace Tests\Feature\Auth;

use App\Models\ActionLog;
use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginLockoutTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email, string $password)
    {
        return $this->from('/login')->post('/login', ['email' => $email, 'password' => $password]);
    }

    private function account(string $email = 'prof@exemple.com'): User
    {
        return User::factory()->create(['email' => $email, 'password' => 'motdepasse1']);
    }

    private function recordAttempt(string $email, string $ip, bool $successful, int $minutesAgo = 0): void
    {
        (new LoginAttempt)->forceFill([
            'email' => $email,
            'ip_address' => $ip,
            'successful' => $successful,
            'created_at' => now()->subMinutes($minutesAgo),
        ])->save();
    }

    private function recordFailures(string $email, string $ip, int $count, int $minutesAgo = 0): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->recordAttempt($email, $ip, false, $minutesAgo);
        }
    }

    public function test_cinq_echecs_bloquent_meme_avec_le_bon_mot_de_passe(): void
    {
        $this->account();

        for ($i = 0; $i < 5; $i++) {
            $this->login('prof@exemple.com', 'faux');
        }

        $this->login('prof@exemple.com', 'motdepasse1')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Trop de tentatives. Réessayez dans 30 minutes.']);

        $this->assertGuest();
    }

    public function test_le_blocage_ne_touche_pas_une_autre_adresse_reseau(): void
    {
        $user = $this->account();
        $this->recordFailures('prof@exemple.com', '10.0.0.1', 5);

        $this->login('prof@exemple.com', 'motdepasse1')->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_le_blocage_ne_touche_pas_une_autre_adresse_e_mail(): void
    {
        $this->account('prof@exemple.com');
        $autre = $this->account('autre@exemple.com');
        $this->recordFailures('prof@exemple.com', '127.0.0.1', 5);

        $this->login('autre@exemple.com', 'motdepasse1')->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($autre);
    }

    public function test_le_blocage_prend_fin_apres_trente_minutes(): void
    {
        $user = $this->account();
        $this->recordFailures('prof@exemple.com', '127.0.0.1', 5, 31);

        $this->login('prof@exemple.com', 'motdepasse1')->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_une_tentative_bloquee_ne_prolonge_pas_le_blocage(): void
    {
        $this->account();
        $this->recordFailures('prof@exemple.com', '127.0.0.1', 5, 29);

        $this->login('prof@exemple.com', 'motdepasse1')->assertRedirect('/login');

        $this->assertSame(5, LoginAttempt::count());
        $this->assertGuest();
    }

    public function test_une_adresse_inexistante_est_bloquee_avec_le_meme_message(): void
    {
        $this->recordFailures('inconnu@exemple.com', '127.0.0.1', 5);

        $this->login('inconnu@exemple.com', 'motdepasse1')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Trop de tentatives. Réessayez dans 30 minutes.']);
    }

    public function test_une_connexion_reussie_remet_le_compteur_a_zero(): void
    {
        $user = $this->account();
        $this->recordFailures('prof@exemple.com', '127.0.0.1', 4, 5);
        $this->recordAttempt('prof@exemple.com', '127.0.0.1', true, 3);
        $this->recordFailures('prof@exemple.com', '127.0.0.1', 4, 1);

        $this->login('prof@exemple.com', 'motdepasse1')->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_un_blocage_est_journalise_sans_l_adresse_saisie(): void
    {
        $user = $this->account();
        $this->recordFailures('prof@exemple.com', '127.0.0.1', 5);

        $this->login('prof@exemple.com', 'motdepasse1');

        $log = ActionLog::where('action', 'login.blocked')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertArrayHasKey('seconds_remaining', $log->after_values);
        $this->assertStringNotContainsString('prof@exemple.com', json_encode($log->toArray()));
    }

    public function test_vingt_echecs_sur_un_compte_declenchent_une_alerte_unique(): void
    {
        $user = $this->account();

        for ($i = 1; $i <= 19; $i++) {
            $this->recordAttempt('prof@exemple.com', '10.0.0.'.$i, false, 1);
        }

        $this->login('prof@exemple.com', 'faux');
        $this->login('prof@exemple.com', 'faux');

        $this->assertSame(1, ActionLog::where('action', 'login.suspicious')->count());
        $this->assertSame($user->id, ActionLog::where('action', 'login.suspicious')->first()->user_id);
    }

    public function test_la_limitation_de_debit_renvoie_429_apres_dix_requetes(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => 'x@exemple.com', 'password' => 'faux']);
        }

        $this->post('/login', ['email' => 'x@exemple.com', 'password' => 'faux'])->assertStatus(429);
    }

    public function test_la_duree_de_session_est_de_trente_minutes(): void
    {
        $this->assertSame(30, config('session.lifetime'));
    }
}
