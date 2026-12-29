<?php

namespace Tests\Feature\Audit;

use App\Enums\RoleName;
use App\Models\ActionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_l_administrateur_filtre_le_journal(): void
    {
        ActionLog::create(['action' => 'a', 'module' => 'auth']);
        ActionLog::create(['action' => 'b', 'module' => 'users']);

        $page = $this->actingAs(User::factory()->withRole(RoleName::TechnicalAdmin)->create())
            ->get(route('admin.audit-logs', ['module' => 'users']))->assertOk();

        $this->assertSame(['b'], $page->viewData('items')->pluck('action')->all());
    }

    public function test_un_professeur_est_refuse(): void
    {
        $this->actingAs(User::factory()->withRole(RoleName::Teacher)->create())
            ->get(route('admin.audit-logs'))->assertForbidden();
    }
}
