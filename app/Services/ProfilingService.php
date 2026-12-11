<?php

namespace App\Services;

use App\Concerns\ProfilingRules;
use App\Contracts\InstitutionDirectoryInterface;
use App\Contracts\ProfilingServiceInterface;
use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\StudyField;
use App\Models\Cluster;
use App\Models\Scholarship;
use App\Models\User;
use App\Support\LanguageScore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Reads and persists the profiling answers on the users table in one transaction (the "Kampus & jurusan" step
 * since data beasiswa 2026-12-08: campus kind, campus, study field, major, province).
 */
class ProfilingService implements ProfilingServiceInterface
{
    use ProfilingRules;

    /**
     * The ordered profiling steps, matching the keys used in the session.
     *
     * @var array<int, string>
     */
    public const STEPS = [
        // Revisi 2026-12-11 (permintaan Farhan, "logika profiling awal-awal"): the current level (+ semester/kelas),
        // then the scholarship jenjang the mentee looks for, then the place: for the next level (e.g. SMA -> S1) the
        // destination country and school/campus, otherwise the country and school/campus they study at now (this
        // replaces the old "lokasi beasiswa" and "kuliah di mana" questions); then the score (IPK or rapor).
        'level',
        'desired_level',
        'desired_location',
        'gpa',
        'age',
        'has_sktm',
        // Revisi 2026-12-10 (Farhan): the separate "Bidang" step is gone; its cluster follows the rumpun jurusan.
        'study_field',
        'phone',
    ];

    /**
     * Rumpun jurusan → bidang minat (cluster name), the reverse of Wizard::CLUSTER_FIELDS.
     *
     * @var array<string, string>
     */
    public const FIELD_CLUSTERS = [
        'teknologi' => 'teknologi',
        'sains' => 'engineering',
        'teknik' => 'engineering',
        'ekonomi_bisnis' => 'bisnis',
        'sosial_hukum' => 'sosial',
        'humaniora' => 'sosial',
        'pendidikan' => 'pendidikan',
        'agama' => 'pendidikan',
        'kesehatan' => 'kesehatan',
        'seni_desain' => 'seni',
        'pertanian' => 'pertanian',
    ];

    /**
     * Get the ordered profiling steps.
     *
     * @return array<int, string>
     */
    public function steps(): array
    {
        return self::STEPS;
    }

    /**
     * Get the persisted value of every profiling step.
     *
     * @return array<string, mixed>
     */
    public function values(User $user): array
    {
        $values = [];

        foreach (self::STEPS as $step) {
            $values[$step] = $this->persistedValue($user, $step);
        }

        return $values;
    }

    /**
     * Get the filled/completed progress of the persisted profile.
     *
     * @return array{completed: int, total: int, percentage: int}
     */
    public function progress(User $user): array
    {
        $total = count(self::STEPS);
        $completed = 0;

        foreach (self::STEPS as $step) {
            if ($this->isFilled($this->persistedValue($user, $step))) {
                $completed++;
            }
        }

        return [
            'completed' => $completed,
            'total' => $total,
            'percentage' => (int) round($completed / $total * 100),
        ];
    }

    /**
     * Determine whether the profile holds enough data for scholarship matching.
     */
    public function isComplete(User $user): bool
    {
        if ($user->hasCompletedProfile()) {
            return true;
        }

        $progress = $this->progress($user);

        return $progress['completed'] === $progress['total'];
    }

