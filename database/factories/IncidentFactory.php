<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment_id' => function (): int {
                $department = Department::create([
                    'name' => 'Département '.fake()->unique()->word(),
                    'code' => fake()->unique()->bothify('DPT-###'),
                    'is_active' => true,
                ]);
                $laboratory = Laboratory::create([
                    'department_id' => $department->id,
                    'name' => 'Laboratoire '.fake()->unique()->word(),
                    'code' => fake()->unique()->bothify('LAB-###'),
                    'is_active' => true,
                ]);

                return Equipment::create([
                    'laboratory_id' => $laboratory->id,
                    'name' => fake()->word(),
                    'inventory_code' => fake()->unique()->bothify('MAT-######'),
                    'status' => EquipmentStatus::InService->value,
                ])->id;
            },
            'laboratory_id' => fn (array $attributes) => Equipment::query()->whereKey($attributes['equipment_id'])->value('laboratory_id'),
            'reported_by' => User::factory(),
            'code' => 'INC-T-'.fake()->unique()->numerify('######'),
            'type' => IncidentType::Breakdown,
            'status' => IncidentStatus::Unresolved,
            'occurred_on' => fake()->dateTimeBetween('-2 months'),
            'description' => fake()->paragraph(4),
        ];
    }

    public function plain(): static
    {
        return $this->state(fn () => ['type' => IncidentType::Incident]);
    }

    public function loss(): static
    {
        return $this->state(fn () => ['type' => IncidentType::Loss]);
    }

    public function resolved(EquipmentStatus $outcome = EquipmentStatus::InService): static
    {
        return $this->state(fn () => [
            'status' => IncidentStatus::Resolved,
            'resolution' => fake()->sentence(),
            'equipment_outcome' => $outcome,
            'resolved_at' => now(),
            'resolved_by' => User::factory(),
        ]);
    }
}
