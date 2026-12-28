<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\OpeningHourException>
 */
class OpeningHourExceptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('+1 day', '+1 year')->format('Y-m-d'),
            'is_closed' => false,
            'open_hour' => 10,
            'close_hour' => 20,
            'note' => null,
        ];
    }

    /**
     * De hele dag gesloten.
     */
    public function closed(): static
    {
        return $this->state([
            'is_closed' => true,
            'open_hour' => null,
            'close_hour' => null,
        ]);
    }
}
