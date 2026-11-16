<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsSpreadsheets;
use Tests\TestCase;

class InventoryImportControllerTest extends TestCase
{
    use BuildsSpreadsheets, RefreshDatabase;

    public function test_valid_file_is_previewed_and_nothing_is_saved_yet(): void
    {
        Storage::fake('local');
        [$laboratory, $technician] = $this->laboratoryWithTechnician();

        $this->actingAs($technician)
            ->post(route('inventory.import.store'), [
                'kind' => 'equipment',
                'laboratory_id' => $laboratory->id,
                'file' => $this->uploadedSpreadsheet([
                    ['Code d\'inventaire', 'Nom'],
                    ['INV-001', 'Oscilloscope'],
                    ['INV-002', 'Multimètre'],
                ], 'labo.xlsx'),
            ])
            ->assertRedirect(route('inventory.import.preview'));

        $this->assertSame(0, Equipment::count());

        $this->get(route('inventory.import.preview'))
            ->assertOk()
            ->assertSee('« labo.xlsx » est valide.')
            ->assertSee('2 lignes seront ajoutées')
            ->assertSee('Multimètre');
    }

    public function test_confirming_imports_every_line_and_cleans_up_the_file(): void
    {
        Storage::fake('local');
        [$laboratory, $technician] = $this->laboratoryWithTechnician();

        $this->actingAs($technician)->post(route('inventory.import.store'), [
            'kind' => 'consumables',
            'laboratory_id' => $laboratory->id,
            'file' => $this->uploadedSpreadsheet([
                ['Nom', 'Quantité', 'Unité'],
                ['Éthanol', 5, 'L'],
            ]),
        ]);

        $this->post(route('inventory.import.confirm'))
            ->assertRedirect(route('consumables.index', ['laboratory_id' => $laboratory->id]))
            ->assertSessionHas('status', '1 ligne importée dans '.$laboratory->name.'.');

        $this->assertSame('Éthanol', Consumable::sole()->name);
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
    }

    public function test_invalid_file_comes_back_with_the_report_and_saves_nothing(): void
    {
        Storage::fake('local');
        [$laboratory, $technician] = $this->laboratoryWithTechnician();

        $this->actingAs($technician)
            ->post(route('inventory.import.store'), [
                'kind' => 'equipment',
                'laboratory_id' => $laboratory->id,
                'file' => $this->uploadedSpreadsheet([
                    ['Code d\'inventaire', 'Nom'],
                    ['INV-001', 'Oscilloscope'],
                    ['INV-002', ''],
                ], 'erreurs.xlsx'),
            ])
            ->assertRedirect(route('inventory.import.create', ['kind' => 'equipment']))
            ->assertSessionHas('importReport', [
                'file_name' => 'erreurs.xlsx',
                'total' => 1,
                'errors' => [['line' => 3, 'column' => 'Nom', 'message' => 'Le champ Nom est obligatoire.']],
            ]);

        $this->assertSame(0, Equipment::count());
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
    }

    public function test_the_report_is_shown_on_the_import_page(): void
    {
        [, $technician] = $this->laboratoryWithTechnician();

        $this->actingAs($technician)
            ->withSession(['importReport' => [
                'file_name' => 'erreurs.xlsx',
                'total' => 1,
                'errors' => [['line' => 3, 'column' => 'Nom', 'message' => 'Le champ Nom est obligatoire.']],
            ]])
            ->get(route('inventory.import.create'))
            ->assertOk()
            ->assertSeeText('Le fichier « erreurs.xlsx » n\'a pas été importé.')
            ->assertSee('1 problème à corriger')
            ->assertSee('Le champ Nom est obligatoire.');
    }

    public function test_cancelling_discards_the_pending_file(): void
    {
        Storage::fake('local');
        [$laboratory, $technician] = $this->laboratoryWithTechnician();
        $this->actingAs($technician)->post(route('inventory.import.store'), [
            'kind' => 'consumables',
            'laboratory_id' => $laboratory->id,
            'file' => $this->uploadedSpreadsheet([['Nom', 'Quantité', 'Unité'], ['Éthanol', 5, 'L']]),
        ]);

        $this->delete(route('inventory.import.destroy'))->assertRedirect(route('inventory.import.create'));

        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
        $this->post(route('inventory.import.confirm'))->assertRedirect(route('inventory.import.create'));
        $this->assertSame(0, Consumable::count());
    }

    public function test_confirmation_checks_the_file_again(): void
    {
        Storage::fake('local');
        [$laboratory, $technician] = $this->laboratoryWithTechnician();
        $this->actingAs($technician)->post(route('inventory.import.store'), [
            'kind' => 'equipment',
            'laboratory_id' => $laboratory->id,
            'file' => $this->uploadedSpreadsheet([['Code d\'inventaire', 'Nom'], ['INV-001', 'Oscilloscope']]),
        ]);
        Equipment::factory()->create(['inventory_code' => 'INV-001']);

        $this->post(route('inventory.import.confirm'))
            ->assertRedirect(route('inventory.import.create', ['kind' => 'equipment']))
            ->assertSessionHas('importReport.total', 1);

        $this->assertSame(1, Equipment::count());
    }

    public function test_refuses_a_file_that_is_not_xlsx(): void
    {
        [$laboratory, $technician] = $this->laboratoryWithTechnician();

        $this->actingAs($technician)
            ->post(route('inventory.import.store'), [
                'kind' => 'equipment',
                'laboratory_id' => $laboratory->id,
                'file' => UploadedFile::fake()->createWithContent('inventaire.csv', "nom;code\n"),
            ])
            ->assertSessionHasErrors(['file' => 'Le fichier doit être un classeur Excel (.xlsx).']);
    }

    public function test_technician_cannot_import_into_another_laboratory(): void
    {
        [, $technician] = $this->laboratoryWithTechnician();

        $this->actingAs($technician)
            ->post(route('inventory.import.store'), [
                'kind' => 'equipment',
                'laboratory_id' => Laboratory::factory()->create()->id,
                'file' => $this->uploadedSpreadsheet([['Code d\'inventaire', 'Nom'], ['INV-001', 'Oscilloscope']]),
            ])
            ->assertSessionHasErrors(['laboratory_id' => 'Vous ne pouvez pas gérer l\'inventaire de ce laboratoire.']);
    }

    public function test_department_head_cannot_import(): void
    {
        $laboratory = Laboratory::factory()->create();

        $this->actingAs(User::factory()->departmentHead($laboratory->department)->create())
            ->get(route('inventory.import.create'))
            ->assertForbidden();
    }

    /**
     * @return array{Laboratory, User}
     */
    private function laboratoryWithTechnician(): array
    {
        $laboratory = Laboratory::factory()->create();

        return [$laboratory, User::factory()->labTechnician($laboratory)->create()];
    }
}
