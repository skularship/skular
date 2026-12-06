<?php

namespace App\Contracts;

use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Esai and Checklist Berkas per scholarship (revisi 2026-12-06 malam, Farhan): Pro, or one scholarship unlocked with
 * Diamond (coins.unlock.application, default 3000, flat). The unlock is a ledger entry
 * "application_unlock:{application}", so no new table; it opens the essay, the checklist and the deep berkas help
 * of that one scholarship only.
 */
interface ApplicationAccessServiceInterface
{
    /**
     * Whether the mentee may use a feature (essay, checklist, berkas_deep) for this scholarship.
     */
    public function can(User $user, ScholarshipApplication $application, string $feature): bool;

    /**
     * Diamond price of opening one scholarship (0 = switched off).
     */
    public function unlockCost(): int;

    /**
     * Open one scholarship with Diamond. A short balance opens the top-up sheet (CoinService records the shortfall).
     *
     * @throws ValidationException When the balance is too low or unlocking is off.
     */
    public function unlock(User $user, ScholarshipApplication $application): void;
}
