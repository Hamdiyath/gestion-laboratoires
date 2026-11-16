<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Equipment;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipmentPhotoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_serves_the_photo_to_someone_who_can_see_the_equipment(): void
    {
        Storage::fake('local');
        $laboratory = Laboratory::factory()->create();
        $path = UploadedFile::fake()->image('photo.png')->store('equipment-photos', 'local');
        $equipment = Equipment::factory()->for($laboratory)->create(['photo_path' => $path]);

        $this->actingAs(User::factory()->labTechnician($laboratory)->create())
            ->get(route('equipment.photo', $equipment))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_hides_the_photo_of_another_laboratory(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('photo.png')->store('equipment-photos', 'local');
        $equipment = Equipment::factory()->create(['photo_path' => $path]);

        $this->actingAs(User::factory()->labTechnician(Laboratory::factory()->create())->create())
            ->get(route('equipment.photo', $equipment))
            ->assertNotFound();
    }

    public function test_answers_404_when_there_is_no_photo(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('equipment.photo', Equipment::factory()->create()))
            ->assertNotFound();
    }
}
