<?php

namespace Database\Factories;

use App\Models\Consumable;
use App\Models\Laboratory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consumable>
 */
class ConsumableFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$name, $category, $unit] = fake()->randomElement([
            ['Fil de cuivre 1,5 mm²', 'Câblage', 'm'],
            ['Résistances 1 kΩ', 'Composants', 'pièces'],
            ['Acide chlorhydrique 1 M', 'Solutions chimiques', 'L'],
            ['Éthanol 96 %', 'Solutions chimiques', 'L'],
            ['Gants nitrile', 'Protection', 'boîtes'],
            ['Papier filtre', 'Verrerie et filtration', 'paquets'],
            ['Étain de soudure', 'Composants', 'bobines'],
        ]);

        return [
            'laboratory_id' => Laboratory::factory(),
            'name' => $name,
            'category' => $category,
            'quantity' => fake()->numberBetween(10, 200),
            'unit' => $unit,
            'alert_threshold' => 5,
            'expires_on' => null,
            'location' => 'Étagère '.fake()->numberBetween(1, 8),
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => 2,
            'alert_threshold' => 5,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_on' => today()->subDay(),
        ]);
    }
}
