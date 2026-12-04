<?php

namespace Database\Factories;

use App\Models\GameStatement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GameStatement>
 */
class GameStatementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'text' => 'Pernyataan '.fake()->unique()->words(4, true),
            'is_true' => fake()->boolean(),
            'explanation' => fake()->sentence(),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
