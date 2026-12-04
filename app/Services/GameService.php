<?php

namespace App\Services;

use App\Contracts\GameServiceInterface;
use App\Models\GameStatement;

/**
 * Reads the game statements from the database (Filament, Latihan > Soal Game) with the config list as a fallback,
 * so the game never runs out of statements while the team is still filling the table.
 */
class GameService implements GameServiceInterface
{
    /**
     * The statements one round draws from.
     *
     * @return array<int, array{text: string, answer: bool, why: string}>
     */
    public function statements(): array
    {
        $rows = GameStatement::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (GameStatement $statement): array => [
                'text' => $statement->text,
                'answer' => $statement->is_true,
                'why' => $statement->explanation,
            ])
            ->all();

        if (count($rows) >= max(1, (int) config('game.min_statements', 10))) {
            return array_values($rows);
        }

        return $this->defaults();
    }

    /**
     * Copy the built-in statements into the table, skipping texts that already exist.
     *
     * @return int Number of statements added.
     */
    public function importDefaults(): int
    {
        $existing = GameStatement::query()->pluck('text')->all();
        $added = 0;

        foreach ($this->defaults() as $index => $statement) {
            if (in_array($statement['text'], $existing, true)) {
                continue;
            }

            GameStatement::query()->create([
                'text' => $statement['text'],
                'is_true' => $statement['answer'],
                'explanation' => $statement['why'],
                'is_active' => true,
                'sort_order' => $index,
            ]);
            $added++;
        }

        return $added;
    }

    /**
     * The built-in statements from config/game.php, cleaned.
     *
     * @return array<int, array{text: string, answer: bool, why: string}>
     */
    private function defaults(): array
    {
        return collect((array) config('game.statements', []))
            ->filter(fn (mixed $row): bool => is_array($row) && is_string($row['text'] ?? null) && isset($row['answer']))
            ->map(fn (array $row): array => ['text' => (string) $row['text'], 'answer' => (bool) $row['answer'], 'why' => (string) ($row['why'] ?? '')])
            ->values()
            ->all();
    }
}
