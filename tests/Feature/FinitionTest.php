<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\TpSession;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FinitionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_l_accueil_renvoie_vers_le_tableau_de_bord_une_fois_connecte(): void
    {
        $this->actingAs(User::factory()->withRole(RoleName::Teacher)->create())->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_les_ressources_prevues_sont_enregistrees_et_controlees(): void
    {
        [$teacher, $data, $equipment, $consumable] = $this->scenario();

        $this->actingAs($teacher)->get(route('tp-sessions.create'))->assertOk()->assertSee('Oscilloscope')->assertSee('Cuivre');

        $this->actingAs($teacher)->post(route('tp-sessions.store'), $data + [
            'planned_equipment' => [$equipment->id],
            'planned_consumables' => [$consumable->id => 2],
        ])->assertSessionHasNoErrors();

        $session = TpSession::firstOrFail();
        $this->assertSame([$equipment->id], $session->plannedEquipment->modelKeys());
        $this->assertEquals(2, $session->plannedConsumables->first()->pivot->quantity);
        $this->assertEquals(10, $consumable->fresh()->quantity);

        $this->actingAs($teacher)->get(route('tp-sessions.index'))->assertOk()->assertSee('Prévu : Oscilloscope');
        $this->actingAs($teacher)->get(route('tp-sessions.edit', $session))->assertOk();
        $this->actingAs($teacher)->put(route('tp-sessions.update', $session), $data)->assertSessionHasNoErrors();
        $this->assertCount(0, $session->fresh()->plannedEquipment);
    }

    public function test_un_materiel_en_incident_ne_se_planifie_pas_et_apparait_dans_les_ecrans(): void
    {
        [$teacher, $data, $equipment] = $this->scenario();
        $head = User::factory()->withRole(RoleName::LaboratoryHead)->create(['department_id' => $teacher->department_id]);
        $head->laboratories()->attach($data['laboratory_id']);
        Incident::factory()->plain()->create(['equipment_id' => $equipment->id, 'code' => 'INC-X', 'occurred_on' => now()]);

        $this->actingAs($teacher)->post(route('tp-sessions.store'), $data + ['planned_equipment' => [$equipment->id]])
            ->assertSessionHasErrors('planned_equipment');

        $this->actingAs($head)->get(route('dashboard'))->assertOk()->assertSee('INC-X');
        $this->actingAs($head)->get(route('search', ['module' => 'incidents']))->assertOk()->assertSee('INC-X');
    }

    private function scenario(): array
    {
        $department = Department::create(['name' => 'Électrique', 'code' => 'GE']);
        $now = ['created_at' => now(), 'updated_at' => now()];
        $filiere = DB::table('filieres')->insertGetId(['department_id' => $department->id, 'name' => 'GEI-IT', 'code' => 'GEI-IT', ...$now]);
        $classe = DB::table('classes')->insertGetId(['filiere_id' => $filiere, 'name' => 'GEI-IT 3', 'code' => 'GEI-IT-3', 'level' => 'Licence 3', ...$now]);
        $laboratory = Laboratory::create(['department_id' => $department->id, 'name' => 'Labo', 'code' => 'L1']);
        $teacher = User::factory()->withRole(RoleName::Teacher)->create(['department_id' => $department->id]);
        $teacher->classes()->attach($classe, ['created_at' => now()]);

        $equipment = Equipment::create(['laboratory_id' => $laboratory->id, 'name' => 'Oscilloscope', 'inventory_code' => 'OSC-1']);
        $unit = DB::table('units')->insertGetId($this->row('units', ['name' => 'mètre']));
        $consumable = Consumable::create(['laboratory_id' => $laboratory->id, 'name' => 'Cuivre', 'unit_id' => $unit, 'alert_threshold' => 1]);
        $consumable->forceFill(['quantity' => 10])->save();

        return [$teacher, [
            'title' => 'Mesures', 'objective' => 'Mesurer', 'laboratory_id' => $laboratory->id, 'classe_id' => $classe,
            'expected_students' => 10, 'date' => now()->addDays(2)->toDateString(), 'start_time' => '08:00', 'end_time' => '10:00',
        ], $equipment, $consumable];
    }

    private function row(string $table, array $values): array
    {
        foreach (Schema::getColumns($table) as $column) {
            if (! $column['nullable'] && $column['default'] === null && ! $column['auto_increment'] && ! isset($values[$column['name']])) {
                $values[$column['name']] = str_ends_with($column['name'], '_at') ? now() : 'u';
            }
        }

        return $values;
    }
}
