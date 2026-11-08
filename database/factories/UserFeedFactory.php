<?php

namespace Database\Factories;

use App\Models\Feed;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserFeed>
 */
class UserFeedFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'feed_id' => Feed::factory(),
            'name' => $this->faker->words(2, true),
            'color' => '',
            'tags' => [$this->faker->word()],
            'hidden' => false,
            'site' => '',
            'position' => 0,
        ];
    }
}
