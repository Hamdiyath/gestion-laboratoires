<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The equipment status is not synchronised: create the equipment in the matching state
 * (for example `Equipment::factory()->broken()`) when a test depends on it.
 *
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
            'equipment_id' => Equipment::factory(),
            'laboratory_id' => fn (array $attributes) => Equipment::query()->whereKey($attributes['equipment_id'])->value('laboratory_id'),
            'reported_by' => User::factory(),
            'type' => IncidentType::Breakdown,
            'status' => IncidentStatus::Open,
            'occurred_on' => fake()->dateTimeBetween('-2 months'),
            'description' => fake()->paragraph(),
        ];
    }

    public function theft(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => IncidentType::Theft,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => IncidentStatus::InProgress,
        ]);
    }

    public function resolved(EquipmentStatus $outcome = EquipmentStatus::InService): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => IncidentStatus::Resolved,
            'resolution' => fake()->sentence(),
            'equipment_outcome' => $outcome,
            'resolved_at' => now(),
        ]);
    }

    public function closed(): static
    {
        return $this->resolved()->state(fn (array $attributes) => [
            'status' => IncidentStatus::Closed,
            'closed_by' => User::factory()->admin(),
            'closed_at' => now(),
        ]);
    }
}
