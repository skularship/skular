<?php

namespace Database\Factories;

use App\Models\GameSave;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for a game save (Skular Arena profile by default).
 *
 * @extends Factory<GameSave>
 */
class GameSaveFactory extends Factory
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
            'game' => 'arena',
            'data' => ['owned' => ['arka', 'sentra'], 'lv' => 3, 'savedAt' => now()->getTimestampMs()],
            'version' => 1,
        ];
    }
}
