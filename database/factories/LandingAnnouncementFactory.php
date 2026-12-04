<?php

namespace Database\Factories;

use App\Models\LandingAnnouncement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LandingAnnouncement>
 */
class LandingAnnouncementFactory extends Factory
{
    /**
     * Define the model's default state: an active message without a link.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message' => 'Kelas live baru minggu ini, '.fake()->word().' '.fake()->word(),
            'link_url' => null,
            'link_label' => null,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 10),
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    /**
     * Indicate that the announcement is switched off.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }

    /**
     * Give the announcement a link and its label.
     */
    public function withLink(string $url = '/faq', string $label = 'Cek di sini'): static
    {
        return $this->state(fn (array $attributes): array => ['link_url' => $url, 'link_label' => $label]);
    }
}
