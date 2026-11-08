<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $username = fake()->unique()->userName();

        return [
            'name' => $username,
            'email' => fake()->unique()->safeEmail(),
            'auth_provider' => User::LOCAL,
            'auth_subject' => $username,
        ];
    }

    public function oidc(): static
    {
        return $this->state(fn (array $attributes) => [
            'auth_provider' => User::OIDC,
            'auth_subject' => 'https://idp.example|' . fake()->uuid(),
        ]);
    }
}
