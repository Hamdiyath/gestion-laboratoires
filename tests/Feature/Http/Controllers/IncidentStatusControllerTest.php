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

class IncidentStatusControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_takes_charge_of_an_open_incident(): void
    {
        [$incident, $technician] = $this->incidentWithTechnician();

        $this->actingAs($technician)
            ->patch(route('incidents.status.update', $incident), ['status' => 'in_progress'])
            ->assertRedirect(route('incidents.show', $incident));

        $this->assertSame(IncidentStatus::InProgress, $incident->fresh()->status);
    }

    public function test_technician_resolves_with_a_solution_and_a_final_state(): void
    {
        [$incident, $technician] = $this->incidentWithTechnician();

        $this->actingAs($technician)
            ->patch(route('incidents.status.update', $incident), [
                'status' => 'resolved',
                'resolution' => 'Fusible remplacé.',
                'equipment_outcome' => 'in_service',
            ])
            ->assertRedirect(route('incidents.show', $incident));

        $incident->refresh();
        $this->assertSame(IncidentStatus::Resolved, $incident->status);
        $this->assertSame('Fusible remplacé.', $incident->resolution);
        $this->assertSame(EquipmentStatus::InService, $incident->equipment->status);
    }

    public function test_resolving_requires_the_solution_and_the_final_state(): void
    {
        [$incident, $technician] = $this->incidentWithTechnician();

        $this->actingAs($technician)
            ->patch(route('incidents.status.update', $incident), ['status' => 'resolved'])
            ->assertSessionHasErrors([
                'resolution' => 'Le champ solution apportée est obligatoire.',
                'equipment_outcome' => 'Le champ état final du matériel est obligatoire.',
            ]);

        $this->assertSame(IncidentStatus::Open, $incident->fresh()->status);
    }

    public function test_rejects_a_final_state_other_than_in_service_or_retired(): void
    {
        [$incident, $technician] = $this->incidentWithTechnician();

        $this->actingAs($technician)
            ->patch(route('incidents.status.update', $incident), [
                'status' => 'resolved',
                'resolution' => 'Rien.',
                'equipment_outcome' => 'broken',
            ])
            ->assertSessionHasErrors(['equipment_outcome' => 'Le matériel ne peut finir qu\'en service ou réformé.']);
    }

    public function test_technician_cannot_validate_the_closure(): void
    {
        [$incident, $technician] = $this->incidentWithTechnician(resolved: true);

        $this->actingAs($technician)
            ->patch(route('incidents.status.update', $incident), ['status' => 'closed'])
            ->assertForbidden();

        $this->assertSame(IncidentStatus::Resolved, $incident->fresh()->status);
    }

    public function test_department_head_cannot_handle_the_incident(): void
    {
        $laboratory = Laboratory::factory()->create();
        $head = User::factory()->departmentHead($laboratory->department)->create();
        $incident = Incident::factory()->for(Equipment::factory()->for($laboratory))->create();

        $this->actingAs($head)
            ->patch(route('incidents.status.update', $incident), ['status' => 'in_progress'])
            ->assertForbidden();
    }

    public function test_department_head_validates_the_closure(): void
    {
        $laboratory = Laboratory::factory()->create();
        $head = User::factory()->departmentHead($laboratory->department)->create();
        $incident = Incident::factory()->for(Equipment::factory()->for($laboratory))->resolved()->create();

        $this->actingAs($head)
            ->patch(route('incidents.status.update', $incident), ['status' => 'closed'])
            ->assertRedirect(route('incidents.show', $incident));

        $incident->refresh();
        $this->assertSame(IncidentStatus::Closed, $incident->status);
        $this->assertTrue($incident->closer->is($head));
    }

    public function test_refusing_the_closure_requires_a_reason(): void
    {
        $laboratory = Laboratory::factory()->create();
        $head = User::factory()->departmentHead($laboratory->department)->create();
        $incident = Incident::factory()->for(Equipment::factory()->for($laboratory))->resolved()->create();

        $this->actingAs($head)
            ->patch(route('incidents.status.update', $incident), ['status' => 'in_progress'])
            ->assertSessionHasErrors(['comment' => 'Indiquez pourquoi la clôture est refusée.']);

        $this->assertSame(IncidentStatus::Resolved, $incident->fresh()->status);
    }

    public function test_department_head_refuses_the_closure_with_a_reason(): void
    {
        $laboratory = Laboratory::factory()->create();
        $head = User::factory()->departmentHead($laboratory->department)->create();
        $equipment = Equipment::factory()->for($laboratory)->create();
        $incident = Incident::factory()->for($equipment)->resolved()->create();

        $this->actingAs($head)
            ->patch(route('incidents.status.update', $incident), ['status' => 'in_progress', 'comment' => 'Toujours en panne au TP.'])
            ->assertRedirect(route('incidents.show', $incident));

        $this->assertSame(IncidentStatus::InProgress, $incident->fresh()->status);
        $this->assertSame(EquipmentStatus::Broken, $equipment->fresh()->status);
    }

    public function test_an_impossible_transition_is_explained(): void
    {
        $incident = Incident::factory()->closed()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('incidents.status.update', $incident), [
                'status' => 'resolved',
                'resolution' => 'Encore.',
                'equipment_outcome' => 'in_service',
            ])
            ->assertSessionHasErrors(['status' => 'Un incident « Clôturé » ne peut pas passer à « Résolu ».']);
    }

    public function test_rejects_an_unknown_status(): void
    {
        $incident = Incident::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('incidents.status.update', $incident), ['status' => 'open'])
            ->assertSessionHasErrors(['status' => 'La valeur choisie pour statut n\'est pas valide.']);
    }

    public function test_incident_of_another_laboratory_cannot_be_changed(): void
    {
        $technician = User::factory()->labTechnician(Laboratory::factory()->create())->create();
        $incident = Incident::factory()->create();

        $this->actingAs($technician)
            ->patch(route('incidents.status.update', $incident), ['status' => 'in_progress'])
            ->assertForbidden();

        $this->assertSame(IncidentStatus::Open, $incident->fresh()->status);
    }

    /**
     * @return array{Incident, User}
     */
    private function incidentWithTechnician(bool $resolved = false): array
    {
        $laboratory = Laboratory::factory()->create();
        $technician = User::factory()->labTechnician($laboratory)->create();
        $factory = Incident::factory()->for(Equipment::factory()->for($laboratory)->broken());

        return [($resolved ? $factory->resolved() : $factory)->create(), $technician];
    }
}
