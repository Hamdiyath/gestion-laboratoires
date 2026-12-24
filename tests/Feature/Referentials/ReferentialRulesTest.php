<?php

namespace Tests\Feature\Referentials;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Department;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferentialRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_code_d_un_departement_est_unique(): void
    {
        Department::create(['name' => 'Génie électrique', 'code' => 'GE']);

        $this->expectException(QueryException::class);

        Department::create(['name' => 'Autre', 'code' => 'GE']);
    }

    public function test_un_utilisateur_ne_dirige_qu_un_departement(): void
    {
        $head = User::factory()->create();
        Department::create(['name' => 'A', 'code' => 'AA', 'head_id' => $head->id]);

        $this->expectException(QueryException::class);

        Department::create(['name' => 'B', 'code' => 'BB', 'head_id' => $head->id]);
    }

    public function test_un_departement_avec_des_laboratoires_ne_peut_pas_etre_supprime(): void
    {
        $department = Department::create(['name' => 'A', 'code' => 'AA']);
        Laboratory::create(['department_id' => $department->id, 'name' => 'Labo 1', 'code' => 'L1']);

        $this->expectException(QueryException::class);

        $department->delete();
    }

    public function test_la_cle_du_chef_est_videe_si_le_compte_disparait(): void
    {
        $head = User::factory()->create();
        $department = Department::create(['name' => 'A', 'code' => 'AA', 'head_id' => $head->id]);

        $head->delete();

        $this->assertNull($department->fresh()->head_id);
    }

    public function test_une_categorie_est_unique_par_nom_et_par_type(): void
    {
        Category::create(['name' => 'Fils', 'type' => CategoryType::Equipment]);
        Category::create(['name' => 'Fils', 'type' => CategoryType::Consumable]);

        $this->assertSame(2, Category::count());
        $this->assertSame(CategoryType::Equipment, Category::where('type', 'equipment')->first()->type);

        $this->expectException(QueryException::class);

        Category::create(['name' => 'Fils', 'type' => CategoryType::Consumable]);
    }

    public function test_les_seeders_de_reference_sont_relancables(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->seed(UnitSeeder::class);
        $this->seed(UnitSeeder::class);

        $this->assertSame(5, Role::count());
        $this->assertSame(5, Unit::count());
        $this->assertDatabaseHas('roles', ['name' => 'teacher', 'label' => 'Professeur']);
    }
}
