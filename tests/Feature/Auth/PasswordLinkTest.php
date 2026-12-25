<?php

namespace Tests\Feature\Auth;

use App\Models\ActionLog;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Notifications\AccountInvitationNotification;
use App\Notifications\PasswordResetNotification;
use App\Services\Auth\PasswordLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class PasswordLinkTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'nouveau-mdp-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'prof@exemple.com',
            'password' => 'ancien-mdp-1',
        ], $attributes));
    }

    private function requestReset(string $email = 'prof@exemple.com')
    {
        return $this->from('/forgot-password')->post('/forgot-password', ['email' => $email]);
    }

    private function resetToken(User $user): string
    {
        $this->requestReset($user->email);

        $token = '';
        Notification::assertSentTo($user, PasswordResetNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return $token;
    }

    private function invitationToken(User $user): string
    {
        app(PasswordLinkService::class)->sendInvitation($user);

        $token = '';
        Notification::assertSentTo($user, AccountInvitationNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return $token;
    }

    private function submit(string $flow, User $user, string $token, string $password = self::NEW_PASSWORD, ?string $confirmation = null)
    {
        $url = $flow === 'invitation' ? '/invitation' : '/reset-password';

        return $this->from('/page')->post($url, [
            'token' => $token,
            'email' => $user->email,
            'password' => $password,
            'password_confirmation' => $confirmation ?? $password,
        ]);
    }

    public function test_la_demande_envoie_un_lien_a_un_compte_actif(): void
    {
        $user = $this->account();

        $this->requestReset()
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', PasswordLinkService::REQUEST_STATUS);

        Notification::assertSentTo($user, PasswordResetNotification::class);
    }

    public function test_une_adresse_inconnue_recoit_la_meme_reponse_sans_envoi(): void
    {
        $this->requestReset('inconnu@exemple.com')
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', PasswordLinkService::REQUEST_STATUS);

        Notification::assertNothingSent();
    }

    public function test_un_compte_inactif_ne_recoit_aucun_lien(): void
    {
        $this->account(['is_active' => false]);

        $this->requestReset()
            ->assertSessionHas('status', PasswordLinkService::REQUEST_STATUS);

        Notification::assertNothingSent();
    }

    public function test_une_deuxieme_demande_rapprochee_n_envoie_pas_un_second_lien(): void
    {
        $user = $this->account();

        $this->requestReset();
        $this->requestReset()->assertSessionHas('status', PasswordLinkService::REQUEST_STATUS);

        Notification::assertSentToTimes($user, PasswordResetNotification::class, 1);
    }

    public function test_le_lien_permet_de_choisir_un_nouveau_mot_de_passe(): void
    {
        $user = $this->account(['must_change_password' => true]);
        $token = $this->resetToken($user);

        $this->submit('reset', $user, $token)->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertFalse($user->must_change_password);

        $this->post('/login', ['email' => $user->email, 'password' => self::NEW_PASSWORD])
            ->assertRedirect('/dashboard');
    }

    public function test_un_lien_ne_sert_qu_une_fois(): void
    {
        $user = $this->account();
        $token = $this->resetToken($user);

        $this->submit('reset', $user, $token)->assertRedirect(route('login'));
        $this->submit('reset', $user, $token, 'autre-mdp-2')
            ->assertSessionHasErrors(['email' => PasswordLinkService::INVALID_LINK]);

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_le_nouveau_mot_de_passe_doit_differer_de_l_ancien(): void
    {
        $user = $this->account();
        $token = $this->resetToken($user);

        $this->submit('reset', $user, $token, 'ancien-mdp-1')->assertSessionHasErrors('password');
        $this->submit('reset', $user, $token)->assertRedirect(route('login'));
    }

    public function test_un_mot_de_passe_trop_court_ou_non_confirme_est_refuse(): void
    {
        $user = $this->account();
        $token = $this->resetToken($user);

        $this->submit('reset', $user, $token, 'court')->assertSessionHasErrors('password');
        $this->submit('reset', $user, $token, self::NEW_PASSWORD, 'different')->assertSessionHasErrors('password');
        $this->submit('reset', $user, $token)->assertRedirect(route('login'));
    }

    public function test_un_lien_d_oubli_est_valable_cinquante_neuf_minutes(): void
    {
        $user = $this->account();
        $token = $this->resetToken($user);

        $this->travel(59)->minutes();

        $this->submit('reset', $user, $token)->assertRedirect(route('login'));
    }

    public function test_un_lien_d_oubli_expire_apres_soixante_minutes(): void
    {
        $user = $this->account();
        $token = $this->resetToken($user);

        $this->travel(61)->minutes();

        $this->submit('reset', $user, $token)
            ->assertSessionHasErrors(['email' => PasswordLinkService::INVALID_LINK]);
        $this->assertTrue(Hash::check('ancien-mdp-1', $user->fresh()->password));
    }

    public function test_un_lien_d_invitation_est_valable_soixante_et_onze_heures(): void
    {
        $user = $this->account();
        $token = $this->invitationToken($user);

        $this->travel(71)->hours();

        $this->submit('invitation', $user, $token)->assertRedirect(route('login'));
    }

    public function test_un_lien_d_invitation_expire_apres_soixante_douze_heures(): void
    {
        $user = $this->account();
        $token = $this->invitationToken($user);

        $this->travel(73)->hours();

        $this->submit('invitation', $user, $token)
            ->assertSessionHasErrors(['email' => PasswordLinkService::INVALID_LINK]);
    }

    public function test_une_invitation_n_est_pas_envoyee_a_un_compte_inactif(): void
    {
        $this->expectException(LogicException::class);

        app(PasswordLinkService::class)->sendInvitation($this->account(['is_active' => false]));
    }

    public function test_le_changement_ferme_les_sessions_et_leve_le_blocage(): void
    {
        $user = $this->account();

        DB::table('sessions')->insert([
            'id' => 'session-a-fermer',
            'user_id' => $user->id,
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        for ($i = 0; $i < 5; $i++) {
            (new LoginAttempt)->forceFill([
                'email' => $user->email,
                'ip_address' => '127.0.0.1',
                'successful' => false,
                'created_at' => now(),
            ])->save();
        }

        $token = $this->resetToken($user);
        $this->submit('reset', $user, $token)->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertSame(0, LoginAttempt::where('email', $user->email)->where('successful', false)->count());

        $this->post('/login', ['email' => $user->email, 'password' => self::NEW_PASSWORD])
            ->assertRedirect('/dashboard');
    }

    public function test_le_changement_est_journalise_sans_donnee_sensible(): void
    {
        $user = $this->account();
        $token = $this->resetToken($user);

        $this->submit('reset', $user, $token)->assertRedirect(route('login'));

        $log = ActionLog::where('action', 'password.reset')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);

        $everything = json_encode(ActionLog::all()->toArray());
        $this->assertStringNotContainsString($token, $everything);
        $this->assertStringNotContainsString(self::NEW_PASSWORD, $everything);
        $this->assertStringNotContainsString($user->email, $everything);
    }

    public function test_la_demande_de_lien_est_limitee_a_dix_par_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->requestReset('x@exemple.com');
        }

        $this->requestReset('x@exemple.com')->assertStatus(429);
    }

    public function test_les_pages_s_affichent(): void
    {
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/abc?email=prof@exemple.com')->assertOk();
        $this->get('/invitation/abc?email=prof@exemple.com')->assertOk();
    }
}
