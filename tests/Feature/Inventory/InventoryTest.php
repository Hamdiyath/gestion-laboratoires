<?php

namespace Tests\Feature\Inventory;

use App\Enums\RoleName;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Models\User;
use Database\Seeders\InventorySeeder;
use DateTimeImmutable;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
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

    private function loginAsLabHead(): void
    {
        $lab = Laboratory::where('code', 'LAB-TEST')->firstOrFail();
        $user = User::factory()->withRole(RoleName::LaboratoryHead)->create(['department_id' => $lab->department_id]);
        $user->laboratories()->attach($lab->id);
        Sanctum::actingAs($user);
    }

    public function test_le_stock_est_mis_a_jour_et_jamais_negatif(): void
    {
        $this->loginAsLabHead();
        $url = "/api/consumables/{$this->wire->id}/movements";

        $this->postJson($url, ['type' => 'usage', 'quantity' => 3])->assertCreated()->assertJsonPath('stock_after', 17);
        $this->postJson($url, ['type' => 'usage', 'quantity' => 18])->assertUnprocessable();
        $this->assertDatabaseHas('action_logs', ['action' => 'usage', 'module' => 'inventory']);
    }

    public function test_les_droits_sont_respectes(): void
    {
        $this->getJson('/api/equipment')->assertUnauthorized();

        $this->login(RoleName::TechnicalAdmin); // tout l'inventaire, sans les états de besoins
        $this->getJson('/api/equipment')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/inventory/needs')->assertForbidden();

        $this->login(RoleName::Teacher);
        $this->getJson('/api/equipment')->assertForbidden();

        $this->login(RoleName::LaboratoryHead); // sans laboratoire affecté
        $this->getJson('/api/equipment')->assertOk()->assertJsonPath('total', 0);
        $this->getJson("/api/consumables/{$this->wire->id}")->assertForbidden();
    }

    public function test_import_export_rapports_et_etat_de_besoins(): void
    {
        $this->loginAsLabHead();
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
        $this->getJson('/api/inventory/needs')->assertOk()->assertJsonCount(1);
    }

    public function test_l_administrateur_gere_les_categories(): void
    {
        $this->login(RoleName::TechnicalAdmin);

        $id = $this->postJson('/api/categories', ['type' => 'equipment', 'name' => 'Informatique'])->assertCreated()->json('id');
        $this->putJson("/api/categories/$id", ['name' => 'Ordinateurs'])->assertOk();
        $this->deleteJson("/api/categories/$id")->assertOk()->assertJsonPath('is_active', false);
    }

    public function test_excel_garde_la_categorie_et_les_dates(): void
    {
        $this->loginAsLabHead();
        $path = tempnam(sys_get_temp_dir(), 'test').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['laboratory_code', 'inventory_code', 'name', 'category', 'acquired_at']));
        $writer->addRow(Row::fromValues(['LAB-TEST', 'PC-001', '=1+1', 'Moteurs', new DateTimeImmutable('2026-03-15')]));
        $writer->addRow(Row::fromValues(['', '', '', '', '']));
        $writer->addRow(Row::fromValues(['LAB-TEST', 'PC-002', 'PC', 'Inexistante', '']));
        $writer->close();

        $this->post('/api/inventory/import/equipment', ['file' => new UploadedFile($path, 'parc.xlsx', null, null, true)])
            ->assertOk()->assertJsonPath('imported', 1)->assertJsonPath('errors.0.line', 4);

        $item = Equipment::where('inventory_code', 'PC-001')->firstOrFail();
        $this->assertSame('Moteurs', $item->category->name);
        $this->assertSame('2026-03-15', $item->acquired_at->format('Y-m-d'));

        $export = $this->get('/api/inventory/export/equipment')->assertOk()->assertDownload('equipment.xlsx');
        $reader = new Reader;
        $reader->open($export->baseResponse->getFile()->getPathname());
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }

        $reader->close();
        $this->assertContains('category', $rows[0]);
        $this->assertContains('=1+1', array_merge(...$rows));
    }

    public function test_un_csv_a_points_virgules_est_accepte(): void
    {
        $this->loginAsLabHead();
        $csv = "laboratory_code;name;category;unit\nLAB-TEST;Cosse;Câblage;pièce\n";

        $this->post('/api/inventory/import/consumables', ['file' => UploadedFile::fake()->createWithContent('s.csv', $csv)])
            ->assertOk()->assertJsonPath('imported', 1);
        $this->assertNotNull(Consumable::where('name', 'Cosse')->value('category_id'));
    }
}
