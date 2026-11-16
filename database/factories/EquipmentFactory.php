<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\Laboratory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$name, $category] = fake()->randomElement([
            ['Oscilloscope numérique', 'Mesure'],
            ['Multimètre', 'Mesure'],
            ['Générateur de fonctions', 'Mesure'],
            ['Moteur asynchrone triphasé', 'Machines électriques'],
            ['Ordinateur de bureau', 'Informatique'],
            ['Vidéoprojecteur', 'Informatique'],
            ['Microscope optique', 'Optique'],
            ['Balance de précision', 'Pesage'],
            ['Étuve de laboratoire', 'Chauffage'],
            ['Presse hydraulique', 'Essais mécaniques'],
        ]);

        return [
            'laboratory_id' => Laboratory::factory(),
            'inventory_code' => fake()->unique()->bothify('INV-#####'),
            'name' => $name,
            'category' => $category,
            'manufacturer' => fake()->company(),
            'model' => fake()->bothify('??-####'),
            'manufacture_year' => fake()->numberBetween(2005, 2025),
            'serial_number' => fake()->bothify('SN########'),
            'specifications' => fake()->sentence(),
            'educational_use' => fake()->sentence(),
            'location' => 'Armoire '.fake()->numberBetween(1, 12),
            'status' => EquipmentStatus::InService,
            'acquired_on' => fake()->dateTimeBetween('-10 years', '-1 month'),
        ];
    }

    public function broken(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EquipmentStatus::Broken,
        ]);
    }

    public function stolen(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EquipmentStatus::Stolen,
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EquipmentStatus::Retired,
        ]);
    }
}
