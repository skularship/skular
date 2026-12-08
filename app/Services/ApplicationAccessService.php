<?php

namespace App\Services;

use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\CoinServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Models\CoinTransaction;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Per-scholarship access to Esai and Checklist Berkas (ApplicationAccessServiceInterface).
 */
class ApplicationAccessService implements ApplicationAccessServiceInterface
{
    /**
     * Ledger reason of an unlock.
     */
    public const REASON = 'application_unlock';

    /**
     * Build the service.
     */
    public function __construct(
        private readonly EntitlementServiceInterface $entitlements,
        private readonly CoinServiceInterface $coins,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function can(User $user, ScholarshipApplication $application, string $feature): bool
    {
        // Toko off = nothing can be bought, so the berkas and essay tools are open for everyone (same rule as the
        // Try Out result, AGENTS rule 5) instead of a dead-end "Buka Pro".
        if (! config('pricing.enabled') || $this->entitlements->can($user, $feature)) {
            return true;
        }

        return $application->user_id === $user->id
            && CoinTransaction::query()->where('user_id', $user->id)->where('reference', $this->reference($application))->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function unlockCost(): int
    {
        return max(0, (int) config('coins.unlock.application', 3000));
    }

    /**
     * {@inheritDoc}
     */
    public function unlock(User $user, ScholarshipApplication $application): void
    {
        abort_unless($application->user_id === $user->id, 404);

        if ($this->unlockCost() === 0) {
            throw ValidationException::withMessages(['unlock' => __('Buka per beasiswa sedang tidak tersedia. Coba Pro ya.')]);
        }

        if ($this->can($user, $application, 'essay')) {
            return;
        }

        $this->coins->debit($user, $this->unlockCost(), self::REASON, $this->reference($application));
    }

    /**
     * Ledger reference of one scholarship's unlock.
     */
    private function reference(ScholarshipApplication $application): string
    {
        return 'application_unlock:'.$application->id;
    }
}
