<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Save game per mentee (revisi 2026-12-10): stores and reads a game's own progress snapshot so it follows the
 * account, not the browser. The snapshot is untrusted client data; Diamond and XP stay in their own ledgers.
 */
interface GameSaveServiceInterface
{
    /**
     * Whether the game may keep a save on the server.
     *
     * @param  string  $game  Game key.
     */
    public function supports(string $game): bool;

    /**
     * The mentee's saved progress for a game.
     *
     * @param  User  $user  The mentee.
     * @param  string  $game  Game key.
     * @return array{data: array<string, mixed>|null, version: int, saved_at: string|null}
     */
    public function load(User $user, string $game): array;

    /**
     * Store the mentee's progress for a game, replacing the previous snapshot.
     *
     * @param  User  $user  The mentee.
     * @param  string  $game  Game key.
     * @param  array<string, mixed>  $data  The game's profile snapshot.
     * @return int The new version.
     *
     * @throws ValidationException When the game cannot save or the snapshot is too big.
     */
    public function save(User $user, string $game, array $data): int;
}
