<?php

namespace App\Livewire\Leaderboard;

use App\Contracts\LeaderboardServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * Papan peringkat on Daftar (revisi 2026-12-10, Farhan): tabs per category, a 2-1-3 podium for the top three, ranks
 * 4-10 folded, and the mentee's own position. Lazy, so the steps above load first.
 */
#[Lazy]
class Board extends Component
{
    /**
     * The open category (LeaderboardServiceInterface::CATEGORIES).
     */
    public string $category = 'diamond';

    /**
     * Switch the open category.
     *
     * @param  string  $category  Posted category; anything unknown is ignored.
     */
    public function show(string $category): void
    {
        if (in_array($category, LeaderboardServiceInterface::CATEGORIES, true)) {
            $this->category = $category;
        }
    }

    /**
     * Placeholder while the board loads.
     *
     * @return View The skeleton view.
     */
    public function placeholder(): View
    {
        return view('livewire.leaderboard.placeholder');
    }

    /**
     * Render the board.
     *
     * @return View The livewire.leaderboard.board view.
     */
    public function render(LeaderboardServiceInterface $leaderboards): View
    {
        $user = Auth::user();

        return view('livewire.leaderboard.board', [
            'board' => $leaderboards->board($this->category, $user instanceof User ? $user : null),
            'tabs' => collect(LeaderboardServiceInterface::CATEGORIES)->mapWithKeys(fn (string $key): array => [$key => $leaderboards->meta($key)])->all(),
        ]);
    }
}
