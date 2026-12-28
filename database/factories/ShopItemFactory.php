<?php

namespace Database\Factories;

use App\Models\Souvenir;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ShopItem>
 */
class ShopItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'souvenir_id' => Souvenir::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(4),
            'price' => fake()->numberBetween(1, 50),
        ];
    }
}
