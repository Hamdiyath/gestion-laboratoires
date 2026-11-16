<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Laboratory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Laboratory>
 */
class LaboratoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'name' => 'Laboratoire '.fake()->randomElement(['d\'électronique', 'de chimie', 'de mécanique', 'd\'informatique', 'de physique', 'de résistance des matériaux']),
            'code' => fake()->unique()->bothify('LAB-###'),
            'location' => 'Bâtiment '.fake()->randomLetter().', salle '.fake()->numberBetween(1, 30),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
