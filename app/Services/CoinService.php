<?php

namespace App\Services;

use App\Contracts\CoinServiceInterface;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Support\DiamondShortfall;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Diamond Skular wallet (revisi 2026-12-06, renamed from Koin 2026-12-08). The balance column is the fast read; the ledger is the audit trail. Both
 * change in one transaction under a lock on the user row.
 */
class CoinService implements CoinServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function balance(User $user): int
    {
        return (int) User::query()->whereKey($user->id)->value('coin_balance');
    }

    /**
     * {@inheritDoc}
     */
    public function credit(User $user, int $amount, string $reason, ?string $reference = null): int
    {
        if ($amount <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($user, $amount, $reason, $reference): int {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($reference !== null && CoinTransaction::query()->where('user_id', $user->id)->where('reference', $reference)->exists()) {
                return 0;
            }

            $balance = $locked->coin_balance + $amount;
            $this->write($locked, $amount, $balance, $reason, $reference);

            return $amount;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function debit(User $user, int $amount, string $reason, ?string $reference = null): int
    {
        return DB::transaction(function () use ($user, $amount, $reason, $reference): int {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($amount <= 0) {
                return $locked->coin_balance;
            }

            if ($locked->coin_balance < $amount) {
                DiamondShortfall::record($amount);

                throw ValidationException::withMessages(['coins' => __('Diamond kamu belum cukup. Kumpulkan dari misi atau isi di Toko ya.')]);
            }

            $balance = $locked->coin_balance - $amount;
            $this->write($locked, -$amount, $balance, $reason, $reference);

            return $balance;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function creditedToday(User $user, string $reason): int
    {
        return (int) CoinTransaction::query()
            ->where('user_id', $user->id)
            ->where('reason', $reason)
            ->where('amount', '>', 0)
            ->where('created_at', '>=', CarbonImmutable::now()->startOfDay())
            ->sum('amount');
    }

    /**
     * Store the new balance and its ledger row.
     */
    private function write(User $locked, int $amount, int $balance, string $reason, ?string $reference): void
    {
        $locked->forceFill(['coin_balance' => $balance])->save();

        CoinTransaction::query()->create([
            'user_id' => $locked->id,
            'amount' => $amount,
            'balance_after' => $balance,
            'reason' => mb_substr($reason, 0, 40),
            'reference' => $reference === null ? null : mb_substr($reference, 0, 120),
            'created_at' => CarbonImmutable::now(),
        ]);
    }
}
