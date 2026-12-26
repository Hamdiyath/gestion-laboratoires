<?php

namespace Tests\Feature\Access;

use App\Enums\RoleName;
use App\Models\Classe;
use App\Models\Department;
use App\Models\Filiere;
use App\Models\Laboratory;
use App\Models\User;
use App\Services\Auth\AccessScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessScopeTest extends TestCase
{
    use RefreshDatabase;

    private Department $deptA;

    private Department $deptB;

    private Laboratory $labA1;

    private Laboratory $labA2;

    private Laboratory $labB1;

    private Filiere $filiereA;

    private Filiere $filiereB;

    private Classe $classeA1;

    private Classe $classeA2;

    private Classe $classeB1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->deptA = Department::create(['name' => 'Génie électrique', 'code' => 'GE']);
        $this->deptB = Department::create(['name' => 'Génie civil', 'code' => 'GC']);

        $this->labA1 = $this->laboratory($this->deptA, 'LA1');
        $this->labA2 = $this->laboratory($this->deptA, 'LA2');
        $this->labB1 = $this->laboratory($this->deptB, 'LB1');

        $this->filiereA = Filiere::create(['department_id' => $this->deptA->id, 'name' => 'Électronique', 'code' => 'ELN']);
        $this->filiereB = Filiere::create(['department_id' => $this->deptB->id, 'name' => 'Bâtiment', 'code' => 'BAT']);

        $this->classeA1 = $this->classe($this->filiereA, 'ELN1', 'L1');
        $this->classeA2 = $this->classe($this->filiereA, 'ELN2', 'L2');
        $this->classeB1 = $this->classe($this->filiereB, 'BAT1', 'L1');
    }

    private function laboratory(Department $department, string $code): Laboratory
    {
        return Laboratory::create(['department_id' => $department->id, 'name' => 'Labo '.$code, 'code' => $code]);
    }

    private function classe(Filiere $filiere, string $code, string $level): Classe
    {
        return Classe::create(['filiere_id' => $filiere->id, 'name' => 'Classe '.$code, 'code' => $code, 'level' => $level]);
    }

    private function scope(): AccessScope
    {
        return app(AccessScope::class);
    }

    private function userWith(RoleName $role, ?Department $department): User
    {
        return User::factory()->withRole($role)->create(['department_id' => $department?->id]);
    }

    public function test_le_chef_de_departement_voit_les_laboratoires_de_son_departement(): void
    {
        $head = $this->userWith(RoleName::DepartmentHead, $this->deptA);

        $this->assertSame([$this->labA1->id, $this->labA2->id], $this->scope()->laboratoryIds($head));
    }

    public function test_un_chef_de_departement_sans_departement_ne_voit_rien(): void
    {
        $head = $this->userWith(RoleName::DepartmentHead, null);

        $this->assertSame([], $this->scope()->laboratoryIds($head));
    }

    public function test_le_chef_de_laboratoire_voit_ses_laboratoires_affectes(): void
    {
        $head = $this->userWith(RoleName::LaboratoryHead, $this->deptA);
        $head->laboratories()->attach($this->labA1->id);

        $this->assertSame([$this->labA1->id], $this->scope()->laboratoryIds($head));
    }

    public function test_une_affectation_hors_du_departement_est_ignoree(): void
    {
        $head = $this->userWith(RoleName::LaboratoryHead, $this->deptA);
        $head->laboratories()->attach([$this->labA1->id, $this->labB1->id]);

        $this->assertSame([$this->labA1->id], $this->scope()->laboratoryIds($head));
    }

    public function test_l_administrateur_technique_n_a_aucune_donnee_metier(): void
    {
        $admin = $this->userWith(RoleName::TechnicalAdmin, null);
        $admin->laboratories()->attach($this->labA1->id);
        $admin->filieres()->attach($this->filiereA->id);
        $admin->classes()->attach($this->classeA1->id);

        $this->assertSame([], $this->scope()->laboratoryIds($admin));
        $this->assertSame([], $this->scope()->filiereIds($admin));
        $this->assertSame([], $this->scope()->classeIds($admin));
    }

    public function test_une_ligne_d_affectation_ne_donne_aucun_droit_sans_le_bon_role(): void
    {
        $teacher = $this->userWith(RoleName::Teacher, $this->deptA);
        $teacher->laboratories()->attach($this->labA1->id);

        $this->assertSame([], $this->scope()->laboratoryIds($teacher));
    }

    public function test_les_droits_de_plusieurs_roles_s_additionnent_sans_doublon(): void
    {
        $user = User::factory()
            ->withRole(RoleName::DepartmentHead)
            ->withRole(RoleName::LaboratoryHead)
            ->create(['department_id' => $this->deptA->id]);
        $user->laboratories()->attach($this->labA1->id);

        $this->assertSame([$this->labA1->id, $this->labA2->id], $this->scope()->laboratoryIds($user));
    }

    public function test_le_chef_de_departement_voit_les_filieres_et_les_classes_de_son_departement(): void
    {
        $head = $this->userWith(RoleName::DepartmentHead, $this->deptA);

        $this->assertSame([$this->filiereA->id], $this->scope()->filiereIds($head));
        $this->assertSame([$this->classeA1->id, $this->classeA2->id], $this->scope()->classeIds($head));
    }

    public function test_un_professeur_rattache_a_une_filiere_voit_ses_classes(): void
    {
        $teacher = $this->userWith(RoleName::Teacher, $this->deptA);
        $teacher->filieres()->attach($this->filiereA->id);

        $this->assertSame([$this->filiereA->id], $this->scope()->filiereIds($teacher));
        $this->assertSame([$this->classeA1->id, $this->classeA2->id], $this->scope()->classeIds($teacher));
    }

    public function test_un_responsable_de_classe_ne_voit_que_sa_classe(): void
    {
        $head = $this->userWith(RoleName::ClassHead, $this->deptA);
        $head->classes()->attach($this->classeA2->id);

        $this->assertSame([], $this->scope()->filiereIds($head));
        $this->assertSame([$this->classeA2->id], $this->scope()->classeIds($head));
    }

    public function test_une_filiere_d_un_autre_departement_est_ignoree(): void
    {
        $teacher = $this->userWith(RoleName::Teacher, $this->deptA);
        $teacher->filieres()->attach($this->filiereB->id);
        $teacher->classes()->attach($this->classeB1->id);

        $this->assertSame([], $this->scope()->filiereIds($teacher));
        $this->assertSame([], $this->scope()->classeIds($teacher));
    }

    public function test_les_laboratoires_visibles_dependent_du_role(): void
    {
        $admin = $this->userWith(RoleName::TechnicalAdmin, null);
        $deptHead = $this->userWith(RoleName::DepartmentHead, $this->deptA);
        $labHead = $this->userWith(RoleName::LaboratoryHead, $this->deptA);
        $labHead->laboratories()->attach($this->labA2->id);
        $teacher = $this->userWith(RoleName::Teacher, $this->deptA);

        $ids = fn (User $user) => Laboratory::visibleTo($user)->orderBy('id')->pluck('id')->all();

        $this->assertSame([$this->labA1->id, $this->labA2->id, $this->labB1->id], $ids($admin));
        $this->assertSame([$this->labA1->id, $this->labA2->id], $ids($deptHead));
        $this->assertSame([$this->labA2->id], $ids($labHead));
        $this->assertSame([], $ids($teacher));
    }
}
