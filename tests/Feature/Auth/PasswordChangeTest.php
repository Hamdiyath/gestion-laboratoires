<?php

namespace Tests\Feature\Auth;

use App\Models\ActionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'nouveau-mdp-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['password' => 'ancien-mdp-1'], $attributes));
    }

    private function change(User $user, array $data = [])
    {
        return $this->actingAs($user)->from('/account/password')->put(route('account.password.update'), array_merge([
            'current_password' => 'ancien-mdp-1',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ], $data));
    }

    public function test_un_compte_qui_doit_changer_son_mot_de_passe_est_redirige(): void
    {
        $user = $this->account(['must_change_password' => true]);

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('account.password.edit'))
            ->assertSessionHas('warning');
    }

    public function test_il_ne_peut_consulter_aucune_autre_page(): void
    {
        $user = $this->account(['must_change_password' => true]);

        $this->actingAs($user)->get('/tp-sessions')->assertRedirect(route('account.password.edit'));
        $this->actingAs($user)->get('/search')->assertRedirect(route('account.password.edit'));
    }

    public function test_il_peut_se_deconnecter(): void
    {
        $user = $this->account(['must_change_password' => true]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_un_compte_normal_n_est_pas_redirige(): void
    {
        $this->actingAs($this->account())->get('/dashboard')->assertOk();
    }

    public function test_la_page_s_affiche(): void
    {
        if (! view()->exists('auth.change-password')) {
            $this->markTestSkipped('La vue auth.change-password n\'existe pas encore (Ezéckiel).');
        }

        $this->actingAs($this->account())->get(route('account.password.edit'))->assertOk();
    }

    public function test_un_mauvais_mot_de_passe_actuel_est_refuse(): void
    {
        $user = $this->account();

        $this->change($user, ['current_password' => 'faux'])
            ->assertSessionHasErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);

        $this->assertTrue(Hash::check('ancien-mdp-1', $user->fresh()->password));
    }

    public function test_le_nouveau_mot_de_passe_doit_differer_de_l_actuel(): void
    {
        $this->change($this->account(), ['password' => 'ancien-mdp-1', 'password_confirmation' => 'ancien-mdp-1'])
            ->assertSessionHasErrors('password');
    }

    public function test_un_mot_de_passe_trop_court_ou_non_confirme_est_refuse(): void
    {
        $user = $this->account();

        $this->change($user, ['password' => 'court', 'password_confirmation' => 'court'])->assertSessionHasErrors('password');
        $this->change($user, ['password_confirmation' => 'different'])->assertSessionHasErrors('password');
    }

    public function test_le_changement_enregistre_le_mot_de_passe_et_leve_l_obligation(): void
    {
        $user = $this->account(['must_change_password' => true]);

        $this->change($user)->assertRedirect(route('dashboard'))->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertFalse($user->must_change_password);
    }

    public function test_le_changement_ferme_les_autres_sessions_et_les_jetons(): void
    {
        $user = $this->account();

        DB::table('sessions')->insert(['id' => 'autre-session', 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()]);
        $user->createToken('api');

        $this->change($user)->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('sessions', ['id' => 'autre-session']);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_le_changement_est_journalise_sans_donnee_sensible(): void
    {
        $user = $this->account();

        $this->change($user);

        $log = ActionLog::where('action', 'password.changed')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);

        $everything = json_encode(ActionLog::all()->toArray());
        $this->assertStringNotContainsString(self::NEW_PASSWORD, $everything);
        $this->assertStringNotContainsString('ancien-mdp-1', $everything);
    }

    public function test_un_visiteur_ne_peut_pas_changer_de_mot_de_passe(): void
    {
        $this->put(route('account.password.update'), [])->assertRedirect(route('login'));
    }
}
