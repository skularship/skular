<?php

namespace Database\Factories;

use App\Models\DiamondEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiamondEvent>
 */
class DiamondEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Event '.fake()->sentence(3),
            'body' => fake()->sentence(),
            'reward' => 5,
            'places' => ['daftar', 'wallet', 'mentor'],
            'max_claims' => null,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    /**
     * An approved event.
     */
    public function approved(): static
    {
        return $this->state(fn (): array => [])->afterCreating(function (DiamondEvent $event): void {
            $event->forceFill(['approved_at' => now()])->save();
        });
    }
}
