<?php

namespace Tests\Feature\Registration;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationScreensTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_les_pages_publiques_s_affichent(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('registration.create'));
        $this->get(route('registration.create'))->assertOk()->assertSee(route('registration.send'));
        $this->get(route('registration.verify'))->assertOk()->assertSee('password_confirmation');
    }

    public function test_l_administrateur_voit_la_page_d_import(): void
    {
        $admin = User::factory()->withRole(RoleName::TechnicalAdmin)->create();

        $this->actingAs($admin)->get(route('admin.registry.create'))->assertOk()->assertSee('telephone');
    }
}
