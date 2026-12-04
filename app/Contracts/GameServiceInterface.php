<?php

namespace App\Contracts;

/**
 * Statements for the "Benar atau Mitos?" game: the admin's active statements, or the built-in ones from
 * config/game.php while the admin has fewer than config('game.min_statements') active.
 */
interface GameServiceInterface
{
    /**
     * The statements one round draws from.
     *
     * @return array<int, array{text: string, answer: bool, why: string}>
     */
    public function statements(): array;

    /**
     * Copy the built-in statements into the table, skipping texts that already exist.
     *
     * @return int Number of statements added.
     */
    public function importDefaults(): int;
}
