<?php

namespace Database\Factories;

use App\Models\JourneyExperience;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds Kenali Diri experiences; the default is a complete one (S, T and A filled).
 *
 * @extends Factory<JourneyExperience>
 */
class JourneyExperienceFactory extends Factory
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
            'category' => 'organisasi',
            'name' => 'Kegiatan '.fake()->word(),
            'role' => 'Koordinator',
            'level' => 'Kampus',
            'year' => '2025',
            'status' => 'Selesai',
            'situation' => 'Banyak teman belum tahu cara mendaftar program kampus.',
            'task' => 'Aku diminta menyusun panduan pendaftaran untuk angkatan baru.',
            'action' => 'Menyusun panduan singkat, mengajak tiga teman jadi pendamping, dan membuka sesi tanya jawab tiap minggu.',
            'result' => null,
            'lesson' => null,
            'is_champion' => false,
            'champion_position' => null,
        ];
    }

    /**
     * An experience with only the category picked.
     */
    public function started(): static
    {
        return $this->state(fn (): array => [
            'name' => null,
            'role' => null,
            'level' => null,
            'year' => null,
            'status' => null,
            'situation' => null,
            'task' => null,
            'action' => null,
        ]);
    }

    /**
     * A chosen Jagoan at the given position.
     */
    public function champion(int $position = 1): static
    {
        return $this->state(fn (): array => ['is_champion' => true, 'champion_position' => $position]);
    }
}
