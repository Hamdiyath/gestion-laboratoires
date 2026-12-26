<?php

namespace Tests\Feature\Accounts;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPagesTest extends TestCase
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

    public function test_la_liste_se_filtre_par_role(): void
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        User::factory()->withRole(RoleName::LaboratoryHead)->create();

        $response = $this->actingAs($this->admin())->get(route('admin.users.index', ['role' => 'teacher']))->assertOk();

        $this->assertSame([$teacher->id], $response->viewData('users')->pluck('id')->all());
    }

    public function test_la_liste_se_filtre_par_texte(): void
    {
        User::factory()->withRole(RoleName::Teacher)->create(['name' => 'Agossou']);
        $other = User::factory()->withRole(RoleName::Teacher)->create(['name' => 'Hounkpatin']);

        $response = $this->actingAs($this->admin())->get(route('admin.users.index', ['q' => 'HOUNK']))->assertOk();

        $this->assertSame([$other->id], $response->viewData('users')->pluck('id')->all());
    }

    public function test_la_page_de_creation_recoit_les_listes(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.users.create'))->assertOk();

        $this->assertArrayHasKey('teacher', $response->viewData('roles'));
        $this->assertSame(route('admin.users.store'), $response->viewData('action'));
    }

    public function test_la_page_de_modification_recoit_les_valeurs_du_compte(): void
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();

        $response = $this->actingAs($this->admin())->get(route('admin.users.edit', $teacher))->assertOk();

        $this->assertSame(['teacher'], $response->viewData('values')['roles']);
        $this->assertSame('PUT', $response->viewData('method'));
    }
}
