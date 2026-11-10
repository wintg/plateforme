<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'username' => 'admin'.fake()->unique()->numberBetween(100, 99999),
            'name' => fake()->name(),
            'password' => static::$password ??= Hash::make('Essai1234'),
            'actif' => true,
        ];
    }

    public function desactive(): static
    {
        return $this->state(fn () => ['actif' => false]);
    }
}