    /**
     * Validate a whole profiling batch and persist it as one transaction.
     *
     * @param  array<string, mixed>  $answers
     */
    public function complete(User $user, array $answers): User
    {
        $validated = $this->withScoreCheck(
            Validator::make($answers, $this->profilingRules(), $this->profilingMessages()),
            $answers,
        )->validate();

        $level = EducationLevel::from((string) $validated['level']);
        $semester = filter_var($answers['semester'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]);
        $semester = $semester !== false && self::isCollegeLevel($level) ? $semester : null;
        $uses_report = self::usesReportGrade($level, $semester);
        [$school_grade, $graduation_year] = self::gradeAndGraduation($level, $semester, $answers);
        $language_score = self::languageScore($answers['language_score'] ?? null);
        $desired_level = EducationLevel::from((string) $validated['desired_level']);
        $place = $this->placeAnswers($validated, $level, $desired_level);

        DB::transaction(function () use ($user, $validated, $level, $desired_level, $semester, $uses_report, $school_grade, $graduation_year, $language_score, $place): void {
            $user->forceFill([
                'level' => $level,
                // Optional (revisi 2026-12-07): only kept for a mentee who is in college now.
                'current_semester' => $semester,
                // Optional (revisi 2026-12-10): school grade while at school, graduation year once graduated.
                'school_grade' => $school_grade,
                'graduation_year' => $graduation_year,
                'age' => (int) $validated['age'],
                // Optional (revisi 2026-12-09): an earlier answer is kept when none is given now.
                'gender' => filled($validated['gender'] ?? null) ? Gender::from((string) $validated['gender']) : $user->gender,
                // Keputusan Farhan 2026-12-08: a school / first semester student answers the report grade; an IPK
                // stored earlier is kept as is (data mentee adalah aset), it is only not asked now.
                'gpa' => $uses_report ? $user->gpa : (float) $validated['gpa'],
                'report_average' => $uses_report ? (float) $validated['report_average'] : ($validated['report_average'] ?? $user->report_average),
                'has_sktm' => (bool) $validated['has_sktm'],
                // Optional answers (permintaan Farhan 2026-12-11). Unlike the gender, an empty answer is stored as
                // empty: the disability answer is sensitive, so the mentee can always take it back.
                'other_scholarship' => isset($validated['other_scholarship']) ? (bool) $validated['other_scholarship'] : null,
                'has_disability' => isset($validated['has_disability']) ? (bool) $validated['has_disability'] : null,
                'desired_level' => $desired_level,
                'desired_location' => $place['location'],
                'desired_countries' => $place['countries'] === [] ? null : $place['countries'],
                'cluster_id' => self::clusterFor(StudyField::from((string) $validated['study_field'])) ?? (filled($validated['cluster'] ?? null) ? (int) $validated['cluster'] : $user->cluster_id),
                'study_field' => StudyField::from((string) $validated['study_field']),
                'campus_type' => $place['campus_type'],
                'campus_name' => $place['campus_name'],
                'school_name' => $place['school_name'],
                'campus_is_target' => $place['is_target'],
                'major' => self::cleanText($validated['major'] ?? null),
                'province' => filled($validated['province'] ?? null) ? (string) $validated['province'] : null,
                'phone' => (string) $validated['phone'],
                // Revisi 2026-12-10: optional language score (read by the matching); an earlier one is kept when empty.
                'language_score' => $language_score ?? $user->language_score,
                'profile_completed_at' => now(),
                'profiling_version' => (int) config('profiling.version'),
            ])->save();
        });

        return $user;
    }

    /**
     * The location, countries, campus kind and school/campus name from the place step (revisi 2026-12-11).
     *
     * The country decides the location (Indonesia = dalam negeri, any other answer = luar negeri with that country);
     * the campus kind follows the listed campus, the country (abroad), or for an unlisted Indonesian campus the
     * mentee's own answer. A school (SMP/SMA/SMK) is kept apart from the campus. An older client without a country
     * answer still sends the location, countries and campus kind itself.
     *
     * @param  array<string, mixed>  $validated
     * @return array{location: LocationScope, countries: list<string>, campus_type: CampusType, campus_name: string|null, school_name: string|null, is_target: bool|null}
     */
    private function placeAnswers(array $validated, EducationLevel $level, EducationLevel $desired_level): array
    {
        $country = is_string($validated['study_country'] ?? null) ? $validated['study_country'] : '';
        $answered_type = CampusType::tryFrom(is_string($validated['campus_type'] ?? null) ? $validated['campus_type'] : '');

        if ($country === '') {
            $location = LocationScope::from((string) $validated['desired_location']);

            return [
                'location' => $location,
                // Permintaan Farhan 2026-12-11: countries only matter abroad; an empty pick means "belum tahu".
                'countries' => $location === LocationScope::LuarNegeri ? Scholarship::knownCountries($validated['desired_countries'] ?? []) : [],
                'campus_type' => $answered_type ?? CampusType::Belum,
                'campus_name' => self::cleanText($validated['campus_name'] ?? null),
                'school_name' => self::cleanText($validated['school_name'] ?? null),
                'is_target' => null,
            ];
        }

        $home = $country === (string) config('regions.home_country', 'Indonesia');
        $school = self::placeKind($level, $desired_level) === 'school';
        $name = self::cleanText($validated[$school ? 'school_name' : 'campus_name'] ?? null);
        $listed = ! $school && $name !== null ? app(InstitutionDirectoryInterface::class)->find($country, $name) : null;

        $campus_type = match (true) {
            $school => CampusType::Belum,
            ! $home => CampusType::LuarNegeri,
            $name === null => CampusType::Belum,
            $listed !== null && $listed['ownership'] !== null => CampusType::from($listed['ownership']),
            in_array($answered_type, [CampusType::Negeri, CampusType::Swasta], true) => $answered_type,
            default => CampusType::Belum,
        };

        return [
            'location' => $home ? LocationScope::DalamNegeri : LocationScope::LuarNegeri,
            'countries' => $home || $country === self::ABROAD_UNDECIDED ? [] : Scholarship::knownCountries([$country]),
            'campus_type' => $campus_type,
            // A picked campus is stored with its listed name, so it matches the scholarship campus lists.
            'campus_name' => $school ? null : ($listed['name'] ?? $name),
            'school_name' => $school ? $name : null,
            'is_target' => self::isTransition($level, $desired_level),
        ];
    }

