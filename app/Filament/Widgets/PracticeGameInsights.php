<?php

namespace App\Filament\Widgets;

use App\Contracts\LeaderboardServiceInterface;
use App\Contracts\TryoutScoringServiceInterface;
use App\Enums\TryoutAttemptStatus;
use App\Filament\Resources\Users\UserResource;
use App\Models\GameScore;
use App\Models\PageView;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

/**
 * "Latihan & Game" (revisi 2026-12-10, Farhan): how mentees use the practice and games. Interest per Try Out, Tes IQ
 * and game (visitors, visits, time), who plays (level of the players), the latest Try Out scores with names, the
 * leaderboards with full names (including the admin-only "longest on the site") and the Arena/arcade boards.
 * Super Admin and admins who may list mentees only.
 */
class PracticeGameInsights extends Widget
{
    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * Pages counted as practice or game (route name => label).
     *
     * @var array<string, string>
     */
    private const array PAGES = [
        'practice.index' => 'Halaman Latihan',
        'tryout.index' => 'Daftar Try Out',
        'tryout.runner' => 'Mengerjakan Try Out',
        'tryout.result' => 'Hasil Try Out',
        'tryout.review' => 'Pembahasan Try Out',
        'iq.index' => 'Tes IQ',
        'iq.runner' => 'Mengerjakan Tes IQ',
        'game.index' => 'Game: Benar atau Mitos / Kuis',
        'game.arena' => 'Skular Arena',
        'game.bird' => 'Skular Bird',
        'game.run' => 'Skular Run',
        'game.zombie' => 'Skular vs Zombie',
    ];

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.practice-game-insights';

    /**
     * Only admins who may list mentees see behaviour data.
     */
    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $days = 30;
        $leaderboards = app(LeaderboardServiceInterface::class);

        return [
            'days' => $days,
            ...Cache::remember('admin:practice-game:'.$days, 300, fn (): array => [
                'pages' => $this->interest($days),
                'players' => $this->players($days),
                'scores' => $this->latestScores(),
                'arcade' => $this->arcadeBests($days),
            ]),
            'boards' => collect([...LeaderboardServiceInterface::CATEGORIES, ...LeaderboardServiceInterface::ADMIN_CATEGORIES])
                ->mapWithKeys(fn (string $key): array => [$key => [...$leaderboards->meta($key), ...$leaderboards->board($key, null, 10, admin: true)]])
                ->all(),
            'arena' => $leaderboards->arenaBoard(null, 10),
        ];
    }

    /**
     * Visitors, visits and total time per practice/game page.
     *
     * @return list<array{label: string, mentees: int, visits: int, minutes: int}>
     */
    private function interest(int $days): array
    {
        $rows = PageView::query()->toBase()
            ->whereIn('route_name', array_keys(self::PAGES))
            ->whereNotNull('user_id')
            ->where('viewed_at', '>=', now()->subDays($days))
            ->selectRaw('route_name, COUNT(DISTINCT user_id) as mentees, COUNT(*) as visits, SUM(COALESCE(duration_seconds, 0)) as seconds')
            ->groupBy('route_name')
            ->get()
            ->keyBy('route_name');

        return array_values(collect(self::PAGES)
            ->map(fn (string $label, string $route): array => [
                'label' => $label,
                'mentees' => (int) ($rows->get($route)->mentees ?? 0),
                'visits' => (int) ($rows->get($route)->visits ?? 0),
                'minutes' => intdiv((int) ($rows->get($route)->seconds ?? 0), 60),
            ])
            ->sortByDesc('mentees')
            ->all());
    }

    /**
     * Who plays: the current level of mentees who opened a practice or game page.
     *
     * @return list<array{label: string, total: int}>
     */
    private function players(int $days): array
    {
        $ids = PageView::query()
            ->whereIn('route_name', array_keys(self::PAGES))
            ->whereNotNull('user_id')
            ->where('viewed_at', '>=', now()->subDays($days))
            ->distinct()
            ->pluck('user_id');

        return array_values(User::query()->whereKey($ids)->get(['id', 'level'])
            ->countBy(fn (User $user): string => $user->level->value ?? 'Belum profiling')
            ->sortDesc()
            ->map(fn (int $total, string $label): array => ['label' => $label, 'total' => $total])
            ->all());
    }

    /**
     * The 15 latest finished Try Outs with the mentee name and score (admin only).
     *
     * @return list<array{name: string, tryout: string, score: string, at: string}>
     */
    private function latestScores(): array
    {
        $scoring = app(TryoutScoringServiceInterface::class);

        return array_values(TryoutAttempt::query()
            ->with(['user:id,name', 'tryout:id,title,exam_type', 'sections:id,tryout_attempt_id,band'])
            ->where('status', TryoutAttemptStatus::Completed->value)
            ->whereNotNull('overall_band')
            ->latest('completed_at')
            ->limit(15)
            ->get()
            ->map(function (TryoutAttempt $attempt) use ($scoring): array {
                $tryout = $attempt->tryout;
                $bands = $attempt->sections->pluck('band')->filter(fn (mixed $band): bool => $band !== null)->map(fn (mixed $band): float => (float) $band)->all();

                return [
                    'name' => (string) ($attempt->user->name ?? '-'),
                    'tryout' => (string) $tryout->title,
                    'score' => $scoring->strategyFor($tryout->exam_type)->overallDisplay((float) $attempt->overall_band, $bands),
                    'at' => (string) $attempt->completed_at?->timezone('Asia/Jakarta')->format('d M H:i'),
                ];
            })
            ->all());
    }

    /**
     * Best arcade score and players per game in the period.
     *
     * @return list<array{game: string, players: int, best: int, runs: int}>
     */
    private function arcadeBests(int $days): array
    {
        return array_values(GameScore::query()->toBase()
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('game_slug, COUNT(DISTINCT user_id) as players, MAX(score) as best, COUNT(*) as runs')
            ->groupBy('game_slug')
            ->get()
            ->map(fn (object $row): array => ['game' => (string) $row->game_slug, 'players' => (int) $row->players, 'best' => (int) $row->best, 'runs' => (int) $row->runs])
            ->all());
    }
}
