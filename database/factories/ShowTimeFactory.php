<?php

namespace Database\Factories;

use App\Models\Show;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ShowTime>
 */
class ShowTimeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'show_id' => Show::factory(),
            'days' => [1, 2, 3, 4, 5, 6, 7],
            'start_time' => '14:00',
            'end_time' => '14:30',
            'edition' => fake()->words(2, true),
            'location' => fake()->words(2, true),
        ];
    }
}
