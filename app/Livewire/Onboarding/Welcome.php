<?php

namespace App\Livewire\Onboarding;

use App\Contracts\ProductTourServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * "Welcome to Skular" (keputusan Farhan 2026-12-08): a short three-screen onboarding for a new account that replaces
 * the first long tour: hello, how applying with Skular works (six steps), and the first step (Profil Diri). Shown
 * once, until the mentee finishes or skips it, and only before profiling is done. Page tours stay per page.
 */
class Welcome extends Component
{
    /**
     * Finish or skip: never show it again.
     */
    public function done(ProductTourServiceInterface $tours): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $tours->markWelcomed($user);
        }
    }

    /**
     * Render the welcome, or nothing when it is not for this mentee.
     */
    public function render(ProductTourServiceInterface $tours): View
    {
        $user = Auth::user();

        return view('livewire.onboarding.welcome', [
            'show' => $user instanceof User && $tours->shouldWelcome($user),
            'first_name' => $user instanceof User ? (string) str($user->name)->explode(' ')->first() : '',
            'diamonds' => (int) config('coins.effort.milestones.profiling.diamond', 30),
        ]);
    }
}
