<?php

namespace Tests\Feature\Inventory;

use App\Enums\RoleName;
use App\Models\Consumable;
use App\Models\User;
use Database\Seeders\InventorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private Consumable $wire;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, UnitSeeder::class, InventorySeeder::class]);
        $this->wire = Consumable::firstOrFail();
    }

    private function login(RoleName $role): void
    {
        Sanctum::actingAs(User::factory()->withRole($role)->create());
    }

    public function test_le_stock_est_mis_a_jour_et_jamais_negatif(): void
    {
        $this->login(RoleName::TechnicalAdmin);
        $url = "/api/consumables/{$this->wire->id}/movements";

        $this->postJson($url, ['type' => 'usage', 'quantity' => 3])->assertCreated()->assertJsonPath('stock_after', 17);
        $this->postJson($url, ['type' => 'usage', 'quantity' => 18])->assertUnprocessable();
        $this->assertDatabaseHas('action_logs', ['action' => 'usage', 'module' => 'inventory']);
    }

    public function test_les_droits_sont_respectes(): void
    {
        $this->getJson('/api/equipment')->assertUnauthorized();

        $this->login(RoleName::Teacher);
        $this->getJson('/api/equipment')->assertForbidden();

        $this->login(RoleName::LaboratoryHead); // sans laboratoire affecté
        $this->getJson('/api/equipment')->assertOk()->assertJsonPath('total', 0);
        $this->getJson("/api/consumables/{$this->wire->id}")->assertForbidden();
    }

    public function test_import_export_rapports_et_etat_de_besoins(): void
    {
        $this->login(RoleName::TechnicalAdmin);
        $csv = "laboratory_code,name,unit,quantity,alert_threshold\nLAB-TEST,Vis,pièce,2,10\nLAB-TEST,Vis,pièce,2,10\nXXX,Clou,pièce,1,1\n";

        $response = $this->post('/api/inventory/import/consumables', ['file' => UploadedFile::fake()->createWithContent('stock.csv', $csv)])
            ->assertOk()->assertJsonPath('imported', 1);
        $this->assertCount(2, $response->json('errors'));

        foreach (['export/equipment', 'export/consumables', 'template/equipment'] as $path) {
            $this->get("/api/inventory/$path")->assertOk()->assertDownload();
        }

        $today = now()->toDateString();
        $this->getJson("/api/inventory/reports/added?from=$today&to=$today")->assertOk()->assertJsonPath('equipment_count', 1);
        $this->getJson("/api/inventory/reports/usage?from=$today&to=$today")->assertOk();
        $this->getJson('/api/inventory/alerts')->assertOk();
        $this->getJson('/api/inventory/needs')->assertForbidden();
    }
}
