<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'context' => 'Mentee S2',
            'quote' => fake()->sentence(12),
            'source' => 'Form masukan',
            'has_permission' => true,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
