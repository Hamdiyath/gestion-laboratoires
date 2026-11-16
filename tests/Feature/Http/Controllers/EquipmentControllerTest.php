<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('equipment.index'))->assertRedirect(route('login'));
    }

    public function test_lists_only_equipment_of_the_technician_laboratories(): void
    {
        $laboratory = Laboratory::factory()->create();
        Equipment::factory()->for($laboratory)->create(['name' => 'Oscilloscope du labo']);
        Equipment::factory()->create(['name' => 'Microscope d\'ailleurs']);

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Oscilloscope du labo')
            ->assertDontSee('Microscope d\'ailleurs');
    }

    public function test_filters_by_search_category_and_status(): void
    {
        $admin = User::factory()->admin()->create();
        Equipment::factory()->create(['name' => 'Moteur A', 'category' => 'Machines']);
        Equipment::factory()->broken()->create(['name' => 'Moteur B', 'category' => 'Machines']);
        Equipment::factory()->broken()->create(['name' => 'Moteur C', 'category' => 'Autres']);

        $this->actingAs($admin)
            ->get(route('equipment.index', ['search' => 'Moteur', 'category' => 'Machines', 'status' => 'broken']))
            ->assertOk()
            ->assertSee('Moteur B')
            ->assertDontSee('Moteur A')
            ->assertDontSee('Moteur C');
    }

    public function test_search_also_matches_the_inventory_code_and_serial_number(): void
    {
        $admin = User::factory()->admin()->create();
        Equipment::factory()->create(['name' => 'Par code', 'inventory_code' => 'INV-77777']);
        Equipment::factory()->create(['name' => 'Par série', 'serial_number' => 'SN-ABC-1']);
        Equipment::factory()->create(['name' => 'Sans rapport']);

        $this->actingAs($admin)->get(route('equipment.index', ['search' => '77777']))->assertSee('Par code')->assertDontSee('Sans rapport');
        $this->actingAs($admin)->get(route('equipment.index', ['search' => 'ABC-1']))->assertSee('Par série')->assertDontSee('Sans rapport');
    }

    public function test_technician_adds_equipment_with_a_photo(): void
    {
        Storage::fake('local');
        $laboratory = Laboratory::factory()->create();
        $technician = User::factory()->labTechnician($laboratory)->create();

        $response = $this->actingAs($technician)->post(route('equipment.store'), [
            'laboratory_id' => $laboratory->id,
            'inventory_code' => 'INV-00125',
            'name' => 'Oscilloscope numérique',
            'manufacture_year' => 2021,
            'acquired_on' => '2022-09-15',
            'photo' => UploadedFile::fake()->image('oscillo.png', 800, 600),
        ]);

        $equipment = Equipment::sole();
        $response->assertRedirect(route('equipment.show', $equipment));
        $this->assertSame('INV-00125', $equipment->inventory_code);
        $this->assertTrue($equipment->laboratory->is($laboratory));
        $this->assertSame('in_service', $equipment->status->value);
        Storage::disk('local')->assertExists($equipment->photo_path);
    }

    public function test_reports_missing_fields_in_french(): void
    {
        $laboratory = Laboratory::factory()->create();

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->post(route('equipment.store'), [])
            ->assertSessionHasErrors([
                'laboratory_id' => 'Le champ laboratoire est obligatoire.',
                'inventory_code' => 'Le champ code d\'inventaire est obligatoire.',
                'name' => 'Le champ nom est obligatoire.',
            ]);
    }

    public function test_rejects_an_inventory_code_already_used(): void
    {
        Equipment::factory()->create(['inventory_code' => 'INV-1']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('equipment.store'), [
                'laboratory_id' => Laboratory::factory()->create()->id,
                'inventory_code' => 'INV-1',
                'name' => 'Doublon',
            ])
            ->assertSessionHasErrors(['inventory_code' => 'Ce code d\'inventaire est déjà utilisé par un autre matériel.']);
    }

    public function test_rejects_a_file_that_is_not_an_image(): void
    {
        $laboratory = Laboratory::factory()->create();

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->post(route('equipment.store'), [
                'laboratory_id' => $laboratory->id,
                'inventory_code' => 'INV-2',
                'name' => 'Balance',
                'photo' => UploadedFile::fake()->create('notice.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['photo' => 'Le fichier photo doit être une image.']);
    }

    public function test_technician_cannot_add_equipment_to_another_laboratory(): void
    {
        $technician = User::factory()->labTechnician(Laboratory::factory()->create())->create();

        $this->actingAs($technician)
            ->post(route('equipment.store'), [
                'laboratory_id' => Laboratory::factory()->create()->id,
                'inventory_code' => 'INV-3',
                'name' => 'Intrus',
            ])
            ->assertSessionHasErrors(['laboratory_id' => 'Vous ne pouvez pas gérer l\'inventaire de ce laboratoire.']);

        $this->assertSame(0, Equipment::count());
    }

    public function test_department_head_cannot_open_the_add_form(): void
    {
        $laboratory = Laboratory::factory()->create();

        $this->actingAs(User::factory()->departmentHead($laboratory->department)->create())
            ->get(route('equipment.create'))
            ->assertForbidden();
    }

    public function test_shows_the_detail_sheet_with_its_incidents(): void
    {
        $laboratory = Laboratory::factory()->create();
        $equipment = Equipment::factory()->for($laboratory)->create(['specifications' => '2 voies, 50 MHz']);
        Incident::factory()->for($equipment)->closed()->create();

        $this->actingAs(User::factory()->departmentHead($laboratory->department)->create())
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('2 voies, 50 MHz')
            ->assertSee('Clôturé')
            ->assertDontSee('Modifier');
    }

    public function test_equipment_of_another_laboratory_answers_404(): void
    {
        $technician = User::factory()->labTechnician(Laboratory::factory()->create())->create();

        $this->actingAs($technician)->get(route('equipment.show', Equipment::factory()->create()))->assertNotFound();
    }

    public function test_updating_replaces_the_photo_and_deletes_the_old_one(): void
    {
        Storage::fake('local');
        $laboratory = Laboratory::factory()->create();
        $equipment = Equipment::factory()->for($laboratory)->create(['photo_path' => 'equipment-photos/ancienne.jpg']);
        Storage::disk('local')->put('equipment-photos/ancienne.jpg', 'photo');

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->put(route('equipment.update', $equipment), [
                'laboratory_id' => $laboratory->id,
                'inventory_code' => $equipment->inventory_code,
                'name' => 'Nouveau nom',
                'photo' => UploadedFile::fake()->image('nouvelle.png'),
            ])
            ->assertRedirect(route('equipment.show', $equipment));

        $equipment->refresh();
        $this->assertSame('Nouveau nom', $equipment->name);
        Storage::disk('local')->assertMissing('equipment-photos/ancienne.jpg');
        Storage::disk('local')->assertExists($equipment->photo_path);
    }

    public function test_updating_can_remove_the_photo(): void
    {
        Storage::fake('local');
        $equipment = Equipment::factory()->create(['photo_path' => 'equipment-photos/a.jpg']);
        Storage::disk('local')->put('equipment-photos/a.jpg', 'photo');

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('equipment.update', $equipment), [
                'laboratory_id' => $equipment->laboratory_id,
                'inventory_code' => $equipment->inventory_code,
                'name' => $equipment->name,
                'remove_photo' => '1',
            ]);

        $this->assertNull($equipment->fresh()->photo_path);
        Storage::disk('local')->assertMissing('equipment-photos/a.jpg');
    }

    public function test_keeping_its_own_inventory_code_is_not_a_duplicate(): void
    {
        $equipment = Equipment::factory()->create(['inventory_code' => 'INV-9']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('equipment.update', $equipment), [
                'laboratory_id' => $equipment->laboratory_id,
                'inventory_code' => 'INV-9',
                'name' => 'Renommé',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_technician_cannot_edit_equipment_of_another_laboratory(): void
    {
        $technician = User::factory()->labTechnician(Laboratory::factory()->create())->create();
        $equipment = Equipment::factory()->create(['name' => 'Intact']);

        $this->actingAs($technician)
            ->put(route('equipment.update', $equipment), [
                'laboratory_id' => $equipment->laboratory_id,
                'inventory_code' => $equipment->inventory_code,
                'name' => 'Modifié',
            ])
            ->assertForbidden();

        $this->assertSame('Intact', $equipment->fresh()->name);
    }
}
