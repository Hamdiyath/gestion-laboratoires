<?php

namespace Tests\Feature\Referentials;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaboratoryPermissionTest extends TestCase
{
    use RefreshDatabase;

    private Department $ge;

    private Department $gc;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ge = Department::create(['name' => 'Électrique', 'code' => 'GE']);
        $this->gc = Department::create(['name' => 'Civil', 'code' => 'GC']);
    }

    private function user(RoleName $role, ?Department $department = null): User
    {
        return User::factory()->withRole($role)->create(['department_id' => $department?->id]);
    }

    private function lab(Department $department, string $code): Laboratory
    {
        return Laboratory::create(['department_id' => $department->id, 'name' => 'Labo '.$code, 'code' => $code]);
    }

    private function payload(Department $department, array $extra = []): array
    {
        return $extra + ['name' => 'Labo réseaux', 'code' => 'res', 'department_id' => $department->id];
    }

    public function test_un_chef_de_departement_cree_dans_son_departement_seulement(): void
    {
        $head = $this->user(RoleName::DepartmentHead, $this->ge);

        $this->actingAs($head)->post(route('admin.laboratories.store'), $this->payload($this->gc))
            ->assertSessionHasErrors('department_id');

        $this->actingAs($head)->post(route('admin.laboratories.store'), $this->payload($this->ge))
            ->assertRedirect(route('admin.laboratories.index'));

        $this->assertDatabaseHas('laboratories', ['code' => 'RES', 'department_id' => $this->ge->id]);
    }

    public function test_un_chef_de_laboratoire_ne_change_que_la_localisation_et_la_description(): void
    {
        $lab = $this->lab($this->ge, 'L1');
        $head = $this->user(RoleName::LaboratoryHead, $this->ge);
        $head->laboratories()->attach($lab->id);

        $this->actingAs($head)->put(route('admin.laboratories.update', $lab), [
            'name' => 'Pirate', 'code' => 'XX', 'location' => 'Bâtiment B',
        ])->assertRedirect(route('admin.laboratories.index'));

        $lab->refresh();
        $this->assertSame('Labo L1', $lab->name);
        $this->assertSame('L1', $lab->code);
        $this->assertSame('Bâtiment B', $lab->location);
    }

    public function test_un_chef_de_laboratoire_ne_cree_ni_ne_desactive(): void
    {
        $lab = $this->lab($this->ge, 'L1');
        $head = $this->user(RoleName::LaboratoryHead, $this->ge);
        $head->laboratories()->attach($lab->id);

        $this->actingAs($head)->post(route('admin.laboratories.store'), $this->payload($this->ge))->assertForbidden();
        $this->actingAs($head)->patch(route('admin.laboratories.status', $lab), ['is_active' => 0])->assertForbidden();
    }

    public function test_un_laboratoire_hors_perimetre_est_introuvable(): void
    {
        $lab = $this->lab($this->gc, 'C1');
        $head = $this->user(RoleName::DepartmentHead, $this->ge);

        $this->actingAs($head)->put(route('admin.laboratories.update', $lab), [])->assertNotFound();
        $this->actingAs($head)->patch(route('admin.laboratories.status', $lab), ['is_active' => 0])->assertNotFound();
    }

    public function test_les_chefs_affectes_doivent_etre_du_departement(): void
    {
        $admin = $this->user(RoleName::TechnicalAdmin);
        $outsider = $this->user(RoleName::LaboratoryHead, $this->gc);

        $this->actingAs($admin)
            ->post(route('admin.laboratories.store'), $this->payload($this->ge, ['user_ids' => [$outsider->id]]))
            ->assertSessionHasErrors('user_ids');
    }

    public function test_on_ne_retire_pas_le_dernier_laboratoire_d_un_chef(): void
    {
        $admin = $this->user(RoleName::TechnicalAdmin);
        $lab = $this->lab($this->ge, 'L1');
        $head = $this->user(RoleName::LaboratoryHead, $this->ge);
        $head->laboratories()->attach($lab->id);

        $this->actingAs($admin)
            ->put(route('admin.laboratories.update', $lab), ['name' => 'Labo L1', 'code' => 'L1', 'department_id' => $this->ge->id])
            ->assertSessionHasErrors('user_ids');

        $this->assertSame(1, $lab->users()->count());
    }

    public function test_la_desactivation_est_journalisee(): void
    {
        $lab = $this->lab($this->ge, 'L1');

        $this->actingAs($this->user(RoleName::DepartmentHead, $this->ge))
            ->patch(route('admin.laboratories.status', $lab), ['is_active' => 0]);

        $this->assertFalse($lab->fresh()->is_active);
        $this->assertDatabaseHas('action_logs', ['action' => 'laboratory.deactivated']);
    }

    public function test_la_liste_est_limitee_au_perimetre_et_fermee_aux_professeurs(): void
    {
        $mine = $this->lab($this->ge, 'L1');
        $this->lab($this->gc, 'C1');

        $page = $this->actingAs($this->user(RoleName::DepartmentHead, $this->ge))
            ->get(route('admin.laboratories.index'))->assertOk();
        $this->assertSame([$mine->id], $page->viewData('items')->pluck('id')->all());

        $this->actingAs($this->user(RoleName::Teacher, $this->ge))
            ->get(route('admin.laboratories.index'))->assertForbidden();
    }
}
