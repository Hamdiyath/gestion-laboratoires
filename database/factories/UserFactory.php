<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
        ]);
    }

    /**
     * A department head; pass the department to make the user its head.
     */
    public function departmentHead(?Department $department = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::DepartmentHead,
        ])->afterCreating(function (User $user) use ($department): void {
            $department?->head()->associate($user)->save();
        });
    }

    /**
     * A lab technician; pass the laboratory to assign the user to it.
     */
    public function labTechnician(?Laboratory $laboratory = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::LabTechnician,
        ])->afterCreating(function (User $user) use ($laboratory): void {
            if ($laboratory !== null) {
                $user->laboratories()->attach($laboratory);
            }
        });
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
