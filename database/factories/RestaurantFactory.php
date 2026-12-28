<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Restaurant>
 */
class RestaurantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));
        $slug = Str::slug($name);

        return [
            'name' => $name,
            'type' => 'Snackbar',
            'subtitle' => fake()->sentence(4),
            'tagline' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'list_image' => "restaurants/{$slug}-list.webp",
            'background_image' => "restaurants/{$slug}-background.webp",
            'slug' => $slug,
            'public' => true,
        ];
    }

    /**
     * Alleen zichtbaar voor admins.
     */
    public function hidden(): static
    {
        return $this->state(['public' => false]);
    }
}
