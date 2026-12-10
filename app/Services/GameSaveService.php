<?php

namespace App\Services;

use App\Contracts\GameSaveServiceInterface;
use App\Models\GameSave;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Keeps one progress snapshot per mentee per game in game_saves (revisi 2026-12-10). Saving locks the row so two
 * tabs never interleave half-written versions; the size limit keeps a broken client from filling the table.
 */
class GameSaveService implements GameSaveServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function supports(string $game): bool
    {
        return in_array($game, (array) config('game.saves.games', []), true);
    }

    /**
     * {@inheritDoc}
     */
    public function load(User $user, string $game): array
    {
        $save = $this->supports($game)
            ? GameSave::query()->where('user_id', $user->id)->where('game', $game)->first()
            : null;

        return [
            'data' => $save?->data,
            'version' => (int) ($save->version ?? 0),
            'saved_at' => $save?->updated_at?->toIso8601String(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function save(User $user, string $game, array $data): int
    {
        if (! $this->supports($game)) {
            throw ValidationException::withMessages(['game' => __('Game ini belum bisa disimpan.')]);
        }

        $json = json_encode($data);

        if ($json === false || strlen($json) > (int) config('game.saves.max_kb', 256) * 1024) {
            throw ValidationException::withMessages(['data' => __('Data game terlalu besar untuk disimpan.')]);
        }

        return DB::transaction(function () use ($user, $game, $data): int {
            $save = GameSave::query()->where('user_id', $user->id)->where('game', $game)->lockForUpdate()->first();

            if ($save === null) {
                GameSave::query()->create(['user_id' => $user->id, 'game' => $game, 'data' => $data, 'version' => 1]);

                return 1;
            }

            $save->update(['data' => $data, 'version' => $save->version + 1]);

            return $save->version;
        });
    }
}
