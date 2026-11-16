<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\InventoryKind;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Models\User;
use App\Services\Inventory\InventoryImport;
use App\Services\Inventory\InventorySpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class InventoryExportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_exports_the_visible_and_filtered_equipment(): void
    {
        $laboratory = Laboratory::factory()->create(['code' => 'LAB-ELN']);
        Equipment::factory()->for($laboratory)->create(['inventory_code' => 'INV-1', 'name' => 'Oscilloscope', 'category' => 'Mesure', 'acquired_on' => '2022-09-15']);
        Equipment::factory()->for($laboratory)->create(['inventory_code' => 'INV-2', 'name' => 'Ordinateur', 'category' => 'Informatique']);
        Equipment::factory()->create(['inventory_code' => 'INV-3', 'category' => 'Mesure']);

        $response = $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->get(route('equipment.export', ['category' => 'Mesure']))
            ->assertOk()
            ->assertDownload('materiel-durable-'.now()->format('Y-m-d').'.xlsx');

        $rows = $this->readDownload($response);
        $this->assertSame(['Code d\'inventaire', 'Nom', 'Catégorie'], array_slice($rows[1], 0, 3));
        $this->assertSame(['Laboratoire', 'État'], array_slice($rows[1], -2));
        $this->assertCount(2, $rows, 'Header and one line: the other laboratory and the other category are left out.');
        $this->assertSame(['INV-1', 'Oscilloscope', 'Mesure'], array_slice($rows[2], 0, 3));
        $this->assertContains('15/09/2022', $rows[2]);
        $this->assertSame(['LAB-ELN', 'En service'], array_slice($rows[2], -2));
    }

    public function test_an_exported_file_can_be_imported_back(): void
    {
        $admin = User::factory()->admin()->create();
        Consumable::factory()->create(['name' => 'Éthanol', 'quantity' => 12.5, 'unit' => 'L']);

        $response = $this->actingAs($admin)->get(route('consumables.export'));
        $path = $response->baseResponse instanceof BinaryFileResponse ? $response->baseResponse->getFile()->getPathname() : '';

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Consumables);

        $this->assertSame([], $analysis->errors);
        $this->assertEquals('12.5', $analysis->rows[2]['quantity']);
    }

    public function test_template_has_the_import_headers_and_an_example(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('inventory.template', 'consumables'))
            ->assertOk()
            ->assertDownload('consommables-modele-import.xlsx');

        $rows = $this->readDownload($response);
        $this->assertSame(array_values(InventoryKind::Consumables->columns()), $rows[1]);
        $this->assertCount(2, $rows);
    }

    public function test_unknown_inventory_kind_answers_404(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/inventory/templates/chaises')
            ->assertNotFound();
    }

    /**
     * @return array<int, list<mixed>>
     */
    private function readDownload(TestResponse $response): array
    {
        $file = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $file);

        return iterator_to_array(app(InventorySpreadsheet::class)->rows($file->getFile()->getPathname()));
    }
}
