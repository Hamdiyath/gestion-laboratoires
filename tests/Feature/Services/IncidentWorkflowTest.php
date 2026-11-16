<?php

namespace Tests\Feature\Services;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Events\IncidentReported;
use App\Events\IncidentStatusChanged;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\User;
use App\Services\IncidentWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IncidentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{IncidentType, EquipmentStatus}>
     */
    public static function incidentTypes(): array
    {
        return [
            'breakdown' => [IncidentType::Breakdown, EquipmentStatus::Broken],
            'theft' => [IncidentType::Theft, EquipmentStatus::Stolen],
        ];
    }

    #[DataProvider('incidentTypes')]
    public function test_reporting_marks_the_equipment_and_opens_the_history(IncidentType $type, EquipmentStatus $expectedStatus): void
    {
        Event::fake([IncidentReported::class]);
        $equipment = Equipment::factory()->create();
        $reporter = User::factory()->create();

        $incident = app(IncidentWorkflow::class)->report($reporter, $equipment, $type, now(), 'Ne s\'allume plus.');

        $this->assertSame(IncidentStatus::Open, $incident->status);
        $this->assertSame($equipment->laboratory_id, $incident->laboratory_id);
        $this->assertSame($expectedStatus, $equipment->fresh()->status);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'user_id' => $reporter->id,
            'from_status' => null,
            'to_status' => IncidentStatus::Open->value,
        ]);
        Event::assertDispatched(IncidentReported::class, fn (IncidentReported $event) => $event->incident->is($incident));
    }

    public function test_refuses_a_second_incident_while_one_is_active(): void
    {
        $equipment = Equipment::factory()->broken()->create();
        Incident::factory()->for($equipment)->inProgress()->create();

        $this->expectExceptionObject(ValidationException::withMessages([
            'equipment_id' => 'Ce matériel a déjà un incident ouvert ou en cours.',
        ]));

        app(IncidentWorkflow::class)->report(User::factory()->create(), $equipment, IncidentType::Theft, now(), 'Disparu.');
    }

    public function test_accepts_a_new_incident_once_the_previous_one_is_resolved(): void
    {
        $equipment = Equipment::factory()->create();
        Incident::factory()->for($equipment)->resolved()->create();

        $incident = app(IncidentWorkflow::class)->report(User::factory()->create(), $equipment, IncidentType::Breakdown, now(), 'Nouvelle panne.');

        $this->assertSame(2, $equipment->incidents()->count());
        $this->assertSame(IncidentStatus::Open, $incident->status);
    }

    public function test_refuses_an_incident_on_retired_equipment(): void
    {
        $equipment = Equipment::factory()->retired()->create();

        try {
            app(IncidentWorkflow::class)->report(User::factory()->create(), $equipment, IncidentType::Breakdown, now(), 'Panne.');
            $this->fail('A retired equipment accepted an incident.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('equipment_id', $exception->errors());
        }

        $this->assertSame(0, Incident::count());
    }

    public function test_resolving_records_the_solution_and_sets_the_final_equipment_status(): void
    {
        $equipment = Equipment::factory()->broken()->create();
        $incident = Incident::factory()->for($equipment)->inProgress()->create();
        $technician = User::factory()->create();

        $incident = app(IncidentWorkflow::class)->resolve($incident, $technician, 'Carte d\'alimentation remplacée.', EquipmentStatus::InService);

        $this->assertSame(IncidentStatus::Resolved, $incident->status);
        $this->assertSame('Carte d\'alimentation remplacée.', $incident->resolution);
        $this->assertSame(EquipmentStatus::InService, $incident->equipment_outcome);
        $this->assertNotNull($incident->resolved_at);
        $this->assertSame(EquipmentStatus::InService, $equipment->fresh()->status);
    }

    public function test_an_unrecovered_theft_can_end_with_retired_equipment(): void
    {
        $equipment = Equipment::factory()->stolen()->create();
        $incident = Incident::factory()->for($equipment)->theft()->create();

        app(IncidentWorkflow::class)->resolve($incident, User::factory()->create(), 'Non retrouvé après enquête.', EquipmentStatus::Retired);

        $this->assertSame(EquipmentStatus::Retired, $equipment->fresh()->status);
    }

    public function test_rejects_a_resolution_outcome_other_than_in_service_or_retired(): void
    {
        $incident = Incident::factory()->create();

        $this->expectException(ValidationException::class);

        app(IncidentWorkflow::class)->resolve($incident, User::factory()->create(), 'Réparé.', EquipmentStatus::Broken);
    }

    public function test_closing_records_who_validated_it(): void
    {
        Event::fake([IncidentStatusChanged::class]);
        $incident = Incident::factory()->resolved()->create();
        $head = User::factory()->departmentHead()->create();

        $incident = app(IncidentWorkflow::class)->close($incident, $head);

        $this->assertSame(IncidentStatus::Closed, $incident->status);
        $this->assertTrue($incident->closer->is($head));
        $this->assertNotNull($incident->closed_at);
        Event::assertDispatched(
            IncidentStatusChanged::class,
            fn (IncidentStatusChanged $event) => $event->from === IncidentStatus::Resolved && $event->to === IncidentStatus::Closed && $event->user->is($head),
        );
    }

    public function test_refusing_the_closure_reopens_the_incident_and_makes_the_equipment_unavailable_again(): void
    {
        $equipment = Equipment::factory()->create();
        $incident = Incident::factory()->for($equipment)->theft()->resolved()->create();

        $incident = app(IncidentWorkflow::class)->reopen($incident, User::factory()->create(), 'Le matériel retrouvé n\'est pas le bon.');

        $this->assertSame(IncidentStatus::InProgress, $incident->status);
        $this->assertNull($incident->resolution);
        $this->assertNull($incident->resolved_at);
        $this->assertSame(EquipmentStatus::Stolen, $equipment->fresh()->status);
        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'from_status' => IncidentStatus::Resolved->value,
            'to_status' => IncidentStatus::InProgress->value,
            'comment' => 'Le matériel retrouvé n\'est pas le bon.',
        ]);
    }

    public function test_taking_charge_is_only_possible_on_an_open_incident(): void
    {
        $incident = Incident::factory()->resolved()->create();

        try {
            app(IncidentWorkflow::class)->start($incident, User::factory()->create());
            $this->fail('A resolved incident was taken in charge.');
        } catch (ValidationException $exception) {
            $this->assertSame(['Un incident « Résolu » ne peut pas passer à « En cours ».'], $exception->errors()['status']);
        }

        $this->assertSame(IncidentStatus::Resolved, $incident->fresh()->status);
    }

    public function test_a_closed_incident_cannot_change_any_more(): void
    {
        $incident = Incident::factory()->closed()->create();

        $this->expectException(ValidationException::class);

        app(IncidentWorkflow::class)->reopen($incident, User::factory()->create(), 'Rouvrir.');
    }
}
