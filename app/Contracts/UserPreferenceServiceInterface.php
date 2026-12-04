<?php

namespace App\Contracts;

use App\Enums\UiDensity;
use App\Models\User;

/**
 * Stores the mentee's display preferences: text size and whether page tours open by themselves.
 */
interface UserPreferenceServiceInterface
{
    /**
     * Save the text size of the app.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  UiDensity  $density  The chosen size.
     */
    public function setDensity(User $user, UiDensity $density): void;

    /**
     * Turn the automatic page tours on or off.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  bool  $enabled  True to let tours open by themselves on pages not toured yet.
     */
    public function setToursEnabled(User $user, bool $enabled): void;
}
