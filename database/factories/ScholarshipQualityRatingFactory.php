<?php

namespace Database\Factories;

use App\Models\Scholarship;
use App\Models\ScholarshipQualityRating;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipQualityRating>
 */
class ScholarshipQualityRatingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scholarship_id' => Scholarship::factory(),
            'user_id' => User::factory(),
            'rating' => fake()->numberBetween(1, 5),
            'source' => 'admin',
            'note' => null,
            'reports_count' => 0,
        ];
    }
}
