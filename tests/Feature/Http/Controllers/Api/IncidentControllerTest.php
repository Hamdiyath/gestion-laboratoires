<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IncidentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_without_a_token(): void
    {
        $this->getJson(route('api.incidents.index'))->assertUnauthorized();
    }

    public function test_lists_only_visible_incidents(): void
    {
        $laboratory = Laboratory::factory()->create();
        Sanctum::actingAs(User::factory()->labTechnician($laboratory)->create());
        $own = Incident::factory()->for(Equipment::factory()->for($laboratory))->create();
        Incident::factory()->create();

        $this->getJson(route('api.incidents.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('data.0.status', 'open');
    }

    public function test_valid_payload_creates_the_incident_and_returns_201(): void
    {
        $laboratory = Laboratory::factory()->create();
        Sanctum::actingAs(User::factory()->labTechnician($laboratory)->create());
        $equipment = Equipment::factory()->for($laboratory)->create();

        $this->postJson(route('api.incidents.store'), [
            'equipment_id' => $equipment->id,
            'type' => 'theft',
            'occurred_on' => now()->toDateString(),
            'description' => 'Disparu après le TP.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'theft')
            ->assertJsonPath('data.equipment.status', 'stolen')
            ->assertJsonPath('data.updates.0.to_status', 'open');

        $this->assertSame(EquipmentStatus::Stolen, $equipment->fresh()->status);
    }

    public function test_returns_422_with_french_messages_for_an_invalid_payload(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.incidents.store'), ['type' => 'fire'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'type' => 'La valeur choisie pour type d\'incident n\'est pas valide.',
                'equipment_id' => 'Le champ matériel est obligatoire.',
            ]);
    }

    public function test_returns_404_for_an_incident_of_another_laboratory(): void
    {
        Sanctum::actingAs(User::factory()->labTechnician(Laboratory::factory()->create())->create());

        $this->getJson(route('api.incidents.show', Incident::factory()->create()))->assertNotFound();
    }

    public function test_status_update_returns_the_updated_incident(): void
    {
        $laboratory = Laboratory::factory()->create();
        Sanctum::actingAs(User::factory()->labTechnician($laboratory)->create());
        $incident = Incident::factory()->for(Equipment::factory()->for($laboratory)->broken())->create();

        $this->patchJson(route('api.incidents.status.update', $incident), [
            'status' => 'resolved',
            'resolution' => 'Carte remplacée.',
            'equipment_outcome' => 'in_service',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.equipment.status', 'in_service');
    }

    public function test_status_update_returns_403_for_a_forbidden_role(): void
    {
        $laboratory = Laboratory::factory()->create();
        Sanctum::actingAs(User::factory()->labTechnician($laboratory)->create());
        $incident = Incident::factory()->for(Equipment::factory()->for($laboratory))->resolved()->create();

        $this->patchJson(route('api.incidents.status.update', $incident), ['status' => 'closed'])->assertForbidden();
    }

    public function test_comment_returns_201_with_its_author(): void
    {
        $user = User::factory()->admin()->create();
        Sanctum::actingAs($user);

        $this->postJson(route('api.incidents.comments.store', Incident::factory()->create()), ['comment' => 'Vu.'])
            ->assertCreated()
            ->assertJsonPath('data.comment', 'Vu.')
            ->assertJsonPath('data.author.id', $user->id);
    }

    public function test_equipment_history_lists_its_incidents_newest_first(): void
    {
        $equipment = Equipment::factory()->create();
        $older = Incident::factory()->for($equipment)->closed()->create(['occurred_on' => now()->subMonth()]);
        $newer = Incident::factory()->for($equipment)->create(['occurred_on' => now()]);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson(route('api.equipment.incidents.index', $equipment))
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_equipment_history_returns_404_outside_the_user_laboratories(): void
    {
        Sanctum::actingAs(User::factory()->labTechnician(Laboratory::factory()->create())->create());

        $this->getJson(route('api.equipment.incidents.index', Equipment::factory()->create()))->assertNotFound();
    }
}
