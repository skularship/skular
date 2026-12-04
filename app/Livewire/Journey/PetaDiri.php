<?php

namespace App\Livewire\Journey;

use App\Contracts\JourneyServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Result of Langkah 2 (/kenali-diri/peta-diri), ESTAFET PetaDiriView: Ikigai
 * circles with the mentee's answers, titik temu, SWOT tiles and Benang merah.
 * Read-only; every text comes from the mentee's own answers.
 */
#[Title('Peta diri')]
class PetaDiri extends Component
{
    /**
     * Render the map.
     *
     * @return View The livewire.journey.peta-diri view.
     */
    public function render(): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return view('livewire.journey.peta-diri', [
            'snapshot' => app(JourneyServiceInterface::class)->snapshot($user),
        ]);
    }
}
