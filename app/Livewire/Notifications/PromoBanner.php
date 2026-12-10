<?php

namespace App\Livewire\Notifications;

use App\Contracts\PromoBannerServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Running promo banner (revisi 2026-12-07): Lucky Draw discount, testimonials, and Skular Arena sliding on their own.
 * Hidden on step pages (keputusan Farhan 2026-12-08, see the view).
 * Two places: "top" next to the notification bell (desktop), "sidebar" as a card above the account. Lazy, so it
 * adds nothing to the first render; the mentee can close the sidebar card for the browser session.
 */
#[Lazy]
class PromoBanner extends Component
{
    /**
     * Where the banner sits: top | sidebar.
     */
    #[Locked]
    public string $variant = 'top';

    /**
     * Empty placeholder while loading.
     */
    public function placeholder(): string
    {
        return '<div aria-hidden="true"></div>';
    }

    /**
     * Render the banner.
     *
     * @return View The livewire.notifications.promo-banner view.
     */
    public function render(PromoBannerServiceInterface $promos): View
    {
        $user = Auth::user();

        return view('livewire.notifications.promo-banner', [
            'slides' => $user instanceof User ? $promos->slides($user) : [],
        ]);
    }
}
