<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scholarship>
 */
class ScholarshipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scholarship_name' => 'Beasiswa '.fake()->unique()->company(),
            'institution' => fake()->company(),
            'level' => fake()->randomElement(EducationLevel::cases()),
            'location' => fake()->randomElement(['Indonesia', 'Jakarta', 'Yogyakarta', 'Bandung', 'Australia', 'Jepang', 'Belanda']),
            'scope' => LocationScope::DalamNegeri,
            'sktm_require' => false,
            'minimum_value' => null,
            'maximum_age' => null,
            'opening_date' => now()->subDays(30),
            'closing_date' => now()->addDays(30),
            'estimated_quota' => fake()->randomElement([null, 10, 25, 50, 100]),
            'link' => fake()->url(),
            'verification_date' => now()->addDays(fake()->numberBetween(130, 220)),
            'note' => fake()->sentence(),
            'status' => ScholarshipStatus::Active,
            'requires_essay' => true,
            'requires_interview' => true,
            'requires_language_test' => true,
            'video_url' => null,
            'funding_type' => null,
            'funding_summary' => null,
            'benefit_value' => null,
            'requirement_tags' => null,
            // Checked by default so the classic matching tests read as before; the unchecked case is tested on purpose.
            'eligibility_checked_at' => now(),
            'knowledge_status' => ScholarshipKnowledge::Learned,
        ];
    }

    /**
     * Indicate a scholarship the team only entered facts for ("Hanya informasi"): the AI studies it on first pick.
     */
    public function infoOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'knowledge_status' => ScholarshipKnowledge::Info,
        ]);
    }

    /**
     * Indicate a document-only selection: no essay, no interview, no language test.
     */
    public function berkasOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_essay' => false,
            'requires_interview' => false,
            'requires_language_test' => false,
        ]);
    }

    /**
     * Indicate that the scholarship is visible for the given education level.
     */
    public function forLevel(EducationLevel $level): static
    {
        return $this->state(fn (array $attributes): array => [
            'level' => $level,
        ]);
    }

    /**
     * Indicate that the scholarship requires an SKTM/KHI letter.
     */
    public function requiringSktm(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sktm_require' => true,
        ]);
    }

    /**
     * Indicate that the scholarship has no eligibility restrictions.
     */
    public function withoutRequirements(): static
    {
        return $this->state(fn (array $attributes): array => [
            'minimum_value' => null,
            'maximum_age' => null,
            'sktm_require' => false,
        ]);
    }

    /**
     * Indicate that the scholarship has a card image stored on the public disk.
     */
    public function withImage(string $path = 'scholarships/contoh.webp'): static
    {
        return $this->state(fn (array $attributes): array => [
            'image_path' => $path,
        ]);
    }

    /**
     * Indicate that the scholarship is still a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ScholarshipStatus::Draft,
        ]);
    }

    /**
     * Indicate that the registration window has closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ScholarshipStatus::Closed,
            'closing_date' => now()->subDays(5),
        ]);
    }

    /**
     * Indicate that the scholarship registration window ends soon.
     */
    public function closingSoon(int $days = 3): static
    {
        return $this->state(fn (array $attributes): array => [
            'closing_date' => now()->addDays($days),
        ]);
    }
}
