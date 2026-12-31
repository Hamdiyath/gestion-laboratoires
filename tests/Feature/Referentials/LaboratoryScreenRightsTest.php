<?php

namespace Tests\Feature\Referentials;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaboratoryScreenRightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_chef_de_laboratoire_ne_voit_que_ce_qu_il_peut_modifier(): void
    {
        $this->withoutVite();
        $department = Department::create(['name' => 'Électrique', 'code' => 'GE']);
        $laboratory = Laboratory::create(['department_id' => $department->id, 'name' => 'Labo L1', 'code' => 'L1']);
        $head = User::factory()->withRole(RoleName::LaboratoryHead)->create(['department_id' => $department->id]);
        $head->laboratories()->attach($laboratory->id);

        $this->actingAs($head)->get(route('admin.laboratories.index'))->assertOk()
            ->assertDontSee(route('admin.laboratories.create'))
            ->assertDontSee(route('admin.laboratories.status', $laboratory));

        $this->actingAs($head)->get(route('admin.laboratories.edit', $laboratory))->assertOk()
            ->assertSee('name="location"', false)
            ->assertDontSee('name="code"', false)
            ->assertDontSee('name="department_id"', false);
    }
}
