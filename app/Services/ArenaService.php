<?php

namespace App\Services;

use App\Contracts\ArenaServiceInterface;
use App\Contracts\CoinServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Models\User;
use App\Models\XpEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Skular Arena on the server (revisi 2026-12-06): free Koin capped by config('coins.arena.daily_free_coins'),
 * spending checked against the balance, and XP per finished match capped by config('coins.arena.xp_matches_per_day').
 */
class ArenaService implements ArenaServiceInterface
{
    /**
     * Inject the wallet and XP services.
     */
    public function __construct(
        private readonly CoinServiceInterface $coins,
        private readonly XpServiceInterface $xp,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function state(User $user): array
    {
        return [
            'coins' => $this->coins->balance($user),
            'xp' => $this->xp->total($user),
            'free_left' => max(0, (int) config('coins.arena.daily_free_coins', 60) - $this->coins->creditedToday($user, 'game_earn')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function earn(User $user, int $amount): int
    {
        $left = max(0, (int) config('coins.arena.daily_free_coins', 60) - $this->coins->creditedToday($user, 'game_earn'));
        $amount = min(max(0, $amount), $left);

        return $amount > 0 ? $this->coins->credit($user, $amount, 'game_earn') : 0;
    }

    /**
     * {@inheritDoc}
     */
    public function spend(User $user, int $amount, string $item): int
    {
        if ($amount <= 0 || $amount > (int) config('coins.arena.max_spend', 2000)) {
            throw ValidationException::withMessages(['coins' => __('Harga item ini nggak valid.')]);
        }

        return $this->coins->debit($user, $amount, 'game_spend', null);
    }

    /**
     * {@inheritDoc}
     */
    public function finishMatch(User $user, string $match_id): int
    {
        $match_id = Str::limit(preg_replace('/[^A-Za-z0-9\-_]/', '', $match_id) ?? '', 60, '');

        if ($match_id === '') {
            return 0;
        }

        $today = XpEvent::query()
            ->where('user_id', $user->id)
            ->where('source', 'like', 'arena:%')
            ->where('created_at', '>=', CarbonImmutable::now()->startOfDay())
            ->count();

        if ($today >= (int) config('coins.arena.xp_matches_per_day', 5)) {
            return 0;
        }

        return $this->xp->award($user, 'arena:'.$match_id, (int) config('coins.arena.xp_per_match', 10));
    }
}
