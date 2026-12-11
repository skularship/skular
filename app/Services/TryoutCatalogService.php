<?php

namespace App\Services;

use App\Contracts\CoinServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\TryoutCatalogServiceInterface;
use App\Enums\TryoutAttemptStatus;
use App\Models\CoinTransaction;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Try Out list and start rules: published only, Pro-only Try Outs for Pro,
 * and the attempt limit per Try Out from config/plans.php (Gratis: 1). A mentee
 * who used up the limit may buy one more attempt of that package with Diamond
 * (config coins.retake.tryout); each purchase is a ledger row
 * "tryout_retake:{tryout}:{n}", so the extra attempts are counted from the
 * ledger and a purchase can never be lost or counted twice.
 */
class TryoutCatalogService implements TryoutCatalogServiceInterface
{
    /**
     * @param  EntitlementServiceInterface  $entitlements  Plan rules.
     * @param  CoinServiceInterface  $coins  Diamond wallet (retakes).
     */
    public function __construct(
        private readonly EntitlementServiceInterface $entitlements,
        private readonly CoinServiceInterface $coins,
    ) {}

    /**
     * Ledger reason of a Diamond retake.
     */
    public const RETAKE_REASON = 'tryout_retake';

    /**
     * Published Try Outs with their sections, in admin order.
     *
     * @return Collection<int, Tryout>
     */
    public function published(User $user): Collection
    {
        return Tryout::query()
            ->published()
            ->with('sections')
            ->orderBy('ordering')
            ->orderBy('id')
            ->get()
            ->filter(fn (Tryout $tryout): bool => $tryout->sections->isNotEmpty())
            ->values()
            ->toBase();
    }

    /**
     * Whether the mentee may start a new attempt of the Try Out.
     */
    public function canStart(User $user, Tryout $tryout): bool
    {
        return $this->blockedReason($user, $tryout) === null;
    }

    /**
     * Why a new attempt may not start, or null when it may.
     */
    public function blockedReason(User $user, Tryout $tryout): ?string
    {
        if (! $tryout->status->isPublished() || $tryout->sections()->doesntExist()) {
            return 'Try Out ini belum tersedia.';
        }

        if (! $tryout->difficulty->isOpen()) {
            return 'Paket Max segera hadir. Pantau terus ya.';
        }

        if ($tryout->requires_pro && ! $this->entitlements->isPro($user)) {
            return 'Try Out ini khusus paket Pro.';
        }

        if ($this->limitReached($user, $tryout)) {
            $limit = (int) $this->entitlements->tryoutAttemptLimit($user);

            return 'Kamu sudah memakai jatah '.$limit.' kali mengerjakan Try Out ini. Ulangi paket ini pakai Diamond, atau buka Pro untuk mengulang sepuasnya.';
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    public function retakeCost(): int
    {
        return max(0, (int) config('coins.retake.tryout', 0));
    }

    /**
     * {@inheritDoc}
     */
    public function retakePriceFor(User $user): int
    {
        if ($this->retakeCost() === 0) {
            return 0;
        }

        // Revisi 2026-12-06 malam (Farhan): without Pro, Ulangi Sesi has its own flat price (not the 2x rule).
        return $this->entitlements->isPro($user)
            ? $this->retakeCost()
            : max(1, (int) config('coins.retake.tryout_non_pro', 296));
    }

    /**
     * {@inheritDoc}
     */
    public function canBuyRetake(User $user, Tryout $tryout): bool
    {
        return $this->retakeCost() > 0
            && $tryout->status->isPublished()
            && $tryout->difficulty->isOpen()
            && ! ($tryout->requires_pro && ! $this->entitlements->isPro($user))
            && $this->activeAttempt($user, $tryout) === null
            && $this->limitReached($user, $tryout);
    }

    /**
     * {@inheritDoc}
     */
    public function buyRetake(User $user, Tryout $tryout): int
    {
        if (! $this->canBuyRetake($user, $tryout)) {
            throw ValidationException::withMessages(['retake' => __('Paket ini masih bisa kamu kerjakan tanpa Diamond.')]);
        }

        $number = $this->purchasedRetakes($user, $tryout) + 1;

        return $this->coins->debit($user, $this->retakePriceFor($user), self::RETAKE_REASON, self::RETAKE_REASON.':'.$tryout->id.':'.$number);
    }

    /**
     * {@inheritDoc}
     */
    public function restartCost(User $user, Tryout $tryout): int
    {
        return $this->limitReached($user, $tryout) ? $this->retakePriceFor($user) : 0;
    }

    /**
     * Whether the plan's attempt limit (plus retakes bought with Diamond) is used up.
     */
    private function limitReached(User $user, Tryout $tryout): bool
    {
        $limit = $this->entitlements->tryoutAttemptLimit($user);

        if ($limit === null) {
            return false;
        }

        $used = $user->tryoutAttempts()->where('tryout_id', $tryout->id)->count();

        return $used >= $limit + $this->purchasedRetakes($user, $tryout);
    }

    /**
     * Extra attempts of this Try Out bought with Diamond (ledger rows).
     */
    private function purchasedRetakes(User $user, Tryout $tryout): int
    {
        return CoinTransaction::query()
            ->where('user_id', $user->id)
            ->where('reason', self::RETAKE_REASON)
            ->where('reference', 'like', self::RETAKE_REASON.':'.$tryout->id.':%')
            ->count();
    }

    /**
     * The attempt the mentee is still working on, or null.
     */
    public function activeAttempt(User $user, Tryout $tryout): ?TryoutAttempt
    {
        return $user->tryoutAttempts()
            ->where('tryout_id', $tryout->id)
            ->where('status', TryoutAttemptStatus::InProgress->value)
            ->latest('id')
            ->first();
    }

    /**
     * The most recent completed attempt, or null.
     */
    public function latestCompletedAttempt(User $user, Tryout $tryout): ?TryoutAttempt
    {
        return $user->tryoutAttempts()
            ->where('tryout_id', $tryout->id)
            ->where('status', TryoutAttemptStatus::Completed->value)
            ->latest('id')
            ->first();
    }
}
