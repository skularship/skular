<?php

namespace App\Livewire\Journey;

use App\Contracts\StoryBankServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Bank cerita (/bank-cerita, revisi 2026-12-11, Farhan): opened from Rumah Data, it shows the story steps in order
 * (pengalaman + jagoan, benang merah, arah, kontribusi) like the old Beranda, what each one holds, and the way to the
 * printable "Profil Diri ala Skular". Read-only.
 */
#[Title('Bank cerita')]
class StoryBank extends Component
{
    /**
     * Render the overview.
     *
     * @return View The livewire.journey.story-bank view.
     */
    public function render(StoryBankServiceInterface $story_bank): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return view('livewire.journey.story-bank', ['bank' => $story_bank->overview($user)]);
    }
}
