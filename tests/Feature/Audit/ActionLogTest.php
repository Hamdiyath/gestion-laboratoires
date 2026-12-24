<?php

namespace Tests\Feature\Audit;

use App\Models\ActionLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ActionLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_ligne_du_journal_ne_peut_pas_etre_modifiee(): void
    {
        $log = ActionLog::create(['action' => 'test', 'module' => 'test']);

        $this->expectException(LogicException::class);

        $log->update(['action' => 'modifie']);
    }

    public function test_une_ligne_du_journal_ne_peut_pas_etre_supprimee(): void
    {
        $log = ActionLog::create(['action' => 'test', 'module' => 'test']);

        $this->expectException(LogicException::class);

        $log->delete();
    }

    public function test_les_valeurs_avant_et_apres_sont_conservees(): void
    {
        $log = ActionLog::create([
            'action' => 'update',
            'module' => 'users',
            'before_values' => ['is_active' => true],
            'after_values' => ['is_active' => false],
        ]);

        $this->assertSame(['is_active' => false], $log->fresh()->after_values);
    }

    public function test_un_compte_present_dans_le_journal_ne_peut_pas_etre_supprime(): void
    {
        $user = User::factory()->create();
        ActionLog::create(['user_id' => $user->id, 'action' => 'login', 'module' => 'auth']);

        $this->expectException(QueryException::class);

        $user->delete();
    }
}
