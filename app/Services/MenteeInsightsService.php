<?php

namespace App\Services;

use App\Contracts\JourneyServiceInterface;
use App\Contracts\MenteeInsightsServiceInterface;
use App\Enums\AdminRole;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\OrderStatus;
use App\Models\Cluster;
use App\Models\Order;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Admin insight on mentees (revisi 2026-12-09, permintaan Farhan): "Langkah per beasiswa" rebuilds every mentee's
 * Daftar path with JourneyService (the same rules the mentee sees) and counts, per scholarship, who finished each
 * step and where most of them stop; "Profil mentee" spreads the profiling answers and finds the most common persona.
 * Both are cached for a few minutes; admins are left out.
 */
class MenteeInsightsService implements MenteeInsightsServiceInterface
{
    private const CACHE_SECONDS = 600;

    /**
     * Daftar path steps in the order a mentee walks them ("pilih" only exists before a pick, so it is left out).
     */
    private const STEPS = ['syarat', 'berkas', 'cerita', 'nyambung', 'mimpi', 'esai', 'tes', 'wawancara', 'export', 'kirim'];

    public function __construct(private JourneyServiceInterface $journey) {}

    /**
     * {@inheritDoc}
     */
    public function stepCompletion(): array
    {
        return Cache::remember('dashboard:insights:steps', self::CACHE_SECONDS, function (): array {
            $empty = fn (): array => array_fill_keys(self::STEPS, ['done' => 0, 'of' => 0]);
            /** @var array<int, array{picks: int, all_done: int, cells: array<string, array{done: int, of: int}>, stuck: array<string, int>}> $per */
            $per = [];
            $total = ['mentees' => 0, 'picks' => 0, 'cells' => $empty(), 'stuck' => []];

            $this->mentees()
                ->whereHas('scholarshipApplications')
                ->with(['scholarshipApplications' => fn ($query) => $query->with('scholarship')])
                ->chunkById(200, function (Collection $users) use (&$per, &$total, $empty): void {
                    foreach ($users as $user) {
                        /** @var User $user */
                        $applications = $user->scholarshipApplications->filter(fn (ScholarshipApplication $application): bool => $application->scholarship !== null)->values();

                        if ($applications->isEmpty()) {
                            continue;
                        }

                        $paths = $this->journey->paths($user, $this->journey->snapshot($user, $applications), $applications);
                        $total['mentees']++;

                        foreach ($applications as $application) {
                            $path = $paths[$application->id] ?? null;

                            if ($path === null) {
                                continue;
                            }

                            $id = $application->scholarship_id;
                            $per[$id] ??= ['picks' => 0, 'all_done' => 0, 'cells' => $empty(), 'stuck' => []];
                            $per[$id]['picks']++;
                            $per[$id]['all_done'] += $path['done'] >= $path['total'] ? 1 : 0;
                            $total['picks']++;

                            foreach ([...$path['intro'], ...$path['shared'], ...$path['special']] as $leg) {
                                $key = (string) $leg['key'];

                                if (! in_array($key, self::STEPS, true)) {
                                    continue;
                                }

                                $done = ($leg['state'] ?? '') === 'done' ? 1 : 0;
                                $per[$id]['cells'][$key]['of']++;
                                $per[$id]['cells'][$key]['done'] += $done;
                                $total['cells'][$key]['of']++;
                                $total['cells'][$key]['done'] += $done;
                            }

                            $current = $path['current'];

                            if ($current !== null) {
                                $per[$id]['stuck'][$current] = ($per[$id]['stuck'][$current] ?? 0) + 1;
                                $total['stuck'][$current] = ($total['stuck'][$current] ?? 0) + 1;
                            }
                        }
                    }
                });

            $names = Scholarship::query()->whereIn('id', array_keys($per))->get(['id', 'scholarship_name', 'level'])->keyBy('id');
            $rows = [];

            foreach ($per as $id => $data) {
                $scholarship = $names->get($id);

                if ($scholarship === null) {
                    continue;
                }

                arsort($data['stuck']);
                $stuck = array_key_first($data['stuck']);
                $rows[] = [
                    'id' => (int) $id,
                    'name' => (string) $scholarship->scholarship_name,
                    'level' => $scholarship->level->getLabel(),
                    'picks' => $data['picks'],
                    'all_done' => $data['all_done'],
                    'cells' => $data['cells'],
                    'stuck' => $stuck === null ? null : (string) $stuck,
                    'stuck_count' => $stuck === null ? 0 : $data['stuck'][$stuck],
                ];
            }

            usort($rows, fn (array $a, array $b): int => [$b['picks'], $a['name']] <=> [$a['picks'], $b['name']]);
            arsort($total['stuck']);

            return [
                'steps' => array_map(fn (string $key): array => ['key' => $key, 'title' => (string) config("journey.path.{$key}.title", $key)], self::STEPS),
                'total' => $total,
                'rows' => $rows,
            ];
        });
    }

