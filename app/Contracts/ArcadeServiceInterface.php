<?php

namespace App\Contracts;

use App\Models\User;

/**
 * Shared server-side backbone for Skular Arcade games (Skular Bird, Skular Run, Skular vs Zombie):
 * universal Diamond wallet, persistent cross-device upgrades/characters/boosters, weekly leaderboards, and EXP.
 */
interface ArcadeServiceInterface
{
    /**
     * Check whether a game slug is a registered playable arcade game.
     */
    public function exists(string $game): bool;

    /**
     * Return full arcade state for the signed-in mentee (diamonds, xp, inventory, catalog, weekly leaderboard, questions).
     *
     * @return array<string, mixed>
     */
    public function state(User $user, string $game): array;

    /**
     * Purchase a character, permanent upgrade level, booster, or instant revive using Diamond Skular.
     *
     * @return array<string, mixed>
     */
    public function buy(User $user, string $game, string $item_key): array;

    /**
     * Equip an owned character/skin for the specified game.
     *
     * @return array<string, mixed>
     */
    public function equip(User $user, string $game, string $item_key): array;

    /**
     * Consume one unit of an owned pre-run booster.
     *
     * @return array<string, mixed>
     */
    public function consume(User $user, string $game, string $item_key): array;

    /**
     * Record a finished run score, award daily-capped EXP and optional milestone Diamond bonus, and return refreshed state.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function finish(User $user, string $game, int $score, array $meta, string $run_id): array;

    /**
     * Best scores per playable arcade game for a mentee (used on the /game launcher gallery).
     *
     * @return array<string, int>
     */
    public function personalBests(User $user): array;
}
