<?php

namespace App\Services;

use App\Contracts\ProfileInsightServiceInterface;
use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\StudyField;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the profiling distribution for the admin "Sebaran profil mentee" widget from the users table (mentees who
 * finished profiling, admins excluded). Raw column values are mapped to the labels mentees saw; aggregates only.
 */
class ProfileInsightService implements ProfileInsightServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function summary(): array
    {
        return Cache::remember('admin:profile-insight:v1', now()->addMinutes(10), fn (): array => $this->build());
    }

    /**
     * Compute the summary.
     *
     * @return array{total: int, profiled: int, persona: array<int, array{label: string, count: int, percent: int}>, groups: array<int, array{key: string, title: string, answered: int, rows: array<int, array{label: string, count: int, percent: int}>}>}
     */
    private function build(): array
    {
        $mentees = User::query()->whereDoesntHave('roles');
        $total = (clone $mentees)->count();

        /** @var Collection<int, object> $rows */
        $rows = (clone $mentees)
            ->whereNotNull('profile_completed_at')
            ->toBase()
            ->get(['level', 'current_semester', 'study_field', 'campus_type', 'province', 'age', 'gpa', 'report_average', 'has_sktm', 'desired_level', 'desired_location']);
        $profiled = $rows->count();

        $level = fn (mixed $value): ?string => EducationLevel::tryFrom((string) $value)?->getLabel();
        $field = fn (mixed $value): ?string => StudyField::tryFrom((string) $value)?->getLabel();
        $campus = fn (mixed $value): ?string => CampusType::tryFrom((string) $value)?->getLabel();

        $groups = [
            $this->group($rows, 'level', 'Jenjang sekarang', $level),
            $this->group($rows, 'current_semester', 'Semester', fn (mixed $value): ?string => $value === null ? null : 'Semester '.(int) $value, sortByLabel: true),
            $this->group($rows, 'study_field', 'Rumpun jurusan', $field),
            $this->group($rows, 'campus_type', 'Jenis kampus', $campus),
            $this->group($rows, 'province', 'Provinsi', fn (mixed $value): ?string => $value === null || $value === '' ? null : (string) $value, limit: 10),
            $this->group($rows, 'age', 'Usia', fn (mixed $value): ?string => $this->ageBucket($value), sortByLabel: true),
            $this->group($rows, 'gpa', 'IPK', fn (mixed $value): ?string => $this->gpaBucket($value), sortByLabel: true),
            $this->group($rows, 'report_average', 'Rata-rata rapor', fn (mixed $value): ?string => $this->reportBucket($value), sortByLabel: true),
            $this->group($rows, 'has_sktm', 'Punya SKTM', fn (mixed $value): ?string => $value === null ? null : ((bool) $value ? 'Punya' : 'Tidak')),
            $this->group($rows, 'desired_level', 'Jenjang yang dikejar', $level),
            $this->group($rows, 'desired_location', 'Tujuan studi', fn (mixed $value): ?string => LocationScope::tryFrom((string) $value)?->getLabel()),
        ];

        $persona = $rows
            ->map(function (object $row) use ($level, $field, $campus): ?string {
                $parts = array_filter([$level($row->level ?? null), $field($row->study_field ?? null), $campus($row->campus_type ?? null)]);

                return $parts === [] ? null : implode(' · ', $parts);
            })
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(5)
            ->map(fn (int $count, string $label): array => ['label' => $label, 'count' => $count, 'percent' => $this->percent($count, $profiled)])
            ->values()
            ->all();

        return ['total' => $total, 'profiled' => $profiled, 'persona' => $persona, 'groups' => $groups];
    }

    /**
     * One distribution: label => count, largest first (or by label for ordered buckets).
     *
     * @param  Collection<int, object>  $rows  Profiled mentees.
     * @param  callable(mixed): ?string  $label  Maps a raw value to its label (null = not answered).
     * @return array{key: string, title: string, answered: int, rows: array<int, array{label: string, count: int, percent: int}>}
     */
    private function group(Collection $rows, string $column, string $title, callable $label, int $limit = 12, bool $sortByLabel = false): array
    {
        $counts = $rows->map(fn (object $row): ?string => $label($row->{$column} ?? null))->filter()->countBy();
        $answered = (int) $counts->sum();
        $counts = $sortByLabel ? $counts->sortKeysUsing('strnatcmp') : $counts->sortDesc();

        return [
            'key' => $column,
            'title' => $title,
            'answered' => $answered,
            'rows' => $counts->take($limit)
                ->map(fn (int $count, string $name): array => ['label' => (string) preg_replace('/^\d+\. /', '', $name), 'count' => $count, 'percent' => $this->percent($count, $answered)])
                ->values()
                ->all(),
        ];
    }

    /**
     * Age bucket label ("N. " prefix keeps the buckets in order and is removed before display).
     */
    private function ageBucket(mixed $value): ?string
    {
        if (! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        $age = (int) $value;

        return match (true) {
            $age <= 15 => '1. 15 ke bawah',
            $age <= 18 => '2. 16-18',
            $age <= 22 => '3. 19-22',
            $age <= 26 => '4. 23-26',
            $age <= 30 => '5. 27-30',
            default => '6. 31 ke atas',
        };
    }

    /**
     * GPA bucket label (scale 4).
     */
    private function gpaBucket(mixed $value): ?string
    {
        $gpa = is_numeric(str_replace(',', '.', (string) $value)) ? (float) str_replace(',', '.', (string) $value) : null;

        if ($gpa === null || $gpa <= 0 || $gpa > 4) {
            return null;
        }

        return match (true) {
            $gpa < 3.0 => '1. Di bawah 3,00',
            $gpa < 3.25 => '2. 3,00-3,24',
            $gpa < 3.5 => '3. 3,25-3,49',
            $gpa < 3.75 => '4. 3,50-3,74',
            default => '5. 3,75-4,00',
        };
    }

    /**
     * Report average bucket label (0-100).
     */
    private function reportBucket(mixed $value): ?string
    {
        if (! is_numeric($value) || (float) $value <= 0) {
            return null;
        }

        $report = (float) $value;

        return match (true) {
            $report < 80 => '1. Di bawah 80',
            $report < 85 => '2. 80-84',
            $report < 90 => '3. 85-89',
            default => '4. 90 ke atas',
        };
    }

    /**
     * Whole percent of a part.
     */
    private function percent(int $part, int $whole): int
    {
        return (int) round($part / max(1, $whole) * 100);
    }
}
