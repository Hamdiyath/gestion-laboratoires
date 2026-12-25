<?php

namespace Tests\Feature\Access;

use App\Enums\RoleName;
use App\Models\ActionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'role:technical_admin'])
            ->get('/_test/admin', fn () => 'ok')
            ->name('test.admin');

        Route::middleware(['web', 'auth', 'role:department_head,laboratory_head'])
            ->get('/_test/chefs', fn () => 'ok');

        Route::middleware(['web', 'auth', 'role:role_inexistant'])
            ->get('/_test/inconnu', fn () => 'ok');
    }

    private function userWith(RoleName $role): User
    {
        return User::factory()->withRole($role)->create();
    }

    public function test_un_administrateur_technique_accede_a_une_page_d_administration(): void
    {
        $this->actingAs($this->userWith(RoleName::TechnicalAdmin))
            ->get('/_test/admin')
            ->assertOk()
            ->assertSee('ok');
    }

    public function test_un_professeur_est_refuse_et_le_refus_est_journalise(): void
    {
        $teacher = $this->userWith(RoleName::Teacher);

        $this->actingAs($teacher)->get('/_test/admin')->assertForbidden();

        $log = ActionLog::where('action', 'access.denied')->firstOrFail();
        $this->assertSame($teacher->id, $log->user_id);
        $this->assertSame('test.admin', $log->after_values['route']);
        $this->assertSame(['technical_admin'], $log->after_values['required_roles']);
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/_test/admin')->assertRedirect(route('login'));

        $this->assertDatabaseCount('action_logs', 0);
    }

    public function test_un_compte_desactive_est_refuse_meme_avec_le_bon_role(): void
    {
        $admin = User::factory()->inactive()->withRole(RoleName::TechnicalAdmin)->create();

        $this->actingAs($admin)->get('/_test/admin')->assertForbidden();
    }

    public function test_il_suffit_d_avoir_un_des_roles_demandes(): void
    {
        $this->actingAs($this->userWith(RoleName::LaboratoryHead))->get('/_test/chefs')->assertOk();
        $this->actingAs($this->userWith(RoleName::DepartmentHead))->get('/_test/chefs')->assertOk();
        $this->actingAs($this->userWith(RoleName::Teacher))->get('/_test/chefs')->assertForbidden();
    }

    public function test_un_nom_de_role_inconnu_refuse_tout_le_monde(): void
    {
        $this->actingAs($this->userWith(RoleName::TechnicalAdmin))->get('/_test/inconnu')->assertForbidden();
    }

    public function test_le_cumul_de_roles_ouvre_les_pages_de_chacun_des_roles(): void
    {
        $user = User::factory()
            ->withRole(RoleName::Teacher)
            ->withRole(RoleName::TechnicalAdmin)
            ->create();

        $this->actingAs($user)->get('/_test/admin')->assertOk();
    }
}
