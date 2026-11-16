<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentStatus;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('incidents.index'))->assertRedirect(route('login'));
    }

    public function test_lists_only_incidents_of_the_technician_laboratories(): void
    {
        $laboratory = Laboratory::factory()->create();
        $technician = User::factory()->labTechnician($laboratory)->create();
        $own = Incident::factory()->for(Equipment::factory()->for($laboratory)->create(['name' => 'Oscilloscope du labo']))->create();
        Incident::factory()->for(Equipment::factory()->create(['name' => 'Microscope d\'ailleurs']))->create();

        $this->actingAs($technician)
            ->get(route('incidents.index'))
            ->assertOk()
            ->assertSee('Oscilloscope du labo')
            ->assertDontSee('Microscope d\'ailleurs')
            ->assertSee(route('incidents.show', $own));
    }

    public function test_department_head_sees_every_laboratory_of_the_department(): void
    {
        $laboratory = Laboratory::factory()->create();
        $sibling = Laboratory::factory()->for($laboratory->department)->create();
        $head = User::factory()->departmentHead($laboratory->department)->create();
        Incident::factory()->for(Equipment::factory()->for($laboratory)->create(['name' => 'Multimètre A']))->create();
        Incident::factory()->for(Equipment::factory()->for($sibling)->create(['name' => 'Multimètre B']))->create();
        Incident::factory()->for(Equipment::factory()->create(['name' => 'Multimètre C']))->create();

        $this->actingAs($head)
            ->get(route('incidents.index'))
            ->assertSee('Multimètre A')
            ->assertSee('Multimètre B')
            ->assertDontSee('Multimètre C');
    }

    public function test_filters_the_list_by_status_and_search(): void
    {
        $admin = User::factory()->admin()->create();
        Incident::factory()->for(Equipment::factory()->create(['name' => 'Étuve ouverte']))->create();
        Incident::factory()->for(Equipment::factory()->create(['name' => 'Étuve résolue']))->resolved()->create();
        Incident::factory()->for(Equipment::factory()->create(['name' => 'Balance résolue']))->resolved()->create();

        $this->actingAs($admin)
            ->get(route('incidents.index', ['status' => IncidentStatus::Resolved->value, 'search' => 'Étuve']))
            ->assertOk()
            ->assertSee('Étuve résolue')
            ->assertDontSee('Étuve ouverte')
            ->assertDontSee('Balance résolue');
    }

    public function test_create_form_offers_only_reportable_equipment_of_the_user(): void
    {
        $laboratory = Laboratory::factory()->create();
        $technician = User::factory()->labTechnician($laboratory)->create();
        Equipment::factory()->for($laboratory)->create(['name' => 'Générateur disponible']);
        Equipment::factory()->for($laboratory)->retired()->create(['name' => 'Générateur réformé']);
        Equipment::factory()->create(['name' => 'Générateur d\'un autre labo']);

        $this->actingAs($technician)
            ->get(route('incidents.create'))
            ->assertOk()
            ->assertSee('Générateur disponible')
            ->assertDontSee('Générateur réformé')
            ->assertDontSee('Générateur d\'un autre labo');
    }

    public function test_reporting_an_incident_marks_the_equipment_and_redirects_to_it(): void
    {
        $laboratory = Laboratory::factory()->create();
        $technician = User::factory()->labTechnician($laboratory)->create();
        $equipment = Equipment::factory()->for($laboratory)->create();

        $response = $this->actingAs($technician)->post(route('incidents.store'), [
            'equipment_id' => $equipment->id,
            'type' => 'breakdown',
            'occurred_on' => now()->toDateString(),
            'description' => 'Plus de signal sur la voie 1.',
        ]);

        $incident = Incident::sole();
        $response->assertRedirect(route('incidents.show', $incident))->assertSessionHas('status');
        $this->assertTrue($incident->reporter->is($technician));
        $this->assertSame('Plus de signal sur la voie 1.', $incident->description);
        $this->assertSame(EquipmentStatus::Broken, $equipment->fresh()->status);
    }

    public function test_rejects_equipment_of_another_laboratory_as_not_found(): void
    {
        $technician = User::factory()->labTechnician(Laboratory::factory()->create())->create();
        $foreignEquipment = Equipment::factory()->create();

        $this->actingAs($technician)
            ->post(route('incidents.store'), [
                'equipment_id' => $foreignEquipment->id,
                'type' => 'theft',
                'occurred_on' => now()->toDateString(),
                'description' => 'Disparu.',
            ])
            ->assertSessionHasErrors(['equipment_id' => 'Ce matériel est introuvable dans vos laboratoires.']);

        $this->assertSame(0, Incident::count());
        $this->assertSame(EquipmentStatus::InService, $foreignEquipment->fresh()->status);
    }

    public function test_reports_every_missing_field_in_french(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('incidents.store'), [])
            ->assertSessionHasErrors([
                'equipment_id' => 'Le champ matériel est obligatoire.',
                'type' => 'Le champ type d\'incident est obligatoire.',
                'occurred_on' => 'Le champ date du constat est obligatoire.',
                'description' => 'Le champ nature du problème est obligatoire.',
            ]);
    }

    public function test_rejects_a_date_in_the_future(): void
    {
        $equipment = Equipment::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('incidents.store'), [
                'equipment_id' => $equipment->id,
                'type' => 'breakdown',
                'occurred_on' => now()->addDay()->toDateString(),
                'description' => 'Panne.',
            ])
            ->assertSessionHasErrors(['occurred_on' => 'La date du constat ne peut pas être dans le futur.']);
    }

    public function test_rejects_a_second_report_on_equipment_with_an_active_incident(): void
    {
        $equipment = Equipment::factory()->broken()->create();
        Incident::factory()->for($equipment)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('incidents.store'), [
                'equipment_id' => $equipment->id,
                'type' => 'breakdown',
                'occurred_on' => now()->toDateString(),
                'description' => 'Encore en panne.',
            ])
            ->assertSessionHasErrors(['equipment_id' => 'Ce matériel a déjà un incident ouvert ou en cours.']);

        $this->assertSame(1, Incident::count());
    }

    public function test_shows_the_incident_with_its_history(): void
    {
        $laboratory = Laboratory::factory()->create();
        $technician = User::factory()->labTechnician($laboratory)->create(['name' => 'Awa Laborantine']);
        $incident = Incident::factory()->for(Equipment::factory()->for($laboratory))->create(['description' => 'Fumée à l\'allumage.']);
        $incident->updates()->create(['user_id' => $technician->id, 'comment' => 'Pièce commandée.']);

        $this->actingAs($technician)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('Fumée à l\'allumage.')
            ->assertSee('Awa Laborantine')
            ->assertSee('Pièce commandée.')
            ->assertSee('Prendre en charge');
    }

    public function test_incident_of_another_laboratory_answers_404(): void
    {
        $technician = User::factory()->labTechnician(Laboratory::factory()->create())->create();

        $this->actingAs($technician)
            ->get(route('incidents.show', Incident::factory()->create()))
            ->assertNotFound();
    }
}
