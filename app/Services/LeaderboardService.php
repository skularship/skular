<?php

namespace App\Services;

use App\Contracts\LeaderboardServiceInterface;
use App\Contracts\TryoutScoringServiceInterface;
use App\Enums\AdminRole;
use App\Enums\TryoutAttemptStatus;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use App\Models\XpEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Papan peringkat (revisi 2026-12-10, Farhan). Every board is one grouped query (user_id, total) ranked by total;
 * the top rows are cached for CACHE_SECONDS and the viewer's own position is one count on the same query.
 * Team accounts (any admin role) never rank; a mentee who hid their name shows as "Pejuang anonim".
 */
class LeaderboardService implements LeaderboardServiceInterface
{
    /**
     * How long a board stays cached.
     */
    private const int CACHE_SECONDS = 300;

    /**
     * Steps of a scholarship that count as done for the "Langkah" board.
     *
     * @var list<string>
     */
    private const array STEP_COLUMNS = ['requirements_read_at', 'documents_confirmed_at', 'essay_canvas_done_at', 'exported_at', 'submitted_at', 'result_reported_at'];

    public function __construct(private readonly TryoutScoringServiceInterface $scoring) {}

    /**
     * {@inheritDoc}
     */
    public function board(string $category, ?User $viewer = null, int $limit = 10, bool $admin = false): array
    {
        $allowed = $admin ? [...self::CATEGORIES, ...self::ADMIN_CATEGORIES] : self::CATEGORIES;

        if (! in_array($category, $allowed, true)) {
            return ['rows' => [], 'me' => null];
        }

        $query = fn (): QueryBuilder => $this->totals($category);

        return $this->ranked('leaderboard:'.$category, $query, $viewer, $limit, $admin, fn (int $total): string => $this->format($category, $total));
    }

    /**
     * {@inheritDoc}
     */
    public function tryoutBoard(Tryout $tryout, ?User $viewer = null, bool $show_me = false, int $limit = 10): array
    {
        // Bands are decimals (6,5); ranked as tenths so every board works on whole numbers.
        $query = fn (): QueryBuilder => TryoutAttempt::query()
            ->toBase()
            ->where('tryout_id', $tryout->id)
            ->where('status', TryoutAttemptStatus::Completed->value)
            ->whereNotNull('overall_band')
            ->selectRaw('user_id, MAX(ROUND(overall_band * 10)) as total')
            ->groupBy('user_id');

        $strategy = $this->scoring->strategyFor($tryout->exam_type);
        $label = function (int $total, ?int $user_id = null) use ($tryout, $strategy): string {
            $sections = $user_id === null ? [] : TryoutAttempt::query()
                ->where('tryout_id', $tryout->id)
                ->where('user_id', $user_id)
                ->where('status', TryoutAttemptStatus::Completed->value)
                ->orderByDesc('overall_band')
                ->first()?->sections()->whereNotNull('band')->pluck('band')->map(fn (mixed $band): float => (float) $band)->all() ?? [];

            return $strategy->overallDisplay($total / 10, $sections);
        };

        $board = $this->ranked('leaderboard:tryout:'.$tryout->id, $query, $viewer, $limit, false, $label);

        // Without access to results (aturan 5) the mentee's own score never shows, not even as a Top 10 row.
        if (! $show_me) {
            $board['me'] = null;
            $board['rows'] = array_map(fn (array $row): array => $row['is_me'] ? [...$row, 'value' => 0, 'label' => __('Terkunci')] : $row, $board['rows']);
        }

        return $board;
    }

    /**
     * {@inheritDoc}
     */
    public function arenaBoard(?User $viewer = null, int $limit = 10): array
    {
        $week = CarbonImmutable::now()->startOfWeek();
        $query = fn (): QueryBuilder => XpEvent::query()
            ->toBase()
            ->where('source', 'like', 'arena:%')
            ->where('created_at', '>=', $week)
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id');

        return $this->ranked('leaderboard:arena:'.$week->format('oW'), $query, $viewer, $limit, false, fn (int $total): string => __(':n battle', ['n' => $total]));
    }

    /**
     * {@inheritDoc}
     */
    public function meta(string $category): array
    {
        return match ($category) {
            'login_days' => ['title' => __('Paling rajin'), 'unit' => __('hari aktif'), 'icon' => 'calendar-days'],
            'diamond' => ['title' => __('Orang Paling Have'), 'unit' => __('Diamond'), 'icon' => 'diamond'],
            'time_on_site' => ['title' => __('Paling lama di Skular'), 'unit' => __('waktu'), 'icon' => 'clock'],
            default => ['title' => __('Paling banyak langkah'), 'unit' => __('langkah'), 'icon' => 'flag'],
        };
    }

