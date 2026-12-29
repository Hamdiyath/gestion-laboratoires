<?php

namespace Tests\Feature\Referentials;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaboratoryManagementTest extends TestCase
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

    public function test_un_laboratoire_est_cree_avec_son_chef_puis_modifie(): void
    {
        $admin = $this->admin();
        $department = $this->department();
        $head = User::factory()->withRole(RoleName::LaboratoryHead)->create(['department_id' => $department->id]);
        $data = ['name' => 'Labo 1', 'code' => 'lab1', 'department_id' => $department->id, 'user_ids' => [$head->id]];

        $this->actingAs($admin)
            ->post(route('admin.laboratories.store'), $data)
            ->assertRedirect(route('admin.laboratories.index'));

        $laboratory = Laboratory::where('code', 'LAB1')->firstOrFail();
        $this->assertSame(1, $laboratory->users()->count());

        $this->actingAs($admin)->get(route('admin.laboratories.index'))->assertOk()->assertSee('Labo 1');
        $this->actingAs($admin)->get(route('admin.laboratories.edit', $laboratory))->assertOk()->assertSee('Labo 1');

        $this->actingAs($admin)
            ->put(route('admin.laboratories.update', $laboratory), ['name' => 'Labo 2', 'location' => 'Bâtiment A', 'user_ids' => []] + $data)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('laboratories', ['code' => 'LAB1', 'name' => 'Labo 2', 'location' => 'Bâtiment A']);
        $this->assertSame(0, $laboratory->users()->count());
    }

    public function test_le_chef_doit_appartenir_au_departement(): void
    {
        $department = $this->department();
        $other = $this->department('GC');
        $head = User::factory()->withRole(RoleName::LaboratoryHead)->create(['department_id' => $other->id]);

        $this->actingAs($this->admin())
            ->post(route('admin.laboratories.store'), ['name' => 'X', 'code' => 'XX', 'department_id' => $department->id, 'user_ids' => [$head->id]])
            ->assertSessionHasErrors('user_ids');

        $this->assertDatabaseMissing('laboratories', ['code' => 'XX']);
    }

    public function test_un_laboratoire_se_desactive(): void
    {
        $laboratory = Laboratory::create(['department_id' => $this->department()->id, 'name' => 'L', 'code' => 'L1']);

        $this->actingAs($this->admin())
            ->patch(route('admin.laboratories.status', $laboratory), ['is_active' => 0])
            ->assertRedirect(route('admin.laboratories.index'));

        $this->assertFalse($laboratory->fresh()->is_active);
    }

    public function test_un_professeur_ne_gere_pas_les_laboratoires(): void
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();

        $this->actingAs($teacher)->get(route('admin.laboratories.index'))->assertForbidden();
    }
}
