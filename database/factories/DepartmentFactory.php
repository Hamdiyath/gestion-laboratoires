<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Département '.fake()->randomElement([
                'Génie civil', 'Génie électrique', 'Génie mécanique', 'Informatique', 'Chimie', 'Biologie', 'Physique',
                'Énergétique', 'Agroalimentaire', 'Maintenance industrielle',
            ]),
            'code' => fake()->unique()->bothify('DEP-###'),
            'is_active' => true,
        ];
    }
}
