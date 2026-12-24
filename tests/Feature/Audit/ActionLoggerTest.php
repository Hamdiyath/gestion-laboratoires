<?php

namespace Tests\Feature\Audit;

use App\Models\ActionLog;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Tests\TestCase;

class ActionLoggerTest extends TestCase
{
    use RefreshDatabase;

    private function logger(): ActionLogger
    {
        return app(ActionLogger::class);
    }

    public function test_l_utilisateur_connecte_et_l_identifiant_de_requete_sont_remplis(): void
    {   /** @var User $user */
        $user = User::factory()->create();
        $this->actingAs($user);

        $log = $this->logger()->record('connexion', 'auth');

        $this->assertSame($user->id, $log->user_id);
        $this->assertNotEmpty($log->request_id);
    }

    public function test_l_ecriture_fonctionne_sans_utilisateur_connecte(): void
    {
        $log = $this->logger()->record('connexion.echec', 'auth');

        $this->assertNull($log->user_id);
        $this->assertDatabaseCount('action_logs', 1);
    }

    public function test_l_element_concerne_est_enregistre(): void
    {
        $user = User::factory()->create();

        $log = $this->logger()->record('compte.cree', 'users', $user);

        $this->assertSame('User', $log->entity_type);
        $this->assertSame($user->id, $log->entity_id);
    }

    public function test_les_valeurs_sensibles_sont_masquees(): void
    {
        $log = $this->logger()->record(
            'compte.modifie',
            'users',
            null,
            ['password' => 'ancien-secret', 'name' => 'Dupont'],
            [
                'password' => 'nouveau-secret',
                'must_change_password' => true,
                'profil' => ['api_key' => 'cle-123', 'reset_token' => 'abc'],
            ],
        );

        $log = ActionLog::find($log->id);

        $this->assertSame('[masqué]', $log->before_values['password']);
        $this->assertSame('Dupont', $log->before_values['name']);
        $this->assertSame('[masqué]', $log->after_values['password']);
        $this->assertTrue($log->after_values['must_change_password']);
        $this->assertSame('[masqué]', $log->after_values['profil']['api_key']);
        $this->assertSame('[masqué]', $log->after_values['profil']['reset_token']);
        $this->assertStringNotContainsString('secret', json_encode([$log->before_values, $log->after_values]));
    }

    public function test_une_action_critique_echoue_si_le_journal_echoue(): void
    {
        $this->expectException(QueryException::class);

        $this->logger()->record('role.change', 'users', userId: 999999, critical: true);
    }

    public function test_une_action_non_critique_continue_si_le_journal_echoue(): void
    {
        Exceptions::fake();

        $result = $this->logger()->record('consultation', 'users', userId: 999999);

        $this->assertNull($result);
        Exceptions::assertReported(QueryException::class);
        $this->assertDatabaseCount('action_logs', 0);
    }
}
