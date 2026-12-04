<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Koin Skular wallet: balance on users.coin_balance plus an append-only ledger (coin_transactions). Every change locks
 * the user row, so parallel requests can never spend the same Koin twice or push the balance below zero.
 */
interface CoinServiceInterface
{
    /**
     * Get the mentee's current balance.
     */
    public function balance(User $user): int;

    /**
     * Add Koin once per reference (a repeated reference adds nothing).
     *
     * @param  string  $reason  topup | game_earn | admin
     * @param  string|null  $reference  Idempotency key, e.g. "order:12".
     * @return int Koin actually added.
     */
    public function credit(User $user, int $amount, string $reason, ?string $reference = null): int;

    /**
     * Take Koin from the balance.
     *
     * @param  string  $reason  game_spend | admin
     * @return int The balance after the spend.
     *
     * @throws ValidationException When the balance is too low.
     */
    public function debit(User $user, int $amount, string $reason, ?string $reference = null): int;

    /**
     * Koin added today for one reason (used for daily caps).
     */
    public function creditedToday(User $user, string $reason): int;
}
