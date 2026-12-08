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

    /**
     * Switch the promo banners and the Pro offer pop-up on or off (users.promo_banner_enabled).
     */
    public function setPromoBannerEnabled(User $user, bool $enabled): void;

    /**
     * Save the Daftar view the mentee picked (keputusan Farhan 2026-12-08: two views, "jalan" Duolingo style by
     * default and "simpel" dropdowns; which one mentees prefer is measured). Switching counts users.daftar_view_switches.
     *
     * @param  string  $view  jalan | simpel; anything else is ignored.
     */
    public function setDaftarView(User $user, string $view): void;
}