    /**
     * {@inheritDoc}
     */
    public function profiles(): array
    {
        return Cache::remember('dashboard:insights:profiles', self::CACHE_SECONDS, function (): array {
            $clusters = Cluster::query()->pluck('label', 'id')->all();
            $buyers = array_flip(Order::query()->where('status', OrderStatus::Paid)->distinct()->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->all());
            $dimensions = [
                'level' => 'Jenjang sekarang', 'desired_level' => 'Mau lanjut ke', 'desired_location' => 'Tujuan kuliah',
                'cluster' => 'Bidang', 'age' => 'Usia', 'gpa' => 'IPK', 'semester' => 'Semester', 'sktm' => 'SKTM', 'source' => 'Datang dari',
            ];
            $counts = array_fill_keys(array_keys($dimensions), []);
            $personas = [];
            $mentees = 0;
            $profiled = 0;

            foreach ($this->mentees()->toBase()->select(['id', 'level', 'desired_level', 'desired_location', 'cluster_id', 'age', 'gpa', 'current_semester', 'has_sktm', 'acquisition_source', 'profile_completed_at'])->lazyById(2000) as $row) {
                $mentees++;
                $values = [
                    'level' => EducationLevel::tryFrom((string) $row->level)?->getLabel(),
                    'desired_level' => EducationLevel::tryFrom((string) $row->desired_level)?->getLabel(),
                    'desired_location' => LocationScope::tryFrom((string) $row->desired_location)?->getLabel(),
                    'cluster' => $row->cluster_id !== null ? ($clusters[(int) $row->cluster_id] ?? null) : null,
                    'age' => $this->ageBand($row->age !== null ? (int) $row->age : null),
                    'gpa' => $this->gpaBand($row->gpa !== null && $row->gpa !== '' ? (float) $row->gpa : null),
                    'semester' => $this->semesterBand($row->current_semester !== null ? (int) $row->current_semester : null),
                    'sktm' => $row->has_sktm === null ? null : ((bool) $row->has_sktm ? 'Punya SKTM' : 'Tanpa SKTM'),
                    'source' => $row->acquisition_source !== null && $row->acquisition_source !== '' ? (string) $row->acquisition_source : null,
                ];

                foreach ($values as $key => $value) {
                    $label = $value ?? 'Belum diisi';
                    $counts[$key][$label] = ($counts[$key][$label] ?? 0) + 1;
                }

                if ($row->profile_completed_at === null) {
                    continue;
                }

                $profiled++;
                $persona = sprintf('%s → %s · %s · %s', $values['level'] ?? '?', $values['desired_level'] ?? '?', $values['desired_location'] ?? '?', $values['cluster'] ?? '?');
                $personas[$persona] ??= ['count' => 0, 'buyers' => 0];
                $personas[$persona]['count']++;
                $personas[$persona]['buyers'] += isset($buyers[(int) $row->id]) ? 1 : 0;
            }

            uasort($personas, fn (array $a, array $b): int => $b['count'] <=> $a['count']);
            $persona_rows = [];

            foreach (array_slice($personas, 0, 6, true) as $label => $data) {
                $persona_rows[] = [
                    'label' => (string) $label,
                    'count' => $data['count'],
                    'pct' => $profiled > 0 ? (int) round($data['count'] / $profiled * 100) : 0,
                    'buyers_pct' => (int) round($data['buyers'] / max(1, $data['count']) * 100),
                ];
            }

            $groups = [];
            $typical = [];

            foreach ($dimensions as $key => $title) {
                arsort($counts[$key]);
                $rows = [];

                foreach ($counts[$key] as $label => $count) {
                    $rows[] = ['label' => (string) $label, 'count' => $count, 'pct' => $mentees > 0 ? (int) round($count / $mentees * 100) : 0];
                }

                $groups[] = ['key' => $key, 'title' => $title, 'rows' => $rows];
                $answered = array_values(array_filter($rows, fn (array $row): bool => $row['label'] !== 'Belum diisi'));
                $answered_total = array_sum(array_column($answered, 'count'));

                if ($answered !== []) {
                    $typical[] = ['label' => $title, 'value' => $answered[0]['label'], 'pct' => (int) round($answered[0]['count'] / max(1, $answered_total) * 100)];
                }
            }

            return [
                'mentees' => $mentees,
                'profiled' => $profiled,
                'profiled_pct' => $mentees > 0 ? (int) round($profiled / $mentees * 100) : 0,
                'typical' => $typical,
                'personas' => $persona_rows,
                'groups' => $groups,
            ];
        });
    }

    /**
     * Age as a band, or null when not answered.
     */
    private function ageBand(?int $age): ?string
    {
        return match (true) {
            $age === null || $age <= 0 => null,
            $age <= 17 => '≤ 17 tahun',
            $age <= 20 => '18-20 tahun',
            $age <= 23 => '21-23 tahun',
            $age <= 26 => '24-26 tahun',
            default => '27+ tahun',
        };
    }

    /**
     * GPA as a band, or null when not answered.
     */
    private function gpaBand(?float $gpa): ?string
    {
        return match (true) {
            $gpa === null || $gpa <= 0 => null,
            $gpa < 3.0 => '< 3,00',
            $gpa < 3.25 => '3,00-3,24',
            $gpa < 3.5 => '3,25-3,49',
            $gpa < 3.75 => '3,50-3,74',
            default => '3,75-4,00',
        };
    }

    /**
     * College semester as a band, or null when not in college / not answered.
     */
    private function semesterBand(?int $semester): ?string
    {
        return match (true) {
            $semester === null || $semester <= 0 => null,
            $semester <= 2 => 'Semester 1-2',
            $semester <= 4 => 'Semester 3-4',
            $semester <= 6 => 'Semester 5-6',
            $semester <= 8 => 'Semester 7-8',
            default => 'Semester 9+',
        };
    }

    /**
     * Users without an admin role.
     *
     * @return Builder<User>
     */
    private function mentees(): Builder
    {
        return User::query()->whereDoesntHave('roles', fn (Builder $query) => $query->whereIn('name', AdminRole::values()));
    }
}
