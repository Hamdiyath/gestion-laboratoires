<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'password' => 'password123',
            'is_active' => true,
            'must_change_password' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function locked(): static
    {
        return $this->state(fn () => [
            'failed_login_attempts' => 5,
            'locked_until' => now()->addMinutes(30),
        ]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn () => ['must_change_password' => true]);
    }

    public function withRole(RoleName $role): static
    {
        return $this->afterCreating(function (User $user) use ($role) {
            $model = Role::firstOrCreate(
                ['name' => $role->value],
                ['label' => $role->label()],
            );

            $user->roles()->syncWithoutDetaching([$model->id]);
        });
    }
}
