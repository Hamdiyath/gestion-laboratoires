<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\Filiere;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssignedModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_laboratory_head_can_open_inventory_and_excel_screens(): void
    {
        [$laboratory, $manager] = $this->createLaboratoryHead();
        Equipment::create([
            'laboratory_id' => $laboratory->id,
            'name' => 'Oscilloscope de test',
            'inventory_code' => 'OSC-TEST-01',
            'status' => 'in_service',
        ]);

        $this->actingAs($manager)
            ->get(route('inventory.equipment.index'))
            ->assertOk()
            ->assertSee('Oscilloscope de test');

        $this->actingAs($manager)->get(route('inventory.equipment.show', Equipment::query()->where('inventory_code', 'OSC-TEST-01')->firstOrFail()))
            ->assertOk()->assertSee('Fiche détaillée');
        $this->actingAs($manager)->get(route('inventory.consumables.index'))->assertOk();
        $this->actingAs($manager)->get(route('inventory.categories.index'))->assertOk();
        $this->actingAs($manager)->get(route('inventory.excel.index'))->assertOk()->assertSee('Télécharger le modèle');
        $this->actingAs($manager)->get(route('inventory.excel.template', 'equipment'))->assertDownload('modele_equipment.xlsx');
        $this->actingAs($manager)->get(route('inventory.excel.export', 'equipment'))->assertDownload('equipment.xlsx');
    }

    public function test_laboratory_head_can_create_equipment_from_inventory_screen(): void
    {
        [$laboratory, $manager] = $this->createLaboratoryHead();

        $this->actingAs($manager)->post(route('inventory.equipment.store'), [
            'laboratory_id' => $laboratory->id,
            'name' => 'Multimètre de test',
            'inventory_code' => 'MUL-TEST-01',
            'status' => 'in_service',
            'price' => '125000',
        ])->assertRedirect(route('inventory.equipment.index'));

        $this->assertDatabaseHas('equipment', [
            'laboratory_id' => $laboratory->id,
            'inventory_code' => 'MUL-TEST-01',
            'name' => 'Multimètre de test',
        ]);
    }

    public function test_laboratory_head_can_manage_inventory_categories(): void
    {
        [, $manager] = $this->createLaboratoryHead();

        $this->actingAs($manager)->post(route('inventory.categories.store'), [
            'type' => 'equipment',
            'name' => 'Mesure',
        ])->assertRedirect(route('inventory.categories.index'));

        $this->assertDatabaseHas('categories', ['type' => 'equipment', 'name' => 'Mesure', 'is_active' => true]);
    }

    public function test_laboratory_head_can_import_consumables_from_excel_screen(): void
    {
        [$laboratory, $manager] = $this->createLaboratoryHead();
        Unit::create(['name' => 'pièce', 'symbol' => 'pc', 'is_active' => true]);
        $csv = "laboratory_code,name,unit,quantity,alert_threshold\nLAB-TEST,Vis,pièce,4,2\n";

        $this->actingAs($manager)->post(route('inventory.excel.import', 'consumables'), [
            'file' => UploadedFile::fake()->createWithContent('consommables.csv', $csv),
        ])->assertRedirect(route('inventory.excel.index'))->assertSessionHas('importResult.imported', 1);

        $this->assertDatabaseHas('consumables', [
            'laboratory_id' => $laboratory->id,
            'name' => 'Vis',
            'quantity' => 4,
        ]);
    }

    public function test_laboratory_head_can_add_consumable_and_record_stock_movement(): void
    {
        [$laboratory, $manager] = $this->createLaboratoryHead();
        $unit = Unit::create(['name' => 'rouleau', 'symbol' => 'rl', 'is_active' => true]);

        $this->actingAs($manager)->post(route('inventory.consumables.store'), [
            'laboratory_id' => $laboratory->id,
            'name' => 'Fil de test',
            'unit_id' => $unit->id,
            'quantity' => 12,
            'alert_threshold' => 3,
        ])->assertRedirect(route('inventory.consumables.index'));

        $consumableId = DB::table('consumables')->where('name', 'Fil de test')->value('id');
        $this->actingAs($manager)->post(route('inventory.consumables.movements.store', $consumableId), [
            'type' => 'usage',
            'quantity' => 2,
            'note' => 'Essai de consommation',
        ])->assertRedirect(route('inventory.consumables.show', $consumableId));

        $this->assertDatabaseHas('consumables', ['id' => $consumableId, 'quantity' => 10]);
        $this->assertDatabaseHas('stock_movements', ['consumable_id' => $consumableId, 'type' => 'usage']);
    }

    public function test_teacher_and_class_head_can_read_inventory_screens_without_management_actions(): void
    {
        [$laboratory] = $this->createLaboratoryHead();
        $equipment = Equipment::create([
            'laboratory_id' => $laboratory->id,
            'name' => 'Oscilloscope du département',
            'inventory_code' => 'OSC-READ-01',
            'status' => 'in_service',
        ]);
        $readers = [
            User::factory()->withRole(RoleName::Teacher)->create(['department_id' => $laboratory->department_id]),
            User::factory()->withRole(RoleName::ClassHead)->create(['department_id' => $laboratory->department_id]),
        ];

        foreach ($readers as $reader) {
            $this->actingAs($reader)->get(route('inventory.equipment.index'))
                ->assertOk()
                ->assertSee('Oscilloscope du département')
                ->assertDontSee('Ajouter un matériel');

            $this->actingAs($reader)->get(route('inventory.equipment.show', $equipment))
                ->assertOk()
                ->assertSee('Fiche détaillée')
                ->assertDontSee('Modifier la fiche');

            $this->actingAs($reader)->get(route('inventory.consumables.index'))
                ->assertOk()
                ->assertDontSee('Ajouter un consommable');

            $this->actingAs($reader)->get(route('inventory.excel.index'))
                ->assertOk()
                ->assertDontSee('Télécharger le modèle')
                ->assertDontSee('Importer');

            $this->actingAs($reader)->get(route('inventory.equipment.create'))->assertForbidden();
            $this->actingAs($reader)->post(route('inventory.equipment.store'), [
                'laboratory_id' => $laboratory->id,
                'name' => 'Tentative interdite',
                'inventory_code' => 'TRY-READ-01',
                'status' => 'in_service',
            ])->assertForbidden();
            $this->actingAs($reader)->get(route('inventory.excel.export', 'equipment'))->assertForbidden();
        }

        $this->assertDatabaseMissing('equipment', ['inventory_code' => 'TRY-READ-01']);
    }

    public function test_technical_admin_and_department_head_read_inventory_without_writing(): void
    {
        [$laboratory] = $this->createLaboratoryHead();
        $equipment = Equipment::create([
            'laboratory_id' => $laboratory->id,
            'name' => 'Oscilloscope en lecture',
            'inventory_code' => 'OSC-LECT-01',
            'status' => 'in_service',
        ]);
        $admin = User::factory()->withRole(RoleName::TechnicalAdmin)->create();
        $departmentHead = User::factory()->withRole(RoleName::DepartmentHead)->create([
            'department_id' => $laboratory->department_id,
        ]);

        foreach ([$admin, $departmentHead] as $reader) {
            $this->actingAs($reader)->get(route('inventory.equipment.index'))
                ->assertOk()
                ->assertSee('Oscilloscope en lecture')
                ->assertDontSee('Ajouter un matériel');

            $this->actingAs($reader)->get(route('inventory.equipment.show', $equipment))
                ->assertOk()
                ->assertDontSee('Modifier la fiche');

            $this->actingAs($reader)->get(route('inventory.consumables.index'))->assertOk();
            $this->actingAs($reader)->get(route('inventory.excel.index'))->assertOk();

            $this->actingAs($reader)->get(route('inventory.equipment.create'))->assertForbidden();
            $this->actingAs($reader)->post(route('inventory.equipment.store'), [
                'laboratory_id' => $laboratory->id,
                'name' => 'Tentative interdite',
                'inventory_code' => 'TRY-LECT-01',
                'status' => 'in_service',
            ])->assertForbidden();
            $this->actingAs($reader)->put(route('inventory.equipment.update', $equipment), [
                'laboratory_id' => $laboratory->id,
                'name' => 'Nom modifié',
                'inventory_code' => 'OSC-LECT-01',
                'status' => 'in_service',
            ])->assertForbidden();
            $this->actingAs($reader)->post(route('inventory.equipment.retire', $equipment))->assertForbidden();
            $this->actingAs($reader)->get(route('inventory.consumables.create'))->assertForbidden();
            $this->actingAs($reader)->post(route('inventory.excel.import', 'equipment'), [])->assertForbidden();
        }

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'name' => 'Oscilloscope en lecture',
            'status' => 'in_service',
        ]);
        $this->assertDatabaseMissing('equipment', ['inventory_code' => 'TRY-LECT-01']);

        $this->actingAs($admin)->get(route('inventory.excel.export', 'equipment'))->assertDownload('equipment.xlsx');
        $this->actingAs($departmentHead)->get(route('inventory.excel.export', 'equipment'))->assertForbidden();
    }

    public function test_teacher_can_report_incident_by_inventory_code_without_inventory_listing(): void
    {
        [$laboratory] = $this->createLaboratoryHead();
        $teacher = User::factory()->withRole(RoleName::Teacher)->create([
            'department_id' => $laboratory->department_id,
        ]);
        $equipment = Equipment::create([
            'laboratory_id' => $laboratory->id,
            'name' => 'Générateur de test',
            'inventory_code' => 'GEN-TEST-01',
            'status' => 'in_service',
        ]);

        $this->actingAs($teacher)->get(route('incidents.create'))
            ->assertOk()
            ->assertSee('equipment_code')
            ->assertDontSee('GEN-TEST-01');

        $this->actingAs($teacher)->post(route('incidents.store'), [
            'equipment_code' => $equipment->inventory_code,
            'type' => 'loss',
            'occurred_on' => today()->toDateString(),
            'description' => 'Le matériel est introuvable après la séance.',
        ])->assertRedirect();

        $this->assertDatabaseHas('incidents', [
            'equipment_id' => $equipment->id,
            'reported_by' => $teacher->id,
            'type' => 'loss',
            'status' => IncidentStatus::Unresolved->value,
        ]);
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'lost',
        ]);
    }

    public function test_laboratory_head_can_report_only_on_equipment_in_their_scope(): void
    {
        [$laboratory, $manager] = $this->createLaboratoryHead();
        $equipment = Equipment::create([
            'laboratory_id' => $laboratory->id,
            'name' => 'Matériel du laboratoire',
            'inventory_code' => 'LAB-OWN-01',
            'status' => 'in_service',
        ]);
        $otherDepartment = Department::create([
            'name' => 'Autre département',
            'code' => 'DPT-OTHER',
            'is_active' => true,
        ]);
        $otherLaboratory = Laboratory::create([
            'department_id' => $otherDepartment->id,
            'name' => 'Autre laboratoire',
            'code' => 'LAB-OTHER',
            'is_active' => true,
        ]);
        $otherEquipment = Equipment::create([
            'laboratory_id' => $otherLaboratory->id,
            'name' => 'Matériel hors périmètre',
            'inventory_code' => 'LAB-OTHER-01',
            'status' => 'in_service',
        ]);

        $this->actingAs($manager)->post(route('incidents.store'), [
            'equipment_id' => $equipment->id,
            'type' => 'breakdown',
            'occurred_on' => today()->toDateString(),
            'description' => 'Le matériel ne démarre plus du tout.',
        ])->assertRedirect();
        $this->assertDatabaseHas('incidents', ['equipment_id' => $equipment->id]);

        $this->actingAs($manager)->post(route('incidents.store'), [
            'equipment_id' => $otherEquipment->id,
            'type' => 'breakdown',
            'occurred_on' => today()->toDateString(),
            'description' => 'Le matériel ne démarre plus du tout.',
        ])->assertSessionHasErrors('equipment_id');
        $this->assertDatabaseMissing('incidents', ['equipment_id' => $otherEquipment->id]);
    }

    public function test_api_client_can_report_incident_using_equipment_id(): void
    {
        [$laboratory] = $this->createLaboratoryHead();
        $teacher = User::factory()->withRole(RoleName::Teacher)->create([
            'department_id' => $laboratory->department_id,
        ]);
        $equipment = Equipment::create([
            'laboratory_id' => $laboratory->id,
            'name' => 'Appareil API',
            'inventory_code' => 'API-TEST-01',
            'status' => 'in_service',
        ]);
        Sanctum::actingAs($teacher);

        $this->postJson(route('api.incidents.store'), [
            'equipment_id' => $equipment->id,
            'type' => 'loss',
            'occurred_on' => today()->toDateString(),
            'description' => 'L’appareil a disparu pendant une séance.',
        ])->assertCreated()->assertJsonPath('data.equipment.status', 'lost');
    }

    public function test_incident_factory_builds_records_against_develop_inventory_models(): void
    {
        $incident = Incident::factory()->create();

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'equipment_id' => $incident->equipment_id,
            'laboratory_id' => $incident->laboratory_id,
        ]);
        $this->assertDatabaseHas('equipment', ['id' => $incident->equipment_id]);
    }

    public function test_laboratory_head_can_resolve_incident_and_update_equipment_status(): void
    {
        [$laboratory, $manager] = $this->createLaboratoryHead();
        $reporter = User::factory()->withRole(RoleName::Teacher)->create([
            'department_id' => $laboratory->department_id,
        ]);
        $equipment = Equipment::create([
            'laboratory_id' => $laboratory->id,
            'name' => 'Matériel en panne',
            'inventory_code' => 'MAT-TEST-02',
            'status' => 'broken',
        ]);
        $incident = Incident::create([
            'code' => 'INC-TEST-0002',
            'equipment_id' => $equipment->id,
            'laboratory_id' => $laboratory->id,
            'reported_by' => $reporter->id,
            'type' => 'breakdown',
            'severity' => 'high',
            'status' => IncidentStatus::Unresolved,
            'occurred_on' => today()->toDateString(),
            'description' => 'Le matériel ne démarre plus.',
        ]);

        $this->actingAs($manager)->patch(route('incidents.status.update', $incident), [
            'status' => 'resolved',
            'resolution' => 'Le câble d’alimentation a été remplacé.',
            'equipment_outcome' => 'in_service',
        ])->assertRedirect(route('incidents.show', $incident));

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'status' => IncidentStatus::Resolved->value,
            'resolved_by' => $manager->id,
        ]);
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'in_service',
        ]);
        $this->assertDatabaseHas('action_logs', [
            'action' => 'incident.status_changed',
            'module' => 'incidents',
            'entity_id' => $incident->id,
        ]);
    }

    public function test_api_equipment_incident_history_refuses_equipment_outside_scope(): void
    {
        [$laboratory, $manager] = $this->createLaboratoryHead();
        $otherLaboratory = Laboratory::create([
            'department_id' => $laboratory->department_id,
            'name' => 'Autre laboratoire',
            'code' => 'LAB-OTHER',
            'is_active' => true,
        ]);
        $foreignEquipment = Equipment::create([
            'laboratory_id' => $otherLaboratory->id,
            'name' => 'Matériel hors périmètre',
            'inventory_code' => 'LAB-OTHER-01',
            'status' => 'in_service',
        ]);
        Sanctum::actingAs($manager);

        $this->getJson(route('api.equipment.incidents.index', $foreignEquipment))->assertNotFound();
    }

    public function test_incident_search_treats_sql_wildcards_as_literal_characters(): void
    {
        [$laboratory, $manager] = $this->createLaboratoryHead();
        $reporter = User::factory()->withRole(RoleName::Teacher)->create([
            'department_id' => $laboratory->department_id,
        ]);
        foreach (['INC-LIT-0001', 'INC-LIT-0002'] as $code) {
            Incident::create([
                'code' => $code,
                'equipment_id' => Equipment::create([
                    'laboratory_id' => $laboratory->id,
                    'name' => 'Matériel',
                    'inventory_code' => $code,
                    'status' => 'in_service',
                ])->id,
                'laboratory_id' => $laboratory->id,
                'reported_by' => $reporter->id,
                'type' => 'breakdown',
                'occurred_on' => today()->toDateString(),
                'description' => 'Panne constatée pendant le TP de mesure.',
            ]);
        }

        $this->actingAs($manager)->get(route('incidents.index', ['search' => '%']))
            ->assertOk()
            ->assertDontSee('INC-LIT-0001');
    }

    public function test_technical_admin_can_read_incidents_but_not_declare_comment_or_resolve_them(): void
    {
        [$laboratory] = $this->createLaboratoryHead();
        $admin = User::factory()->withRole(RoleName::TechnicalAdmin)->create();
        $reporter = User::factory()->withRole(RoleName::Teacher)->create([
            'department_id' => $laboratory->department_id,
        ]);
        $equipment = Equipment::create([
            'laboratory_id' => $laboratory->id,
            'name' => 'Matériel suivi',
            'inventory_code' => 'MAT-ADMIN-01',
            'status' => 'broken',
        ]);
        $incident = Incident::create([
            'code' => 'INC-ADMIN-0001',
            'equipment_id' => $equipment->id,
            'laboratory_id' => $laboratory->id,
            'reported_by' => $reporter->id,
            'type' => 'breakdown',
            'severity' => 'high',
            'status' => IncidentStatus::Unresolved,
            'occurred_on' => today()->toDateString(),
            'description' => 'Panne constatée pendant une séance de TP.',
        ]);
        $resolution = [
            'status' => 'resolved',
            'resolution' => 'Solution interdite à l’administrateur technique.',
            'equipment_outcome' => 'in_service',
        ];

        $this->actingAs($admin)->get(route('incidents.index'))
            ->assertOk()
            ->assertSee('INC-ADMIN-0001')
            ->assertDontSee('Déclarer un incident');
        $this->actingAs($admin)->get(route('incidents.show', $incident))->assertOk();
        $this->actingAs($admin)->get(route('incidents.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('incidents.store'), [
            'equipment_id' => $equipment->id,
            'type' => 'breakdown',
            'occurred_on' => today()->toDateString(),
            'description' => 'Déclaration interdite à l’administrateur technique.',
        ])->assertForbidden();
        $this->actingAs($admin)->patch(route('incidents.status.update', $incident), $resolution)->assertForbidden();
        $this->actingAs($admin)->post(route('incidents.comments.store', $incident), [
            'comment' => 'Commentaire interdit à l’administrateur technique.',
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson(route('api.incidents.index'))->assertOk();
        $this->getJson(route('api.incidents.show', $incident))->assertOk();
        $this->getJson(route('api.equipment.incidents.index', $equipment))->assertOk();
        $this->postJson(route('api.incidents.store'), [
            'equipment_id' => $equipment->id,
            'type' => 'breakdown',
            'occurred_on' => today()->toDateString(),
            'description' => 'Déclaration API interdite à l’administrateur technique.',
        ])->assertForbidden();
        $this->patchJson(route('api.incidents.status.update', $incident), $resolution)->assertForbidden();

        $this->assertDatabaseCount('incidents', 1);
        $this->assertSame(IncidentStatus::Unresolved, $incident->fresh()->status);
    }

    public function test_department_head_cannot_resolve_an_incident(): void
    {
        [$laboratory] = $this->createLaboratoryHead();
        $departmentHead = User::factory()->withRole(RoleName::DepartmentHead)->create([
            'department_id' => $laboratory->department_id,
        ]);
        $reporter = User::factory()->withRole(RoleName::Teacher)->create([
            'department_id' => $laboratory->department_id,
        ]);
        $incident = Incident::create([
            'code' => 'INC-CD-0001',
            'equipment_id' => Equipment::create([
                'laboratory_id' => $laboratory->id,
                'name' => 'Matériel du département',
                'inventory_code' => 'MAT-CD-01',
                'status' => 'broken',
            ])->id,
            'laboratory_id' => $laboratory->id,
            'reported_by' => $reporter->id,
            'type' => 'breakdown',
            'severity' => 'high',
            'status' => IncidentStatus::Unresolved,
            'occurred_on' => today()->toDateString(),
            'description' => 'Panne constatée pendant une séance de TP.',
        ]);

        $this->actingAs($departmentHead)->get(route('incidents.show', $incident))->assertOk();
        $this->actingAs($departmentHead)->patch(route('incidents.status.update', $incident), [
            'status' => 'resolved',
            'resolution' => 'Solution tentée par le chef de département.',
            'equipment_outcome' => 'in_service',
        ])->assertForbidden();
        $this->assertSame(IncidentStatus::Unresolved, $incident->fresh()->status);
    }

    public function test_class_head_can_read_incidents_of_their_department_and_not_other_departments(): void
    {
        [$laboratory] = $this->createLaboratoryHead();
        $otherDepartment = Department::create([
            'name' => 'Autre département',
            'code' => 'DPT-AUTRE',
            'is_active' => true,
        ]);
        $otherLaboratory = Laboratory::create([
            'department_id' => $otherDepartment->id,
            'name' => 'Laboratoire de l’autre département',
            'code' => 'LAB-AUTRE',
            'is_active' => true,
        ]);
        $classHead = User::factory()->withRole(RoleName::ClassHead)->create([
            'department_id' => $laboratory->department_id,
        ]);
        $filiere = Filiere::create([
            'department_id' => $laboratory->department_id,
            'name' => 'Électronique',
            'code' => 'ELN',
            'is_active' => true,
        ]);
        $classHead->filieres()->attach($filiere->id);
        $reporter = User::factory()->withRole(RoleName::Teacher)->create([
            'department_id' => $laboratory->department_id,
        ]);
        $otherReporter = User::factory()->withRole(RoleName::Teacher)->create([
            'department_id' => $otherDepartment->id,
        ]);
        $incident = Incident::create([
            'code' => 'INC-RESP-0001',
            'equipment_id' => Equipment::create([
                'laboratory_id' => $laboratory->id,
                'name' => 'Matériel du département',
                'inventory_code' => 'MAT-RESP-01',
                'status' => 'broken',
            ])->id,
            'laboratory_id' => $laboratory->id,
            'reported_by' => $reporter->id,
            'type' => 'breakdown',
            'severity' => 'high',
            'status' => IncidentStatus::Unresolved,
            'occurred_on' => today()->toDateString(),
            'description' => 'Panne constatée pendant une séance de TP.',
        ]);
        $otherIncident = Incident::create([
            'code' => 'INC-RESP-0002',
            'equipment_id' => Equipment::create([
                'laboratory_id' => $otherLaboratory->id,
                'name' => 'Matériel hors département',
                'inventory_code' => 'MAT-RESP-02',
                'status' => 'broken',
            ])->id,
            'laboratory_id' => $otherLaboratory->id,
            'reported_by' => $otherReporter->id,
            'type' => 'breakdown',
            'severity' => 'high',
            'status' => IncidentStatus::Unresolved,
            'occurred_on' => today()->toDateString(),
            'description' => 'Panne constatée dans un autre département.',
        ]);

        $this->actingAs($classHead)->get(route('incidents.index'))
            ->assertOk()
            ->assertSee('INC-RESP-0001')
            ->assertDontSee('INC-RESP-0002');
        $this->actingAs($classHead)->get(route('incidents.show', $incident))->assertOk();
        $this->actingAs($classHead)->get(route('incidents.show', $otherIncident))->assertNotFound();
        $this->actingAs($classHead)->patch(route('incidents.status.update', $incident), [
            'status' => 'resolved',
            'resolution' => 'Solution tentée par le responsable.',
            'equipment_outcome' => 'in_service',
        ])->assertForbidden();
        $this->assertSame(IncidentStatus::Unresolved, $incident->fresh()->status);
    }

    /**
     * @return array{Laboratory, User}
     */
    private function createLaboratoryHead(): array
    {
        $department = Department::create([
            'name' => 'Département de test',
            'code' => 'DPT-TEST',
            'is_active' => true,
        ]);
        $laboratory = Laboratory::create([
            'department_id' => $department->id,
            'name' => 'Laboratoire de test',
            'code' => 'LAB-TEST',
            'is_active' => true,
        ]);
        $manager = User::factory()->withRole(RoleName::LaboratoryHead)->create([
            'department_id' => $department->id,
        ]);
        $manager->laboratories()->attach($laboratory->id);

        return [$laboratory, $manager];
    }
}
