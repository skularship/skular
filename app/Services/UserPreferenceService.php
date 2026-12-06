<?php

namespace App\Services;

use App\Contracts\UserPreferenceServiceInterface;
use App\Enums\UiDensity;
use App\Models\User;

/**
 * Writes the display preferences on the users row (ui_density, tours_enabled, promo_banner_enabled).
 */
class UserPreferenceService implements UserPreferenceServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function setDensity(User $user, UiDensity $density): void
    {
        $user->forceFill(['ui_density' => $density->value, 'ui_density_chosen_at' => now()])->save();
    }

    /**
     * {@inheritDoc}
     */
    public function setToursEnabled(User $user, bool $enabled): void
    {
        $user->forceFill(['tours_enabled' => $enabled])->save();
    }

    /**
     * {@inheritDoc}
     */
    public function setPromoBannerEnabled(User $user, bool $enabled): void
    {
        $user->forceFill(['promo_banner_enabled' => $enabled])->save();
    }
}