    /**
     * The bidang minat (cluster) that fits a rumpun jurusan (revisi 2026-12-10), or null when that cluster is not active.
     */
    public static function clusterFor(StudyField $field): ?int
    {
        // Every StudyField case has an entry (PHPStan checks the map against the enum).
        $name = self::FIELD_CLUSTERS[$field->value];
        $id = Cluster::query()->where('name', $name)->where('is_active', true)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The school grade and graduation year that fit the level (revisi 2026-12-10, both optional).
     *
     * A school student answers a grade of their level (SMP 7-9, SMA/SMK 10-12) or "lulus"; a graduate (school "lulus",
     * or college without a semester) may give the year they graduated, up to now and ten years back.
     *
     * @param  array<string, mixed>  $answers
     * @return array{0: int|null, 1: int|null}
     */
    public static function gradeAndGraduation(EducationLevel $level, ?int $semester, array $answers): array
    {
        $grade_answer = $answers['school_grade'] ?? null;
        $grades = $level === EducationLevel::SMP ? [7, 9] : [10, 12];
        $grade = $level->isSchool()
            ? filter_var($grade_answer, FILTER_VALIDATE_INT, ['options' => ['min_range' => $grades[0], 'max_range' => $grades[1]]])
            : false;
        $graduated = ($level->isSchool() && $grade_answer === 'lulus') || (self::isCollegeLevel($level) && $semester === null);
        $year = $graduated
            ? filter_var($answers['graduation_year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => (int) now()->year - 10, 'max_range' => (int) now()->year]])
            : false;

        return [$grade === false ? null : $grade, $year === false ? null : $year];
    }

    /**
     * The optional language score answer (revisi 2026-12-10): plain text that names at least one known test with a
     * score (App\Support\LanguageScore), e.g. "IELTS 6.5"; anything else is ignored.
     */
    public static function languageScore(mixed $answer): ?string
    {
        if (! is_string($answer)) {
            return null;
        }

        $text = mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags($answer))), 0, 120);

        return $text !== '' && LanguageScore::parse($text) !== [] ? $text : null;
    }

    /**
     * Whether a mentee at this level is in college and can have a current semester.
     */
    public static function isCollegeLevel(?EducationLevel $level): bool
    {
        return in_array($level, [EducationLevel::D3, EducationLevel::D4, EducationLevel::S1, EducationLevel::S2, EducationLevel::S3], true);
    }

    /**
     * Persisted sub-answers of the "Kampus & jurusan" step.
     *
     * Also the optional gender answered with the age (revisi 2026-12-09).
     *
     * Also the optional extras of permintaan Farhan 2026-12-11 (disability, other scholarship, destination countries).
     *
     * @return array{campus_type: string|null, campus_name: string|null, school_name: string|null, study_country: string|null, major: string|null, province: string|null, report_average: float|null, gender: string|null, has_disability: bool|null, other_scholarship: bool|null, desired_countries: list<string>}
     */
    public function studyFieldParts(User $user): array
    {
        return [
            'gender' => $user->gender?->value,
            'has_disability' => $user->has_disability,
            'other_scholarship' => $user->other_scholarship,
            'desired_countries' => Scholarship::knownCountries($user->desired_countries),
            'report_average' => $user->report_average === null ? null : (float) $user->report_average,
            'campus_type' => $user->campus_type?->value,
            'campus_name' => $user->campus_name,
            'school_name' => $user->school_name,
            'study_country' => self::countryAnswer($user),
            'major' => $user->major,
            'province' => $user->province,
        ];
    }

    /**
     * The place step's country answer for a stored profile: Indonesia, the (first) country abroad, or "luar negeri,
     * belum tahu" (revisi 2026-12-11).
     */
    public static function countryAnswer(User $user): ?string
    {
        return match ($user->desired_location) {
            LocationScope::DalamNegeri => (string) config('regions.home_country', 'Indonesia'),
            LocationScope::LuarNegeri => Scholarship::knownCountries($user->desired_countries)[0] ?? self::ABROAD_UNDECIDED,
            default => null,
        };
    }

    /**
     * Trimmed free text, or null when empty.
     */
    private static function cleanText(mixed $value): ?string
    {
        $value = is_string($value) ? trim(strip_tags($value)) : '';

        return $value === '' ? null : mb_substr($value, 0, 120);
    }

    /**
     * Get the friendly validation messages for the profiling wizard.
     *
     * @return array<string, string>
     */
    private function profilingMessages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, tanda +, tanda -, dan spasi.',
            'cluster.exists' => 'Bidang minat yang dipilih tidak tersedia. Silakan pilih ulang.',
        ];
    }

    /**
     * Get the value stored on the mentee record for a profiling step.
     */
    private function persistedValue(User $user, string $step): mixed
    {
        return match ($step) {
            'level' => $user->level?->value,
            'age' => $user->age,
            // The "Nilai" step counts as answered with an IPK or, for school students, a report grade.
            'gpa' => $user->gpa !== null
                ? (float) $user->gpa
                : ($user->report_average === null ? null : (float) $user->report_average),
            'has_sktm' => $user->has_sktm,
            'desired_level' => $user->desired_level?->value,
            'desired_location' => $user->desired_location?->value,
            'cluster' => $user->cluster_id,
            'study_field' => $user->study_field?->value,
            'phone' => $user->phone,
            default => null,
        };
    }

    /**
     * Determine whether a profiling value counts as answered.
     */
    private function isFilled(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }
}
