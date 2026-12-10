<?php

namespace App\Livewire\Settings;

use App\Contracts\UserPreferenceServiceInterface;
use App\Enums\UiDensity;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Small "Tampilan" card (revisi 2026-12-05) used in Pengaturan and on the Profil Diri page: a three-stop slider
 * for the text size (Kecil, Sedang, Besar; applied at once on <html data-density>), the "Tur otomatis" switch and
 * (revisi 2026-12-05) the "Banner promo" switch.
 */
class DisplayPreferences extends Component
{
    /**
     * Chosen text size (UiDensity value).
     */
    public string $density = 'normal';

    /**
     * Whether page tours open by themselves.
     */
    public bool $tours_enabled = true;

    /**
     * Whether promo banners and the Pro offer pop-up show.
     */
    public bool $promo_banner_enabled = true;

    /**
     * Whether the name shows on the leaderboards (revisi 2026-12-10).
     */
    public bool $leaderboard_visible = true;

    /**
     * Load the stored preferences.
     */
    public function mount(): void
    {
        $user = $this->user();

        $this->density = UiDensity::forUser($user);
        $this->tours_enabled = $user->tours_enabled !== false;
        $this->promo_banner_enabled = $user->promo_banner_enabled !== false;
        $this->leaderboard_visible = $user->leaderboard_visible !== false;
    }

    /**
     * Save a new text size (the slider already applied it in the browser).
     *
     * @param  string  $value  Posted density.
     */
    public function updatedDensity(string $value, UserPreferenceServiceInterface $preferences): void
    {
        $density = UiDensity::tryFrom($value) ?? UiDensity::Normal;
        $this->density = $density->value;

        $preferences->setDensity($this->user(), $density);
    }

    /**
     * Save the tour switch.
     *
     * @param  bool  $value  Posted switch value.
     */
    public function updatedToursEnabled(bool $value, UserPreferenceServiceInterface $preferences): void
    {
        $preferences->setToursEnabled($this->user(), $value);
    }

    /**
     * Save the promo banner switch; the page reloads its banners on the next navigation.
     *
     * @param  bool  $value  Posted switch value.
     */
    public function updatedPromoBannerEnabled(bool $value, UserPreferenceServiceInterface $preferences): void
    {
        $preferences->setPromoBannerEnabled($this->user(), $value);
        $this->dispatch('promo-banner-toggled', enabled: $value);
    }

    /**
     * Save the leaderboard name switch (off = "Pejuang anonim" on every board).
     *
     * @param  bool  $value  Posted switch value.
     */
    public function updatedLeaderboardVisible(bool $value): void
    {
        $this->user()->forceFill(['leaderboard_visible' => $value])->save();
    }

    /**
     * Render the card.
     *
     * @return View The livewire.settings.display-preferences view.
     */
    public function render(): View
    {
        return view('livewire.settings.display-preferences', [
            'stops' => UiDensity::cases(),
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
