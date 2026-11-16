<?php

namespace Tests\Feature\Services\Inventory;

use App\Enums\InventoryKind;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Services\Inventory\ImportError;
use App\Services\Inventory\InventoryImport;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSpreadsheets;
use Tests\TestCase;

class InventoryImportTest extends TestCase
{
    use BuildsSpreadsheets, RefreshDatabase;

    public function test_reads_valid_equipment_lines_keyed_by_their_excel_line(): void
    {
        $path = $this->spreadsheet([
            ['Code d\'inventaire', 'Nom', 'Catégorie', 'Année de fabrication', 'Date d\'acquisition'],
            ['INV-001', 'Oscilloscope', 'Mesure', 2019, '15/09/2022'],
            ['INV-002', 'Multimètre', null, null, null],
        ]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Equipment);

        $this->assertSame([], $analysis->errors);
        $this->assertSame([2, 3], array_keys($analysis->rows));
        $this->assertSame(
            ['inventory_code' => 'INV-001', 'name' => 'Oscilloscope', 'category' => 'Mesure', 'manufacture_year' => 2019, 'acquired_on' => '2022-09-15'],
            $analysis->rows[2],
        );
    }

    public function test_matches_headers_in_any_order_and_without_accents_or_case(): void
    {
        $path = $this->spreadsheet([
            ['NOM', 'unite', 'quantite', 'Laboratoire'],
            ['Gants nitrile', 'boîtes', '12,5', 'LAB-X'],
        ]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Consumables);

        $this->assertSame([], $analysis->errors);
        $this->assertEquals(['name' => 'Gants nitrile', 'unit' => 'boîtes', 'quantity' => '12.5'], $analysis->rows[2]);
    }

    public function test_turns_excel_date_cells_and_numeric_codes_into_the_expected_values(): void
    {
        $path = $this->spreadsheet([
            ['Code d\'inventaire', 'Nom', 'Date d\'acquisition'],
            [12345, 'Balance', new DateTimeImmutable('2021-03-04')],
        ]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Equipment);

        $this->assertSame('12345', $analysis->rows[2]['inventory_code']);
        $this->assertSame('2021-03-04', $analysis->rows[2]['acquired_on']);
    }

    public function test_reports_each_invalid_cell_with_its_line_and_column(): void
    {
        $path = $this->spreadsheet([
            ['Code d\'inventaire', 'Nom', 'Année de fabrication'],
            ['INV-001', 'Oscilloscope', 2019],
            ['INV-002', '', 'deux mille'],
        ]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Equipment);

        $this->assertSame([], $analysis->rows, 'One invalid line blocks the whole file.');
        $this->assertEquals([
            new ImportError(3, 'Nom', 'Le champ Nom est obligatoire.'),
            new ImportError(3, 'Année de fabrication', 'Le champ Année de fabrication doit être un nombre entier.'),
        ], $analysis->errors);
    }

    public function test_reports_a_code_repeated_in_the_file(): void
    {
        $path = $this->spreadsheet([
            ['Code d\'inventaire', 'Nom'],
            ['INV-001', 'Oscilloscope'],
            ['inv-001', 'Autre oscilloscope'],
        ]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Equipment);

        $this->assertEquals([new ImportError(3, 'Code d\'inventaire', 'Valeur déjà présente à la ligne 2 du fichier.')], $analysis->errors);
    }

    public function test_reports_a_code_already_in_the_inventory(): void
    {
        Equipment::factory()->create(['inventory_code' => 'INV-001']);
        $path = $this->spreadsheet([
            ['Code d\'inventaire', 'Nom'],
            ['INV-001', 'Oscilloscope'],
        ]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Equipment);

        $this->assertEquals([new ImportError(2, 'Code d\'inventaire', 'Ce code d\'inventaire est déjà utilisé par un autre matériel.')], $analysis->errors);
    }

    public function test_reports_a_missing_required_column(): void
    {
        $path = $this->spreadsheet([
            ['Nom', 'Catégorie'],
            ['Oscilloscope', 'Mesure'],
        ]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Equipment);

        $this->assertEquals([new ImportError(1, 'Code d\'inventaire', 'La colonne « Code d\'inventaire » est absente de la première ligne.')], $analysis->errors);
    }

    public function test_skips_empty_lines_but_keeps_the_excel_numbering(): void
    {
        $path = $this->spreadsheet([
            ['Nom', 'Quantité', 'Unité'],
            [],
            ['Éthanol', 'beaucoup', 'L'],
        ]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Consumables);

        $this->assertEquals([new ImportError(3, 'Quantité', 'Le champ Quantité doit être un nombre.')], $analysis->errors);
    }

    public function test_reports_a_file_with_headers_only(): void
    {
        $path = $this->spreadsheet([['Nom', 'Quantité', 'Unité']]);

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Consumables);

        $this->assertEquals([new ImportError(1, null, 'Le fichier ne contient aucune ligne à importer.')], $analysis->errors);
    }

    public function test_reports_a_file_that_is_not_a_workbook(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'test').'.xlsx';
        file_put_contents($path, 'nom;quantité');

        $analysis = app(InventoryImport::class)->analyse($path, InventoryKind::Consumables);

        $this->assertEquals([new ImportError(1, null, 'Le fichier n\'est pas un classeur Excel (.xlsx) lisible.')], $analysis->errors);
    }

    public function test_commit_creates_every_line_in_the_chosen_laboratory(): void
    {
        $laboratory = Laboratory::factory()->create();
        $path = $this->spreadsheet([
            ['Code d\'inventaire', 'Nom'],
            ['INV-001', 'Oscilloscope'],
            ['INV-002', 'Multimètre'],
        ]);
        $import = app(InventoryImport::class);

        $count = $import->commit($import->analyse($path, InventoryKind::Equipment), InventoryKind::Equipment, $laboratory);

        $this->assertSame(2, $count);
        $this->assertSame(['INV-001', 'INV-002'], $laboratory->equipment()->orderBy('inventory_code')->pluck('inventory_code')->all());
    }
}
