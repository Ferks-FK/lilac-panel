<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'password' => 'a good password',
            'steam_id' => '7656119'.fake()->unique()->numerify('##########'),
            'name' => fake()->name(),
            'role' => Role::Owner,
        ];
    }
}
