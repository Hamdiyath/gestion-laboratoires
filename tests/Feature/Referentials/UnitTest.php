<?php

namespace Tests\Feature\Referentials;

use App\Enums\RoleName;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_administrateur_cree_et_desactive_une_unite(): void
    {
        Sanctum::actingAs(User::factory()->withRole(RoleName::TechnicalAdmin)->create());

        $id = $this->postJson('/api/units', ['name' => 'boîte', 'symbol' => 'bte'])->assertCreated()->json('id');
        $this->patchJson("/api/units/$id/status", ['is_active' => false])->assertOk();

        $this->assertFalse(Unit::find($id)->is_active);
        $this->assertDatabaseHas('action_logs', ['action' => 'unit.deactivated']);
    }

    public function test_un_professeur_lit_mais_n_ecrit_pas(): void
    {
        Sanctum::actingAs(User::factory()->withRole(RoleName::Teacher)->create());

        $this->getJson('/api/units')->assertOk();
        $this->postJson('/api/units', ['name' => 'boîte', 'symbol' => 'bte'])->assertForbidden();
    }
}
