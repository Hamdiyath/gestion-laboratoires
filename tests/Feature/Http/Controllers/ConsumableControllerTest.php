<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Consumable;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsumableControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_visible_consumables_and_flags_low_stock_and_expired_ones(): void
    {
        $laboratory = Laboratory::factory()->create();
        Consumable::factory()->for($laboratory)->lowStock()->create(['name' => 'Gants nitrile', 'unit' => 'boîtes']);
        Consumable::factory()->for($laboratory)->expired()->create(['name' => 'Solution tampon']);
        Consumable::factory()->create(['name' => 'Fil d\'un autre labo']);

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->get(route('consumables.index'))
            ->assertOk()
            ->assertSee('Gants nitrile')
            ->assertSee('2 boîtes')
            ->assertSee('Stock faible')
            ->assertSee('périmé')
            ->assertSee('1 consommable est sous son seuil d\'alerte.')
            ->assertDontSee('Fil d\'un autre labo');
    }

    public function test_low_stock_filter_keeps_only_consumables_under_their_threshold(): void
    {
        Consumable::factory()->lowStock()->create(['name' => 'Presque vide']);
        Consumable::factory()->create(['name' => 'Bien rempli', 'quantity' => 100, 'alert_threshold' => 5]);
        Consumable::factory()->create(['name' => 'Sans seuil', 'quantity' => 0, 'alert_threshold' => null]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('consumables.index', ['low_stock' => 1]))
            ->assertSee('Presque vide')
            ->assertDontSee('Bien rempli')
            ->assertDontSee('Sans seuil');
    }

    public function test_technician_adds_a_consumable(): void
    {
        $laboratory = Laboratory::factory()->create();

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->post(route('consumables.store'), [
                'laboratory_id' => $laboratory->id,
                'name' => 'Éthanol 96 %',
                'quantity' => '12.5',
                'unit' => 'L',
                'alert_threshold' => '2',
            ])
            ->assertRedirect(route('consumables.index'));

        $consumable = Consumable::sole();
        $this->assertSame('12,5 L', $consumable->formattedQuantity());
        $this->assertTrue($consumable->laboratory->is($laboratory));
    }

    public function test_rejects_a_negative_quantity(): void
    {
        $laboratory = Laboratory::factory()->create();

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->post(route('consumables.store'), [
                'laboratory_id' => $laboratory->id,
                'name' => 'Éthanol',
                'quantity' => '-1',
                'unit' => 'L',
            ])
            ->assertSessionHasErrors(['quantity' => 'Le champ quantité doit être supérieur ou égal à 0.']);
    }

    public function test_updates_the_stock(): void
    {
        $laboratory = Laboratory::factory()->create();
        $consumable = Consumable::factory()->for($laboratory)->create(['quantity' => 10]);

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->put(route('consumables.update', $consumable), [
                'laboratory_id' => $laboratory->id,
                'name' => $consumable->name,
                'quantity' => '3',
                'unit' => $consumable->unit,
            ])
            ->assertRedirect(route('consumables.index'));

        $this->assertEquals(3, $consumable->fresh()->quantity);
    }

    public function test_department_head_cannot_change_a_consumable(): void
    {
        $laboratory = Laboratory::factory()->create();
        $consumable = Consumable::factory()->for($laboratory)->create();

        $this->actingAs(User::factory()->departmentHead($laboratory->department)->create())
            ->get(route('consumables.edit', $consumable))
            ->assertForbidden();
    }
}
