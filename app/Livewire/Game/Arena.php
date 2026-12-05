<?php

namespace App\Livewire\Game;

use App\Contracts\ArenaServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Skular Arena (route game.arena, revisi 2026-12-06): the original 3D battle game built from games/arena and served
 * from public/games/arena, shown full screen (revisi 2026-12-07: no app shell, no embedded card). The game talks to
 * ArenaWalletController for Koin Skular and XP; this page only adds a small exit/wallet overlay.
 */
#[Layout('layouts.fullscreen')]
#[Title('Skular Arena')]
class Arena extends Component
{
    /**
     * Render the game frame.
     *
     * @return View The livewire.game.arena view.
     */
    public function render(ArenaServiceInterface $arena): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        return view('livewire.game.arena', [
            'state' => $arena->state($user),
            'rupiah_per_coin' => (int) config('coins.rupiah_per_coin', 100),
        ]);
    }
}
