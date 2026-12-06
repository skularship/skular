<?php

namespace App\Livewire\Game;

use App\Contracts\ArcadeServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Fullscreen launcher for Skular Arcade games (Skular Bird, Skular Run, Skular vs Zombie).
 * Mirrors App\Livewire\Game\Arena so every game fills the viewport with a collapsible wallet/exit bar.
 */
#[Layout('layouts.fullscreen')]
class Play extends Component
{
    public string $slug = '';

    /**
     * Mount the requested arcade game slug.
     */
    public function mount(string $game, ArcadeServiceInterface $arcade): void
    {
        abort_unless($arcade->exists($game), 404);
        $this->slug = $game;
    }

    /**
     * Render the fullscreen game shell.
     */
    public function render(ArcadeServiceInterface $arcade): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        /** @var array<string, mixed> $config */
        $config = (array) config('arcade.games.'.$this->slug, []);
        $title = (string) ($config['title'] ?? 'Skular Arcade');

        return view('livewire.game.play', [
            'title' => $title,
            'asset_path' => (string) ($config['asset_path'] ?? ''),
            'landscape' => (bool) ($config['landscape'] ?? false),
            'state' => $arcade->state($user, $this->slug),
        ])->title($title);
    }
}
