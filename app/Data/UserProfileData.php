<?php

namespace App\Data;

use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\StudyField;
use App\Models\Scholarship;
use App\Models\User;
use App\Support\LanguageScore;
use Spatie\LaravelData\Data;

/**
 * Immutable snapshot of the mentee profile used to match scholarships.
 */
class UserProfileData extends Data
{
    /**
     * @param  EducationLevel  $level  Current education level.
     * @param  int  $age  Age in years.
     * @param  float|null  $gpa  GPA on a 0-4 scale.
     * @param  bool  $has_sktm  Whether the mentee holds an SKTM/KHI.
     * @param  EducationLevel  $desired_level  Target education level.
     * @param  LocationScope  $desired_location  Domestic or international study.
     * @param  int|null  $cluster_id  Field of study cluster.
     * @param  string|null  $cluster_name  Cluster label for match explanations.
     * @param  int|null  $current_semester  Current college semester, null when unknown or not in college.
     * @param  CampusType|null  $campus_type  Campus kind now, or of the campus aimed for when the mentee looks for the next level (revisi 2026-12-11), null when unknown.
     * @param  string|null  $campus_name  Campus name as typed.
     * @param  bool|null  $campus_is_target  Whether the campus is the aimed one (true), the current one (false), or answered before the place step (null).
     * @param  StudyField|null  $study_field  Rumpun jurusan, current or planned.
     * @param  string|null  $province  Domicile province.
     * @param  float|null  $report_average  Average report grade 0-100 (school / first semester students).
     * @param  Gender|null  $gender  Optional gender answer (revisi 2026-12-09), null = not answered.
     * @param  int|null  $school_grade  School grade 7-12 (revisi 2026-12-10), null = not at school or not answered.
     * @param  int|null  $graduation_year  Year the current level was finished, null = still studying or not answered.
     * @param  array<string, float>  $language_scores  Best language score per test the mentee wrote in Tes Bahasa.
     * @param  list<string>  $desired_countries  Optional destination countries abroad (permintaan Farhan 2026-12-11), [] = any.
     * @param  bool|null  $other_scholarship  Receiving another scholarship now, null = not answered.
     * @param  bool|null  $has_disability  Optional and sensitive, only for disability lanes; null = not answered.
     */
    public function __construct(
        public EducationLevel $level,
        public int $age,
        public ?float $gpa,
        public bool $has_sktm,
        public EducationLevel $desired_level,
        public LocationScope $desired_location,
        public ?int $cluster_id = null,
        public ?string $cluster_name = null,
        public ?int $current_semester = null,
        public ?CampusType $campus_type = null,
        public ?string $campus_name = null,
        public ?bool $campus_is_target = null,
        public ?StudyField $study_field = null,
        public ?string $province = null,
        public ?float $report_average = null,
        public ?Gender $gender = null,
        public ?int $school_grade = null,
        public ?int $graduation_year = null,
        public array $language_scores = [],
        public array $desired_countries = [],
        public ?bool $other_scholarship = null,
        public ?bool $has_disability = null,
    ) {}

    /**
     * Build the DTO from a persisted mentee.
     */
    public static function fromUser(User $user): self
    {
        return new self(
            level: $user->level ?? EducationLevel::S1,
            age: $user->age ?? 0,
            gpa: $user->gpa === null ? null : (float) $user->gpa,
            has_sktm: (bool) $user->has_sktm,
            desired_level: $user->desired_level ?? EducationLevel::S1,
            desired_location: $user->desired_location ?? LocationScope::DalamNegeri,
            cluster_id: $user->cluster_id,
            cluster_name: $user->cluster?->label,
            current_semester: $user->current_semester,
            campus_type: $user->campus_type,
            campus_name: $user->campus_name,
            campus_is_target: $user->campus_is_target,
            study_field: $user->study_field,
            province: $user->province,
            report_average: $user->report_average === null ? null : (float) $user->report_average,
            gender: $user->gender,
            school_grade: $user->school_grade,
            graduation_year: $user->graduation_year,
            language_scores: self::languageScoresOf($user),
            desired_countries: Scholarship::knownCountries($user->desired_countries),
            other_scholarship: $user->other_scholarship,
            has_disability: $user->has_disability,
        );
    }

    /**
     * Best score per language test the mentee wrote in profiling or in the Tes Bahasa step of any scholarship (revisi
     * 2026-12-10).
     *
     * @return array<string, float>
     */
    private static function languageScoresOf(User $user): array
    {
        if (! $user->exists) {
            return [];
        }

        // One read per mentee per request: a page builds this snapshot several times (catalog, recommendations).
        return once(fn (): array => self::readLanguageScores($user));
    }

    /**
     * Read the language scores from the mentee's applications and from profiling (users.language_score, revisi
     * 2026-12-10).
     *
     * @return array<string, float>
     */
    private static function readLanguageScores(User $user): array
    {
        $scores = [];
        $texts = $user->scholarshipApplications()->whereNotNull('test_score')->pluck('test_score')->push($user->language_score);

        foreach ($texts as $text) {
            foreach (LanguageScore::parse(is_string($text) ? $text : null) as $key => $score) {
                $scores[$key] = max($scores[$key] ?? 0.0, $score);
            }
        }

        return $scores;
    }

    /**
     * Get the scholarship levels this mentee can be matched with: the ones open to their current education level
     * plus the level they aim for (QA 2026-12-08: an S1 graduate aiming for S2 must see S2 scholarships).
     *
     * @return array<int, string>
     */
    public function eligibleLevelValues(): array
    {
        return array_values(array_unique([...$this->level->matchingLevelValues(), $this->desired_level->value]));
    }

    /**
     * Whether this mentee is judged on the report grade rather than an IPK (school or first college semester).
     */
    public function usesReportGrade(): bool
    {
        return $this->level->isSchool()
            || (in_array($this->level, [EducationLevel::D3, EducationLevel::D4, EducationLevel::S1], true) && $this->current_semester === 1);
    }

    /**
     * Whether the mentee said they finished their current level (a graduation year is known).
     */
    public function isGraduated(): bool
    {
        return $this->graduation_year !== null;
    }

    /**
     * Determine whether every profiling field required for matching is present.
     */
    public function isComplete(): bool
    {
        return $this->age > 0;
    }
}
