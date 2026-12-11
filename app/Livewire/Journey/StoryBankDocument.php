<?php

namespace App\Livewire\Journey;

use App\Contracts\StoryBankServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Profil Diri ala Skular" (/bank-cerita/profil, revisi 2026-12-11, Farhan "unik, lucu, dan elegan"): one A4 page
 * built from the mentee's saved story bank, saved as PDF through the browser's print dialog. Read-only.
 */
#[Title('Profil Diri ala Skular')]
#[Layout('layouts.document')]
class StoryBankDocument extends Component
{
    /**
     * Render the document.
     *
     * @return View The livewire.journey.story-bank-document view.
     */
    public function render(StoryBankServiceInterface $story_bank): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return view('livewire.journey.story-bank-document', ['profile' => $story_bank->document($user)]);
    }
}
