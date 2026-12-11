<?php

namespace App\Services;

use App\Contracts\ArcadeServiceInterface;
use App\Contracts\CoinServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\GameServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Models\GameInventory;
use App\Models\GameScore;
use App\Models\User;
use App\Models\XpEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Shared server-side economy, inventory, weekly leaderboard, and micro-learning question provider
 * for all Skular Arcade games (Skular Bird, Skular Run, Skular vs Zombie).
 */
class ArcadeService implements ArcadeServiceInterface
{
    public function __construct(
        private readonly CoinServiceInterface $coins,
        private readonly XpServiceInterface $xp,
        private readonly GameServiceInterface $gameService,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function exists(string $game): bool
    {
        $games = (array) config('arcade.games', []);

        return isset($games[$game]) && is_array($games[$game]);
    }

    /**
     * {@inheritDoc}
     */
    public function state(User $user, string $game): array
    {
        $config = $this->gameConfig($game);
        $items = $this->catalogFor($config);
        $default_char = (string) ($config['default_character'] ?? '');

        $rows = GameInventory::query()
            ->where('user_id', $user->id)
            ->where('game_slug', $game)
            ->get()
            ->keyBy('item_key');

        $equipped = $default_char;
        foreach ($rows as $row) {
            if ($row->equipped && isset($items[$row->item_key]) && ($items[$row->item_key]['type'] ?? '') === 'character') {
                $equipped = $row->item_key;
                break;
            }
        }

        $inventory = [];
        foreach ($items as $key => $meta) {
            /** @var GameInventory|null $row */
            $row = $rows->get($key);
            $type = (string) ($meta['type'] ?? '');
            $is_free_char = $type === 'character' && ((int) ($meta['price'] ?? 0)) === 0;

            $owned = $row instanceof GameInventory || $is_free_char;
            $level = $type === 'upgrade' ? ($row instanceof GameInventory ? $row->level : 0) : ($owned ? 1 : 0);
            $qty = $type === 'booster' ? ($row instanceof GameInventory ? $row->quantity : 0) : 0;
            $next_price = $this->nextPrice($meta, $level);

            $inventory[$key] = [
                'key' => $key,
                'type' => $type,
                'name' => (string) ($meta['name'] ?? $key),
                'desc' => (string) ($meta['desc'] ?? ''),
                'perk' => (string) ($meta['perk'] ?? ''),
                'owned' => $owned,
                'equipped' => $type === 'character' && $equipped === $key,
                'level' => $level,
                'max_level' => (int) ($meta['max_level'] ?? 1),
                'quantity' => $qty,
                'price' => $this->priceFor($user, $next_price),
            ];
        }

        $best_score = (int) GameScore::query()
            ->where('user_id', $user->id)
            ->where('game_slug', $game)
            ->max('score');

        return [
            'game' => $game,
            'title' => (string) ($config['title'] ?? $game),
            'diamonds' => $this->coins->balance($user),
            'xp' => $this->xp->total($user),
            'free_left' => max(0, (int) config('coins.arena.daily_free_coins', 60) - $this->coins->creditedToday($user, 'game_earn')),
            'revive_cost' => $this->priceFor($user, (int) config('arcade.revive_cost', 5)),
            'best_score' => $best_score,
            'equipped' => $equipped,
            'inventory' => $inventory,
            'leaderboard' => $this->weeklyLeaderboard($user, $game),
            'leaderboard_me' => $this->weeklyPosition($user, $game),
            'questions' => $this->questions(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function buy(User $user, string $game, string $item_key): array
    {
        $config = $this->gameConfig($game);

        // Special in-run item: instant Diamond revive.
        if ($item_key === 'revive') {
            $cost = $this->priceFor($user, (int) config('arcade.revive_cost', 5));
            $this->coins->debit($user, $cost, 'game_spend', null);

            return [
                ...$this->state($user, $game),
                'bought' => 'revive',
                'cost' => $cost,
            ];
        }

        $items = $this->catalogFor($config);

        if (! isset($items[$item_key])) {
            throw ValidationException::withMessages(['item' => __('Item game ini tidak ditemukan.')]);
        }

        $meta = $items[$item_key];
        $type = (string) ($meta['type'] ?? '');

        DB::transaction(function () use ($user, $game, $item_key, $meta, $type): void {
            /** @var GameInventory|null $existing */
            $existing = GameInventory::query()
                ->where('user_id', $user->id)
                ->where('game_slug', $game)
                ->where('item_key', $item_key)
                ->lockForUpdate()
                ->first();

            if ($type === 'character') {
                $price = (int) ($meta['price'] ?? 0);
                if ($existing instanceof GameInventory || $price <= 0) {
                    throw ValidationException::withMessages(['item' => __('Karakter ini sudah kamu miliki.')]);
                }

                $this->coins->debit($user, $this->priceFor($user, $price), 'game_spend', null);

                GameInventory::query()
                    ->where('user_id', $user->id)
                    ->where('game_slug', $game)
                    ->update(['equipped' => false]);

                GameInventory::query()->create([
                    'user_id' => $user->id,
                    'game_slug' => $game,
                    'item_key' => $item_key,
                    'level' => 1,
                    'quantity' => 1,
                    'equipped' => true,
                ]);

                return;
            }

            if ($type === 'upgrade') {
                $current_level = $existing instanceof GameInventory ? $existing->level : 0;
                $max_level = (int) ($meta['max_level'] ?? 5);

                if ($current_level >= $max_level) {
                    throw ValidationException::withMessages(['item' => __('Upgrade ini sudah level maksimal.')]);
                }

                $price = $this->nextPrice($meta, $current_level);
                $this->coins->debit($user, $this->priceFor($user, $price), 'game_spend', null);

                if ($existing instanceof GameInventory) {
                    $existing->update(['level' => $current_level + 1]);
                } else {
                    GameInventory::query()->create([
                        'user_id' => $user->id,
                        'game_slug' => $game,
                        'item_key' => $item_key,
                        'level' => 1,
                        'quantity' => 0,
                        'equipped' => false,
                    ]);
                }

                return;
            }

            if ($type === 'booster') {
                $price = (int) ($meta['price'] ?? 5);
                $this->coins->debit($user, $this->priceFor($user, $price), 'game_spend', null);

                if ($existing instanceof GameInventory) {
                    $existing->increment('quantity');
                } else {
                    GameInventory::query()->create([
                        'user_id' => $user->id,
                        'game_slug' => $game,
                        'item_key' => $item_key,
                        'level' => 1,
                        'quantity' => 1,
                        'equipped' => false,
                    ]);
                }
            }
        });

        return [
            ...$this->state($user, $game),
            'bought' => $item_key,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function equip(User $user, string $game, string $item_key): array
    {
        $config = $this->gameConfig($game);
        $items = $this->catalogFor($config);

        if (! isset($items[$item_key]) || ($items[$item_key]['type'] ?? '') !== 'character') {
            throw ValidationException::withMessages(['item' => __('Karakter tidak ditemukan.')]);
        }

        $is_free = ((int) ($items[$item_key]['price'] ?? 0)) === 0;

        DB::transaction(function () use ($user, $game, $item_key, $is_free): void {
            /** @var GameInventory|null $row */
            $row = GameInventory::query()
                ->where('user_id', $user->id)
                ->where('game_slug', $game)
                ->where('item_key', $item_key)
                ->first();

            if (! $row instanceof GameInventory && ! $is_free) {
                throw ValidationException::withMessages(['item' => __('Buka karakter ini dulu pakai Diamond ya.')]);
            }

            GameInventory::query()
                ->where('user_id', $user->id)
                ->where('game_slug', $game)
                ->update(['equipped' => false]);

            if ($row instanceof GameInventory) {
                $row->update(['equipped' => true]);
            } elseif ($is_free) {
                GameInventory::query()->create([
                    'user_id' => $user->id,
                    'game_slug' => $game,
                    'item_key' => $item_key,
                    'level' => 1,
                    'quantity' => 1,
                    'equipped' => true,
                ]);
            }
        });

        return $this->state($user, $game);
    }

    /**
     * {@inheritDoc}
     */
    public function consume(User $user, string $game, string $item_key): array
    {
        $config = $this->gameConfig($game);
        $items = $this->catalogFor($config);

        if (! isset($items[$item_key]) || ($items[$item_key]['type'] ?? '') !== 'booster') {
            throw ValidationException::withMessages(['item' => __('Booster tidak valid.')]);
        }

        $consumed = DB::transaction(function () use ($user, $game, $item_key): bool {
            /** @var GameInventory|null $row */
            $row = GameInventory::query()
                ->where('user_id', $user->id)
                ->where('game_slug', $game)
                ->where('item_key', $item_key)
                ->lockForUpdate()
                ->first();

            if (! $row instanceof GameInventory || $row->quantity <= 0) {
                return false;
            }

            $row->decrement('quantity');

            return true;
        });

        return [
            ...$this->state($user, $game),
            'consumed' => $consumed,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function finish(User $user, string $game, int $score, array $meta, string $run_id): array
    {
        $this->gameConfig($game);
        $clean_score = max(0, min($score, 9999999));
        $clean_run_id = Str::limit(preg_replace('/[^A-Za-z0-9\-_]/', '', $run_id) ?? '', 48, '');

        $previous_best = (int) GameScore::query()
            ->where('user_id', $user->id)
            ->where('game_slug', $game)
            ->max('score');

        if ($clean_score > 0) {
            GameScore::query()->create([
                'user_id' => $user->id,
                'game_slug' => $game,
                'score' => $clean_score,
                'meta' => $meta,
            ]);
        }

        // Daily-capped EXP reward across arcade runs.
        $xp_added = 0;
        if ($clean_run_id !== '' && $clean_score > 0) {
            $today_runs = XpEvent::query()
                ->where('user_id', $user->id)
                ->where('source', 'like', 'arcade:%')
                ->where('created_at', '>=', CarbonImmutable::now()->startOfDay())
                ->count();

            if ($today_runs < (int) config('arcade.xp_runs_per_day', 8)) {
                $xp_added = $this->xp->award(
                    $user,
                    'arcade:'.$game.':'.$clean_run_id,
                    (int) config('arcade.xp_per_run', 10),
                );
            }
        }

        // Small free Diamond reward for answering micro-learning quizzes / solid runs (daily capped).
        $quiz_correct = max(0, min((int) ($meta['quiz_correct'] ?? 0), 10));
        $diamond_reward = $quiz_correct * 2 + ($clean_score > $previous_best && $clean_score >= 10 ? 2 : 0);
        $diamonds_added = 0;

        if ($diamond_reward > 0) {
            $left = max(0, (int) config('coins.arena.daily_free_coins', 60) - $this->coins->creditedToday($user, 'game_earn'));
            $grant = min($diamond_reward, $left);
            if ($grant > 0) {
                $diamonds_added = $this->coins->credit($user, $grant, 'game_earn');
            }
        }

        return [
            ...$this->state($user, $game),
            'is_new_best' => $clean_score > $previous_best && $clean_score > 0,
            'xp_added' => $xp_added,
            'diamonds_added' => $diamonds_added,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function personalBests(User $user): array
    {
        return GameScore::query()
            ->where('user_id', $user->id)
            ->selectRaw('game_slug, MAX(score) as best')
            ->groupBy('game_slug')
            ->pluck('best', 'game_slug')
            ->map(fn ($value): int => (int) $value)
            ->all();
    }

    /**
     * Resolve and validate a game configuration array.
     *
     * @return array<string, mixed>
     */
    private function gameConfig(string $game): array
    {
        $games = (array) config('arcade.games', []);

        if (! isset($games[$game]) || ! is_array($games[$game])) {
            abort(404);
        }

        /** @var array<string, mixed> $config */
        $config = $games[$game];

        return $config;
    }

    /**
     * Extract typed catalog items from game config.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, array<string, mixed>>
     */
    private function catalogFor(array $config): array
    {
        /** @var array<string, array<string, mixed>> $items */
        $items = is_array($config['items'] ?? null) ? $config['items'] : [];

        return $items;
    }

    /**
     * Diamond this mentee pays (revisi 2026-12-06: Pro pays less, EntitlementService::diamondPrice()).
     */
    private function priceFor(User $user, int $base): int
    {
        return app(EntitlementServiceInterface::class)->diamondPrice($user, $base);
    }

    /**
     * Compute the Diamond cost for the next purchase/upgrade level.
     *
     * @param  array<string, mixed>  $meta
     */
    private function nextPrice(array $meta, int $current_level): int
    {
        if (($meta['type'] ?? '') === 'upgrade') {
            $base = (int) ($meta['base_price'] ?? 15);
            $step = (int) ($meta['step_price'] ?? 15);

            return $base + ($current_level * $step);
        }

        return (int) ($meta['price'] ?? 0);
    }

    /**
     * Weekly Top 10 leaderboard (best score per mentee since Monday) with friendly first-name display.
     *
     * @return list<array{rank: int, name: string, score: int, is_me: bool}>
     */
    private function weeklyLeaderboard(User $user, string $game): array
    {
        $week_start = CarbonImmutable::now()->startOfWeek();

        $rows = GameScore::query()
            ->where('game_slug', $game)
            ->where('created_at', '>=', $week_start)
            ->selectRaw('user_id, MAX(score) as best_score')
            ->groupBy('user_id')
            ->orderByDesc('best_score')
            ->limit(10)
            ->get();

        $user_ids = $rows->pluck('user_id')->all();
        $people = User::query()
            ->whereIn('id', $user_ids)
            ->get(['id', 'name', 'leaderboard_visible'])
            ->keyBy('id');

        $board = [];
        $rank = 1;
        foreach ($rows as $row) {
            $uid = (int) $row->user_id;
            $person = $people->get($uid);
            $raw_name = trim((string) ($person->name ?? 'Pejuang'));
            $first = Str::of($raw_name)->explode(' ')->first() ?: 'Pejuang';
            // Mentees who hide their name from leaderboards (Pengaturan) still rank, anonymously.
            $hidden = $person !== null && ! $person->leaderboard_visible && $uid !== $user->id;
            $board[] = [
                'rank' => $rank++,
                'name' => $hidden ? 'Pejuang anonim' : Str::limit($first, 14),
                'score' => (int) $row->getAttribute('best_score'),
                'is_me' => $uid === $user->id,
            ];
        }

        return $board;
    }

    /**
     * The mentee's own place on this week's board (best score since Monday), or null before their first run this week.
     *
     * @return array{rank: int, score: int}|null
     */
    private function weeklyPosition(User $user, string $game): ?array
    {
        $week_start = CarbonImmutable::now()->startOfWeek();
        $mine = GameScore::query()
            ->where('game_slug', $game)
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $week_start)
            ->max('score');

        if ($mine === null) {
            return null;
        }

        $ahead = DB::query()->fromSub(
            GameScore::query()
                ->toBase()
                ->where('game_slug', $game)
                ->where('created_at', '>=', $week_start)
                ->groupBy('user_id')
                ->havingRaw('MAX(score) > ?', [(int) $mine])
                ->select('user_id'),
            'ahead',
        )->count();

        return ['rank' => $ahead + 1, 'score' => (int) $mine];
    }

    /**
     * Build a shuffled batch of fast 2-choice micro-learning questions (config + scholarship statements).
     *
     * @return list<array{q: string, a: string, b: string, ans: string}>
     */
    private function questions(): array
    {
        /** @var list<array{q: string, a: string, b: string, ans: string}> $list */
        $list = (array) config('arcade.questions', []);

        // Mix in up to 8 short Benar/Mitos statements from the main Game bank so admin updates show up here too.
        $statements = $this->gameService->statements();
        shuffle($statements);

        foreach (array_slice($statements, 0, 8) as $st) {
            $text = trim($st['text']);
            if ($text !== '' && mb_strlen($text) <= 95) {
                $list[] = [
                    'q' => $text,
                    'a' => 'BENAR',
                    'b' => 'MITOS',
                    'ans' => $st['answer'] ? 'a' : 'b',
                ];
            }
        }

        shuffle($list);

        return array_slice($list, 0, 25);
    }
}
