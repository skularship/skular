<?php

namespace Database\Factories;

use App\Enums\NoticeCategory;
use App\Models\Notice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notice>
 */
class NoticeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => NoticeCategory::Info,
            'title' => 'Info '.fake()->words(3, true),
            'body' => fake()->sentence(),
            'url' => null,
            'cta_label' => null,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }
}
