<?php

namespace App\Livewire\Wallet;

use App\Contracts\DiamondEventServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Free Diamond event cards for one place (revisi 2026-12-06 malam): the team sets the events, their places and
 * windows in Filament (DiamondEventServiceInterface). Renders nothing when no live event targets the place.
 */
class DiamondEvents extends Component
{
    use CelebratesSmallWins;

    /**
     * Place key (DiamondEventServiceInterface::PLACES).
     */
    #[Locked]
    public string $place = 'daftar';

    /**
     * Compact cards (panels and the bell).
     */
    #[Locked]
    public bool $compact = false;

    /**
     * Claim an event's Diamond.
     */
    public function claim(int $event_id, DiamondEventServiceInterface $events): void
    {
        try {
            $added = $events->claim($this->user(), $event_id);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', variant: 'info', text: (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: 'coins');
        $this->dispatch('wallet-updated');
        $this->smallWin(__('+:n Diamond gratis!', ['n' => $added]));
    }

    /**
     * Render the cards.
     *
     * @return View The livewire.wallet.diamond-events view.
     */
    public function render(DiamondEventServiceInterface $events): View
    {
        $user = Auth::user();

        return view('livewire.wallet.diamond-events', [
            'items' => $user instanceof User && array_key_exists($this->place, DiamondEventServiceInterface::PLACES)
                ? $events->forPlace($user, $this->place)->reject(fn (array $item): bool => $item['full'] && ! $item['claimed'])
                : collect(),
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
