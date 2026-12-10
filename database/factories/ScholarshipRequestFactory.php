<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for "Beasiswa yang kamu cari tidak ada?" requests.
 *
 * @extends Factory<ScholarshipRequest>
 */
class ScholarshipRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Beasiswa '.fake()->unique()->lexify('??????').' '.fake()->lexify('????');

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'name_key' => Scholarship::nameKey($name),
            'search' => $name,
            'level' => null,
            'link' => null,
            'note' => null,
            'status' => ReportStatus::New,
        ];
    }
}
