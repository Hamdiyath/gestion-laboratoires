<?php

namespace Tests\Feature\Referentials;

use App\Enums\RoleName;
use App\Models\Classe;
use App\Models\Department;
use App\Models\Filiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferentialManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::factory()->withRole(RoleName::TechnicalAdmin)->create();
    }

    private function department(string $code = 'GE'): Department
    {
        return Department::create(['name' => 'Département '.$code, 'code' => $code]);
    }

    private function filiere(Department $department, string $code = 'ELN'): Filiere
    {
        return Filiere::create(['department_id' => $department->id, 'name' => 'Filière '.$code, 'code' => $code]);
    }

    private function classe(Filiere $filiere, string $code = 'ELN1'): Classe
    {
        return Classe::create(['filiere_id' => $filiere->id, 'name' => 'Classe '.$code, 'code' => $code, 'level' => 'Licence 1']);
    }

    private function userIn(Department $department, RoleName $role): User
    {
        return User::factory()->withRole($role)->create(['department_id' => $department->id]);
    }

    private function sortedIds($relation): array
    {
        return $relation->pluck('users.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
    }

    public function test_un_administrateur_cree_un_departement_et_l_action_est_journalisee(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.departments.store'), ['name' => 'Génie civil', 'code' => 'gc'])
            ->assertRedirect(route('admin.departments.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('departments', ['code' => 'GC', 'name' => 'Génie civil', 'is_active' => true]);
        $this->assertDatabaseHas('action_logs', ['action' => 'department.created', 'user_id' => $admin->id]);
    }

    public function test_un_professeur_ne_peut_pas_gerer_les_referentiels(): void
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();

        $this->actingAs($teacher)->post(route('admin.departments.store'), ['name' => 'X', 'code' => 'XX'])->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.filieres.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.classes.index'))->assertForbidden();

        $this->assertDatabaseMissing('departments', ['code' => 'XX']);
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->post(route('admin.departments.store'), [])->assertRedirect(route('login'));
    }

    public function test_le_code_d_un_departement_est_unique_sans_tenir_compte_de_la_casse(): void
    {
        $this->department('GE');

        $this->actingAs($this->admin())
            ->post(route('admin.departments.store'), ['name' => 'Autre', 'code' => 'ge'])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Department::count());
    }

    public function test_le_chef_ne_se_designe_pas_a_la_creation(): void
    {
        $head = $this->userIn($this->department('GC'), RoleName::DepartmentHead);

        $this->actingAs($this->admin())
            ->post(route('admin.departments.store'), ['name' => 'X', 'code' => 'XX', 'head_id' => $head->id])
            ->assertSessionHasErrors('head_id');

        $this->assertDatabaseMissing('departments', ['code' => 'XX']);
    }

    public function test_le_chef_designe_doit_etre_un_chef_de_departement_actif_du_departement(): void
    {
        $admin = $this->admin();
        $department = $this->department('GE');
        $other = $this->department('GC');

        $candidates = [
            $this->userIn($other, RoleName::DepartmentHead),
            $this->userIn($department, RoleName::Teacher),
            User::factory()->inactive()->withRole(RoleName::DepartmentHead)->create(['department_id' => $department->id]),
        ];

        foreach ($candidates as $candidate) {
            $this->actingAs($admin)
                ->put(route('admin.departments.update', $department), ['name' => 'X', 'code' => 'GE', 'head_id' => $candidate->id])
                ->assertSessionHasErrors('head_id');
        }

        $this->assertNull($department->fresh()->head_id);
    }

    public function test_un_chef_valide_est_enregistre(): void
    {
        $department = $this->department('GE');
        $head = $this->userIn($department, RoleName::DepartmentHead);

        $this->actingAs($this->admin())
            ->put(route('admin.departments.update', $department), ['name' => 'Génie électrique', 'code' => 'GE', 'head_id' => $head->id])
            ->assertRedirect(route('admin.departments.index'));

        $this->assertSame($head->id, (int) $department->fresh()->head_id);
        $this->assertSame('Génie électrique', $department->fresh()->name);
    }

    public function test_un_departement_avec_des_filieres_actives_ne_peut_pas_etre_desactive(): void
    {
        $admin = $this->admin();
        $department = $this->department();
        $filiere = $this->filiere($department);

        $this->actingAs($admin)
            ->patch(route('admin.departments.status', $department), ['is_active' => 0])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($department->fresh()->is_active);

        $filiere->update(['is_active' => false]);

        $this->actingAs($admin)
            ->patch(route('admin.departments.status', $department), ['is_active' => 0])
            ->assertRedirect(route('admin.departments.index'));

        $this->assertFalse($department->fresh()->is_active);
    }

    public function test_la_desactivation_puis_la_reactivation_sont_journalisees(): void
    {
        $admin = $this->admin();
        $department = $this->department();

        $this->actingAs($admin)->patch(route('admin.departments.status', $department), ['is_active' => 0]);
        $this->actingAs($admin)->patch(route('admin.departments.status', $department), ['is_active' => 1]);

        $this->assertTrue($department->fresh()->is_active);
        $this->assertDatabaseHas('action_logs', ['action' => 'department.deactivated', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('action_logs', ['action' => 'department.activated', 'user_id' => $admin->id]);
    }

    public function test_une_filiere_est_creee_avec_ses_responsables(): void
    {
        $department = $this->department();
        $head = $this->userIn($department, RoleName::ClassHead);

        $this->actingAs($this->admin())
            ->post(route('admin.filieres.store'), [
                'name' => 'Électronique',
                'code' => 'eln',
                'department_id' => $department->id,
                'responsible_ids' => [$head->id],
            ])
            ->assertRedirect(route('admin.filieres.index'));

        $filiere = Filiere::where('code', 'ELN')->firstOrFail();

        $this->assertSame([$head->id], $this->sortedIds($filiere->users()));
        $this->assertDatabaseHas('action_logs', ['action' => 'filiere.created']);
    }

    public function test_un_responsable_doit_avoir_le_role_et_le_departement(): void
    {
        $admin = $this->admin();
        $department = $this->department('GE');
        $other = $this->department('GC');

        $candidates = [
            $this->userIn($department, RoleName::Teacher),
            $this->userIn($other, RoleName::ClassHead),
            User::factory()->inactive()->withRole(RoleName::ClassHead)->create(['department_id' => $department->id]),
        ];

        foreach ($candidates as $candidate) {
            $this->actingAs($admin)
                ->post(route('admin.filieres.store'), [
                    'name' => 'Électronique',
                    'code' => 'ELN',
                    'department_id' => $department->id,
                    'responsible_ids' => [$candidate->id],
                ])
                ->assertSessionHasErrors('responsible_ids');
        }

        $this->assertSame(0, Filiere::count());
    }

    public function test_la_mise_a_jour_des_responsables_conserve_les_professeurs(): void
    {
        $department = $this->department();
        $filiere = $this->filiere($department);
        $teacher = $this->userIn($department, RoleName::Teacher);
        $first = $this->userIn($department, RoleName::ClassHead);
        $second = $this->userIn($department, RoleName::ClassHead);
        $filiere->users()->attach([$teacher->id, $first->id]);

        $this->actingAs($this->admin())
            ->put(route('admin.filieres.update', $filiere), [
                'name' => 'Électronique',
                'code' => 'ELN',
                'department_id' => $department->id,
                'responsible_ids' => [$second->id],
            ])
            ->assertRedirect(route('admin.filieres.index'));

        $expected = collect([$teacher->id, $second->id])->sort()->values()->all();

        $this->assertSame($expected, $this->sortedIds($filiere->users()));
    }

    public function test_une_filiere_ne_change_pas_de_departement(): void
    {
        $department = $this->department('GE');
        $other = $this->department('GC');
        $filiere = $this->filiere($department);

        $this->actingAs($this->admin())
            ->put(route('admin.filieres.update', $filiere), ['name' => 'Électronique', 'code' => 'ELN', 'department_id' => $other->id])
            ->assertSessionHasErrors('department_id');

        $this->assertSame($department->id, (int) $filiere->fresh()->department_id);
    }

    public function test_une_filiere_avec_des_classes_actives_ne_peut_pas_etre_desactivee(): void
    {
        $admin = $this->admin();
        $filiere = $this->filiere($this->department());
        $classe = $this->classe($filiere);

        $this->actingAs($admin)
            ->patch(route('admin.filieres.status', $filiere), ['is_active' => 0])
            ->assertSessionHasErrors('is_active');

        $classe->update(['is_active' => false]);

        $this->actingAs($admin)
            ->patch(route('admin.filieres.status', $filiere), ['is_active' => 0])
            ->assertRedirect(route('admin.filieres.index'));

        $this->assertFalse($filiere->fresh()->is_active);
    }

    public function test_une_filiere_ne_se_reactive_pas_sous_un_departement_desactive(): void
    {
        $department = $this->department();
        $filiere = $this->filiere($department);
        $filiere->update(['is_active' => false]);
        $department->update(['is_active' => false]);

        $this->actingAs($this->admin())
            ->patch(route('admin.filieres.status', $filiere), ['is_active' => 1])
            ->assertSessionHasErrors('is_active');

        $this->assertFalse($filiere->fresh()->is_active);
    }

    public function test_une_classe_est_creee_dans_une_filiere_active(): void
    {
        $admin = $this->admin();
        $department = $this->department();
        $filiere = $this->filiere($department);
        $inactive = $this->filiere($department, 'OLD');
        $inactive->update(['is_active' => false]);

        $this->actingAs($admin)
            ->post(route('admin.classes.store'), ['name' => 'Licence 1', 'code' => 'eln1', 'filiere_id' => $filiere->id, 'level' => 'Licence 1'])
            ->assertRedirect(route('admin.classes.index'));

        $this->assertDatabaseHas('classes', ['code' => 'ELN1', 'filiere_id' => $filiere->id]);

        $this->actingAs($admin)
            ->post(route('admin.classes.store'), ['name' => 'Autre', 'code' => 'OLD1', 'filiere_id' => $inactive->id, 'level' => 'Licence 1'])
            ->assertSessionHasErrors('filiere_id');
    }

    public function test_une_classe_ne_change_pas_de_filiere(): void
    {
        $department = $this->department();
        $filiere = $this->filiere($department, 'ELN');
        $other = $this->filiere($department, 'MEC');
        $classe = $this->classe($filiere);

        $this->actingAs($this->admin())
            ->put(route('admin.classes.update', $classe), ['name' => 'Classe', 'code' => 'ELN1', 'filiere_id' => $other->id, 'level' => 'Licence 1'])
            ->assertSessionHasErrors('filiere_id');

        $this->assertSame($filiere->id, (int) $classe->fresh()->filiere_id);
    }

    public function test_le_code_d_une_classe_est_unique(): void
    {
        $filiere = $this->filiere($this->department());
        $this->classe($filiere, 'ELN1');

        $this->actingAs($this->admin())
            ->post(route('admin.classes.store'), ['name' => 'Autre', 'code' => 'eln1', 'filiere_id' => $filiere->id, 'level' => 'Licence 1'])
            ->assertSessionHasErrors('code');
    }

    public function test_les_listes_se_filtrent_par_texte_et_par_etat(): void
    {
        $admin = $this->admin();
        $this->department('GE');
        $this->department('GC');
        $this->department('GI')->update(['is_active' => false]);

        $byText = $this->actingAs($admin)->get(route('admin.departments.index', ['q' => 'gc']))->assertOk();
        $this->assertSame(['GC'], $byText->viewData('items')->pluck('code')->all());

        $inactive = $this->actingAs($admin)->get(route('admin.departments.index', ['is_active' => 0]))->assertOk();
        $this->assertSame(['GI'], $inactive->viewData('items')->pluck('code')->all());
    }

    public function test_les_pages_de_modification_recoivent_les_valeurs(): void
    {
        $admin = $this->admin();
        $department = $this->department('GE');
        $filiere = $this->filiere($department);
        $classe = $this->classe($filiere);

        $page = $this->actingAs($admin)->get(route('admin.departments.edit', $department))->assertOk();
        $this->assertSame('GE', $page->viewData('values')['code']);
        $this->assertSame('PUT', $page->viewData('method'));

        $page = $this->actingAs($admin)->get(route('admin.filieres.edit', $filiere))->assertOk();
        $this->assertEquals($department->id, $page->viewData('values')['department_id']);

        $page = $this->actingAs($admin)->get(route('admin.classes.edit', $classe))->assertOk();
        $this->assertEquals($filiere->id, $page->viewData('values')['filiere_id']);
    }
}
