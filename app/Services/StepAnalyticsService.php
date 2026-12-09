<?php

namespace App\Services;

use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\StepAnalyticsServiceInterface;
use App\Models\ScholarshipStepSnapshot;
use App\Models\StepDailySnapshot;
use App\Models\StepEvent;
use App\Models\StepFeedback;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Daftar step measurement (P1 2026-12-08, objektif 3): step events from the mentee's actions, the nightly completion
 * snapshot built from JourneyService::paths() (the same path the mentee sees), and the "langkah terburuk" ranking that
 * the Aqilah dashboard and the weekly copy revision start from.
 */
class StepAnalyticsService implements StepAnalyticsServiceInterface
{
    /**
     * Create the service.
     */
    public function __construct(
        private readonly JourneyServiceInterface $journey,
        private readonly ScholarshipApplicationServiceInterface $applications,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function record(User $user, ?int $application_id, string $step_key, string $event): bool
    {
        if (! in_array($event, self::EVENTS, true) || ! in_array($step_key, $this->stepKeys(), true)) {
            return false;
        }

        if ($application_id !== null && ! $user->scholarshipApplications()->whereKey($application_id)->exists()) {
            return false;
        }

        $recent = StepEvent::query()
            ->where('user_id', $user->id)
            ->where('scholarship_application_id', $application_id)
            ->where('step_key', $step_key)
            ->where('event', $event)
            ->where('created_at', '>=', now()->subMinutes(max(1, (int) config('journey.analytics.dedupe_minutes', 30))))
            ->exists();

        if ($recent) {
            return false;
        }

        StepEvent::query()->create([
            'user_id' => $user->id,
            'scholarship_application_id' => $application_id,
            'step_key' => $step_key,
            'event' => $event,
            'created_at' => now(),
        ]);

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function snapshot(CarbonInterface $date): int
    {
        $stuck_days = max(1, (int) config('journey.analytics.stuck_days', 7));
        $stuck_before = now()->subDays($stuck_days);

        /** @var array<string, array{on_path: int, done: int, current: int, stuck: int}> $counts */
        $counts = [];
        /** @var array<int, array<string, array{on_path: int, done: int, current: int}>> $per_scholarship */
        $per_scholarship = [];

        User::query()->whereHas('scholarshipApplications')->chunkById(100, function ($users) use (&$counts, &$per_scholarship, $stuck_before): void {
            foreach ($users as $user) {
                $queue = $this->applications->orderedApplications($user);

                if ($queue->isEmpty()) {
                    continue;
                }

                $paths = $this->journey->paths($user, $this->journey->snapshot($user, $queue), $queue);
                $first_opens = StepEvent::query()
                    ->where('user_id', $user->id)
                    ->where('event', 'open')
                    ->selectRaw('scholarship_application_id, step_key, MIN(created_at) as first_at')
                    ->groupBy('scholarship_application_id', 'step_key')
                    ->toBase()
                    ->get()
                    ->mapWithKeys(fn ($row): array => [$row->scholarship_application_id.':'.$row->step_key => (string) $row->first_at]);

                foreach ($queue as $application) {
                    $path = $paths[$application->id] ?? null;

                    if ($path === null) {
                        continue;
                    }

                    $scholarship_id = (int) $application->scholarship_id;
                    $per_scholarship[$scholarship_id]['_all'] ??= ['on_path' => 0, 'done' => 0, 'current' => 0];
                    $per_scholarship[$scholarship_id]['_all']['on_path']++;
                    $per_scholarship[$scholarship_id]['_all']['done'] += (int) $path['done'] >= (int) $path['total'] ? 1 : 0;

                    foreach ([...$path['intro'], ...$path['shared'], ...$path['special']] as $leg) {
                        $key = (string) $leg['key'];
                        $state = (string) $leg['state'];
                        $counts[$key] ??= ['on_path' => 0, 'done' => 0, 'current' => 0, 'stuck' => 0];
                        $counts[$key]['on_path']++;
                        $counts[$key]['done'] += $state === 'done' ? 1 : 0;
                        $per_scholarship[$scholarship_id][$key] ??= ['on_path' => 0, 'done' => 0, 'current' => 0];
                        $per_scholarship[$scholarship_id][$key]['on_path']++;
                        $per_scholarship[$scholarship_id][$key]['done'] += $state === 'done' ? 1 : 0;
                        $per_scholarship[$scholarship_id][$key]['current'] += $state === 'current' ? 1 : 0;

                        if ($state !== 'current') {
                            continue;
                        }

                        $counts[$key]['current']++;
                        $first_open = $first_opens->get($application->id.':'.$key);
                        $waiting_since = $first_open !== null ? CarbonImmutable::parse($first_open) : $application->created_at;

                        if ($waiting_since !== null && $waiting_since->lessThan($stuck_before)) {
                            $counts[$key]['stuck']++;
                        }
                    }
                }
            }
        });

        $week_ago = now()->subDays(7);
        $opened = StepEvent::query()->where('event', 'open')->where('created_at', '>=', $week_ago)
            ->selectRaw('step_key, COUNT(DISTINCT user_id) as total')->groupBy('step_key')->pluck('total', 'step_key');
        $confused = StepFeedback::query()->where('verdict', 'confused')->where('updated_at', '>=', $week_ago)
            ->selectRaw('step_key, COUNT(*) as total')->groupBy('step_key')->pluck('total', 'step_key');

        $day = CarbonImmutable::parse($date->format('Y-m-d'))->toDateString();
        DB::transaction(function () use ($day, $counts, $per_scholarship, $opened, $confused): void {
            StepDailySnapshot::query()->whereDate('date', $day)->delete();
            ScholarshipStepSnapshot::query()->whereDate('date', $day)->delete();

            foreach ($per_scholarship as $scholarship_id => $steps) {
                foreach ($steps as $key => $row) {
                    ScholarshipStepSnapshot::query()->create(['date' => $day, 'scholarship_id' => $scholarship_id, 'step_key' => $key, ...$row]);
                }
            }

            foreach ($counts as $key => $row) {
                StepDailySnapshot::query()->create([
                    'date' => $day,
                    'step_key' => $key,
                    ...$row,
                    'opened' => (int) ($opened[$key] ?? 0),
                    'confused' => (int) ($confused[$key] ?? 0),
                ]);
            }
        });

        return count($counts);
    }

    /**
     * {@inheritDoc}
     */
    public function worstSteps(int $limit = 5): array
    {
        $latest = StepDailySnapshot::query()->max('date');

        if ($latest === null) {
            return [];
        }

        $min_on_path = max(1, (int) config('journey.analytics.min_on_path', 3));

        return StepDailySnapshot::query()
            ->whereDate('date', CarbonImmutable::parse((string) $latest)->toDateString())
            ->where('on_path', '>=', $min_on_path)
            ->get()
            ->map(function (StepDailySnapshot $row): array {
                $done_percent = (int) round($row->done / max(1, $row->on_path) * 100);
                $stuck_percent = (int) round($row->stuck / max(1, $row->on_path) * 100);
                $confused_percent = (int) round($row->confused / max(1, $row->on_path) * 100);

                return [
                    'key' => $row->step_key,
                    'title' => (string) config("journey.path.{$row->step_key}.title", $row->step_key),
                    'on_path' => $row->on_path,
                    'done' => $row->done,
                    'done_percent' => $done_percent,
                    'stuck' => $row->stuck,
                    'confused' => $row->confused,
                    'opened' => $row->opened,
                    // Higher = fix first: unfinished share, plus stuck and confused weighted double.
                    'score' => (100 - $done_percent) + 2 * $stuck_percent + 2 * $confused_percent,
                ];
            })
            ->sortByDesc('score')
            ->take(max(1, $limit))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    public function trend(int $days = 14): array
    {
        $since = now()->subDays(max(1, $days))->toDateString();
        $trend = [];

        foreach (StepDailySnapshot::query()->whereDate('date', '>=', $since)->orderBy('date')->get() as $row) {
            $trend[$row->date->toDateString()][$row->step_key] = (int) round($row->done / max(1, $row->on_path) * 100);
        }

        return $trend;
    }

    /**
     * {@inheritDoc}
     */
    public function scholarshipCompletion(int $limit = 30): array
    {
        $latest = ScholarshipStepSnapshot::query()->max('date');

        if ($latest === null) {
            return ['date' => null, 'rows' => []];
        }

        $day = CarbonImmutable::parse((string) $latest)->toDateString();
        $rows = ScholarshipStepSnapshot::query()
            ->whereDate('date', $day)
            ->with('scholarship:id,scholarship_name,level')
            ->get()
            ->groupBy('scholarship_id');
        $order = array_flip(array_keys((array) config('journey.path', [])));

        $result = [];

        foreach ($rows as $scholarship_id => $steps) {
            $all = $steps->firstWhere('step_key', '_all');
            $chosen = (int) ($all?->on_path ?? 0);

            if ($chosen === 0) {
                continue;
            }

            $legs = $steps
                ->reject(fn (ScholarshipStepSnapshot $row): bool => $row->step_key === '_all')
                ->sortBy(fn (ScholarshipStepSnapshot $row): int => $order[$row->step_key] ?? 999)
                ->map(fn (ScholarshipStepSnapshot $row): array => [
                    'key' => $row->step_key,
                    'title' => (string) config("journey.path.{$row->step_key}.title", $row->step_key),
                    'on_path' => $row->on_path,
                    'done' => $row->done,
                    'current' => $row->current,
                    'done_percent' => (int) round($row->done / max(1, $row->on_path) * 100),
                ])
                ->values()
                ->all();
            $scholarship = $steps->first()?->scholarship;

            $result[] = [
                'id' => (int) $scholarship_id,
                'name' => (string) ($scholarship?->scholarship_name ?? '#'.$scholarship_id),
                'level' => (string) ($scholarship?->level->value ?? ''),
                'chosen' => $chosen,
                'finished' => (int) ($all?->done ?? 0),
                'finished_percent' => (int) round((int) ($all?->done ?? 0) / max(1, $chosen) * 100),
                'steps' => $legs,
            ];
        }

        usort($result, fn (array $a, array $b): int => $b['chosen'] <=> $a['chosen'] ?: strcmp($a['name'], $b['name']));

        return ['date' => $day, 'rows' => array_slice($result, 0, max(1, $limit))];
    }

    /**
     * Step keys that may be recorded: every Daftar path key plus "info" (scholarship detail page).
     *
     * @return array<int, string>
     */
    private function stepKeys(): array
    {
        return [...array_keys((array) config('journey.path', [])), 'info'];
    }
}
