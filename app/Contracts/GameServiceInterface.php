<?php

namespace App\Contracts;

use App\Models\User;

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

    /**
     * Statements built from the scholarship knowledge in the database (level, essay, interview, language test,
     * age limit, SKTM, destination, funding, closing month), so the "Kuis Beasiswa" mode grows by itself as the
     * team and the AI research fill the scholarships. The mentee's chosen scholarships come first.
     *
     * @param  User|null  $user  The signed-in mentee, to put their chosen scholarships first.
     * @return array<int, array{text: string, answer: bool, why: string}>
     */
    public function scholarshipStatements(?User $user = null): array;
}