    /**
     * The (user_id, total) query of a category.
     */
    private function totals(string $category): QueryBuilder
    {
        return match ($category) {
            'login_days' => PageView::query()->toBase()
                ->whereNotNull('user_id')
                ->selectRaw('user_id, COUNT(DISTINCT DATE(viewed_at)) as total')
                ->groupBy('user_id'),
            'time_on_site' => PageView::query()->toBase()
                ->whereNotNull('user_id')
                ->selectRaw('user_id, SUM(COALESCE(duration_seconds, 0)) as total')
                ->groupBy('user_id'),
            'diamond' => User::query()->toBase()
                ->where('coin_balance', '>', 0)
                ->selectRaw('id as user_id, coin_balance as total'),
            default => ScholarshipApplication::query()->toBase()
                ->selectRaw('user_id, SUM('.implode(' + ', array_map(fn (string $column): string => "(CASE WHEN {$column} IS NOT NULL THEN 1 ELSE 0 END)", self::STEP_COLUMNS)).') as total')
                ->groupBy('user_id'),
        };
    }

    /**
     * Rank a (user_id, total) query: cached top rows plus the viewer's own position.
     *
     * @param  callable(): QueryBuilder  $query
     * @param  callable(int, int|null): string  $label
     * @return array{rows: list<array{rank: int, name: string, value: int, label: string, is_me: bool}>, me: array{rank: int, value: int, label: string}|null}
     */
    private function ranked(string $key, callable $query, ?User $viewer, int $limit, bool $admin, callable $label): array
    {
        $team = $this->teamIds();
        $eligible = function () use ($query, $team): QueryBuilder {
            $base = $query();

            return DB::query()->fromSub($base, 'board')
                ->where('total', '>', 0)
                ->when($team !== [], fn (QueryBuilder $q): QueryBuilder => $q->whereNotIn('user_id', $team));
        };

        /** @var list<array{user_id: int, total: int, label: string}> $top */
        $top = Cache::remember($key.':'.$limit, self::CACHE_SECONDS, function () use ($eligible, $limit, $label): array {
            return $eligible()
                ->orderByDesc('total')
                ->orderBy('user_id')
                ->limit($limit)
                ->get()
                ->map(fn (object $row): array => [
                    'user_id' => (int) $row->user_id,
                    'total' => (int) $row->total,
                    'label' => $label((int) $row->total, (int) $row->user_id),
                ])
                ->all();
        });

        $people = User::query()->whereKey(array_column($top, 'user_id'))->get(['id', 'name', 'leaderboard_visible'])->keyBy('id');
        $rows = [];
        $rank = 0;
        $previous = null;

        foreach ($top as $index => $row) {
            // Equal totals share a rank (1, 2, 2, 4).
            $rank = $row['total'] === $previous ? $rank : $index + 1;
            $previous = $row['total'];
            $person = $people->get($row['user_id']);
            $rows[] = [
                'rank' => $rank,
                'name' => $this->displayName($person, $admin, $viewer?->id === $row['user_id']),
                'value' => $row['total'],
                'label' => $row['label'],
                'is_me' => $viewer !== null && $viewer->id === $row['user_id'],
            ];
        }

        $me = null;

        if ($viewer !== null && ! in_array($viewer->id, $team, true)) {
            $mine = (int) ($eligible()->where('user_id', $viewer->id)->value('total') ?? 0);

            if ($mine > 0) {
                $me = [
                    'rank' => $eligible()->where('total', '>', $mine)->count() + 1,
                    'value' => $mine,
                    'label' => $label($mine, $viewer->id),
                ];
            }
        }

        return ['rows' => $rows, 'me' => $me];
    }

    /**
     * Ids of team accounts (any admin role), which never rank.
     *
     * @return list<int>
     */
    private function teamIds(): array
    {
        return array_values(Cache::remember('leaderboard:team', self::CACHE_SECONDS, fn (): array => User::query()
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->whereIn('name', AdminRole::values()))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all()));
    }

    /**
     * A short public name ("Farhan A."), "Pejuang anonim" when hidden; the team dashboard sees the full name.
     */
    private function displayName(?User $person, bool $admin, bool $is_me): string
    {
        $name = trim((string) ($person->name ?? ''));

        if ($admin) {
            return $name !== '' ? $name : __('Tanpa nama');
        }

        if ($person === null || ($person->leaderboard_visible === false && ! $is_me) || $name === '') {
            return __('Pejuang anonim');
        }

        $parts = preg_split('/\s+/u', $name) ?: [$name];
        $first = Str::limit((string) $parts[0], 14, '');
        $initial = isset($parts[1]) ? ' '.mb_strtoupper(mb_substr((string) $parts[1], 0, 1)).'.' : '';

        return $first.$initial;
    }

    /**
     * How a total reads in a category.
     */
    private function format(string $category, int $total): string
    {
        return match ($category) {
            'login_days' => __(':n hari', ['n' => $total]),
            'diamond' => number_format($total, 0, ',', '.'),
            'time_on_site' => $total >= 3600
                ? __(':h jam :m mnt', ['h' => intdiv($total, 3600), 'm' => intdiv($total % 3600, 60)])
                : __(':m mnt', ['m' => max(1, intdiv($total, 60))]),
            default => __(':n langkah', ['n' => $total]),
        };
    }
}
