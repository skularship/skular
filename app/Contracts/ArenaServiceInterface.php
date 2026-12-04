<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Rules of the Skular Arena game (public/games/arena) on the server: what the browser game may add to or take from
 * the Koin wallet and the XP Skular it may give. The game itself is untrusted, so every number is capped here.
 */
interface ArenaServiceInterface
{
    /**
     * Wallet state the game shows.
     *
     * @return array{coins: int, xp: int, free_left: int}
     */
    public function state(User $user): array;

    /**
     * Free Koin from the game (rewards), capped per day.
     *
     * @return int Koin actually added.
     */
    public function earn(User $user, int $amount): int;

    /**
     * Spend Koin on a game item.
     *
     * @return int The balance after the spend.
     *
     * @throws ValidationException When the amount is not allowed or the balance is too low.
     */
    public function spend(User $user, int $amount, string $item): int;

    /**
     * XP Skular for one finished match (once per match id, a few matches a day).
     *
     * @return int XP actually added.
     */
    public function finishMatch(User $user, string $match_id): int;
}
