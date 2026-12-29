<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\TpSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class TpResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_le_rapport_deduit_le_stock_et_l_historique_s_exporte(): void
    {
        [$session, $teacher, $equipment, $consumable] = $this->scenario();

        $this->actingAs($teacher)->get(route('tp-sessions.report', $session))->assertOk()->assertSee('Oscilloscope');

        $this->actingAs($teacher)->post(route('tp-sessions.report.store', $session), [
            'content' => 'Séance tenue.',
            'equipment_ids' => [$equipment->id],
            'consumed' => [$consumable->id => 3],
        ])->assertSessionHasNoErrors();

        $this->assertEquals(7, $consumable->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['consumable_id' => $consumable->id, 'tp_id' => $session->id]);
        $this->actingAs($teacher)->get(route('tp-sessions.history'))->assertOk()->assertSee('Oscilloscope');

        Excel::fake();
        $this->actingAs($teacher)->get(route('tp-sessions.history.export'))->assertOk();
        Excel::assertDownloaded('historique_tp.xlsx', fn ($export) => $export->array()[0][0] === 'TP-TEST');
    }

    public function test_un_stock_insuffisant_annule_tout_le_rapport(): void
    {
        [$session, $teacher, , $consumable] = $this->scenario();

        $this->actingAs($teacher)->post(route('tp-sessions.report.store', $session), [
            'content' => 'Séance tenue.',
            'consumed' => [$consumable->id => 50],
        ])->assertSessionHasErrors('quantity');

        $this->assertEquals(10, $consumable->fresh()->quantity);
        $this->assertSame('approved', $session->fresh()->status->value);
        $this->assertDatabaseCount('tp_reports', 0);
    }

    private function scenario(): array
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $department = DB::table('departments')->insertGetId(['name' => 'Génie Électrique', 'code' => 'GE', ...$now]);
        $filiere = DB::table('filieres')->insertGetId(['department_id' => $department, 'name' => 'GEI-IT', 'code' => 'GEI-IT', ...$now]);
        $classe = DB::table('classes')->insertGetId(['filiere_id' => $filiere, 'name' => 'GEI-IT 3', 'code' => 'GEI-IT-3', 'level' => 'Licence 3', ...$now]);
        $lab = DB::table('laboratories')->insertGetId(['department_id' => $department, 'name' => 'Labo', 'code' => 'LR', ...$now]);
        $teacher = User::factory()->withRole(RoleName::Teacher)->create(['department_id' => $department]);

        $session = TpSession::create([
            'code' => 'TP-TEST', 'laboratory_id' => $lab, 'teacher_id' => $teacher->id,
            'filiere_id' => $filiere, 'classe_id' => $classe, 'title' => 'Mesures', 'objective' => 'Mesurer',
            'date' => now('Africa/Porto-Novo')->toDateString(), 'start_time' => '08:00:00', 'end_time' => '10:00:00',
            'status' => 'approved', 'created_by' => $teacher->id,
        ]);

        $equipment = Equipment::create(['laboratory_id' => $lab, 'name' => 'Oscilloscope', 'inventory_code' => 'OSC-1']);
        $unit = $this->row('units', ['name' => 'pièce']);
        $consumable = Consumable::findOrFail($this->row('consumables', [
            'laboratory_id' => $lab, 'name' => 'Résistance', 'unit_id' => $unit, 'quantity' => 10, 'alert_threshold' => 1,
        ]));

        return [$session, $teacher, $equipment, $consumable];
    }

    // Complète les colonnes obligatoires que le test ne précise pas.
    private function row(string $table, array $values): int
    {
        foreach (Schema::getColumns($table) as $column) {
            if (! $column['nullable'] && $column['default'] === null && ! $column['auto_increment'] && ! isset($values[$column['name']])) {
                $values[$column['name']] = str_ends_with($column['name'], '_at') ? now() : 'u';
            }
        }

        return DB::table($table)->insertGetId($values);
    }
}
