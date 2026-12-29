<?php

namespace Tests\Feature\Access;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_les_pages_internes_renvoient_les_visiteurs_vers_la_connexion(): void
    {
        $pages = [
            '/dashboard', '/tp-sessions', '/tp-sessions/create', '/search', '/reports/needs',
            '/admin/audit-logs', '/admin/departments', '/admin/filieres', '/admin/laboratories', '/admin/classes',
        ];

        foreach ($pages as $page) {
            $this->get($page)->assertRedirect(route('login'));
        }
    }

    public function test_les_pages_publiques_restent_accessibles(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/forgot-password')->assertOk();
    }

    public function test_un_utilisateur_connecte_voit_le_tableau_de_bord(): void
    {
        $user = User::factory()->withRole(RoleName::Teacher)->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
