<?php

namespace Database\Factories;

use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<News>
 */
class NewsFactory extends Factory
{
    protected $model = News::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->words(3, true),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'publish_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'sort_order' => fake()->numberBetween(0, 10),
            'is_visible' => true,
            'show_on_home' => true,
        ];
    }
}
