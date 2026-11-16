<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentCommentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_adds_a_comment_to_the_history(): void
    {
        $laboratory = Laboratory::factory()->create();
        $head = User::factory()->departmentHead($laboratory->department)->create();
        $incident = Incident::factory()->for(Equipment::factory()->for($laboratory))->create();

        $this->actingAs($head)
            ->post(route('incidents.comments.store', $incident), ['comment' => 'Prévenir le fournisseur.'])
            ->assertRedirect(route('incidents.show', $incident));

        $this->assertDatabaseHas('incident_updates', [
            'incident_id' => $incident->id,
            'user_id' => $head->id,
            'comment' => 'Prévenir le fournisseur.',
            'to_status' => null,
        ]);
    }

    public function test_rejects_an_empty_comment(): void
    {
        $incident = Incident::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('incidents.comments.store', $incident), ['comment' => ''])
            ->assertSessionHasErrors(['comment' => 'Le champ commentaire est obligatoire.']);
    }

    public function test_forbids_commenting_an_incident_of_another_laboratory(): void
    {
        $technician = User::factory()->labTechnician(Laboratory::factory()->create())->create();

        $this->actingAs($technician)
            ->post(route('incidents.comments.store', Incident::factory()->create()), ['comment' => 'Bonjour.'])
            ->assertForbidden();
    }
}
