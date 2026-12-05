<?php

namespace App\Livewire\Game;

use App\Contracts\ArcadeServiceInterface;
use App\Contracts\GameServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\GameWishlist;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Game" (route game.index, revisi 2026-12-05): the original quiz game "Benar atau Mitos?" about scholarship prep.
 * The round runs in the browser (Alpine, view livewire.game.index) from GameServiceInterface (admin statements in Filament, config/game.php as fallback); nothing is
 * stored on the server and no score is ever shown as a judgement of the mentee, only a playful round score and the
 * mentee's own best round, kept in localStorage. A second mode, "Kuis Beasiswa", asks about the scholarships
 * themselves (GameServiceInterface::scholarshipStatements(), built from the scholarship data, chosen ones first).
 * Also showcases upcoming 3D Skular games with real database wishlist voting (game_wishlists).
 */
#[Title('Game')]
class Index extends Component
{
    use CelebratesSmallWins;

    /**
     * Toggle the signed-in mentee's wishlist vote for an upcoming Skular game.
     */
    public function toggleWishlist(string $slug): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        /** @var list<array{slug: string, title: string}> $upcoming */
        $upcoming = (array) config('game.upcoming', []);
        $game = collect($upcoming)->firstWhere('slug', $slug);

        if (! is_array($game)) {
            return;
        }

        $existing = GameWishlist::query()
            ->where('user_id', $user->id)
            ->where('game_slug', $slug)
            ->first();

        if ($existing instanceof GameWishlist) {
            $existing->delete();
            $this->dispatch('sfx', name: 'uncheck');

            return;
        }

        GameWishlist::query()->firstOrCreate([
            'user_id' => $user->id,
            'game_slug' => $slug,
        ]);

        $this->dispatch('sfx', name: 'wishlist');
        $this->smallWin(__('Masuk wishlist :title!', ['title' => $game['title']]));
    }

    /**
     * Render the game board, playable Skular Arcade gallery, and upcoming games wishlist.
     *
     * @return View The livewire.game.index view.
     */
    public function render(GameServiceInterface $game, ArcadeServiceInterface $arcade): View
    {
        $statements = $game->statements();
        $user = Auth::user();
        $quiz = $game->scholarshipStatements($user instanceof User ? $user : null);

        /** @var array<string, array{slug: string, title: string, genre: string, tagline: string, image: string, route: string}> $arcade_games */
        $arcade_games = (array) config('arcade.games', []);

        /** @var array<string, int> $personal_bests */
        $personal_bests = $user instanceof User ? $arcade->personalBests($user) : [];

        /** @var list<array{slug: string, title: string, genre: string, tagline: string, image: string, scene: string, accent: string}> $upcoming */
        $upcoming = (array) config('game.upcoming', []);

        /** @var array<string, int> $wishlist_counts */
        $wishlist_counts = GameWishlist::query()
            ->selectRaw('game_slug, count(*) as total')
            ->groupBy('game_slug')
            ->pluck('total', 'game_slug')
            ->map(fn ($count): int => (int) $count)
            ->all();

        /** @var list<string> $wishlisted */
        $wishlisted = $user instanceof User
            ? GameWishlist::query()
                ->where('user_id', $user->id)
                ->pluck('game_slug')
                ->map(fn ($slug): string => (string) $slug)
                ->values()
                ->all()
            : [];

        return view('livewire.game.index', [
            'statements' => array_values($statements),
            'quiz' => count($quiz) >= (int) config('game.scholarship_quiz.min_statements', 6) ? $quiz : [],
            'seconds' => (int) config('game.seconds_per_question', 12),
            'hearts' => (int) config('game.hearts', 3),
            'round_size' => (int) config('game.round_size', 15),
            'arcade_games' => $arcade_games,
            'personal_bests' => $personal_bests,
            'upcoming' => $upcoming,
            'wishlist_counts' => $wishlist_counts,
            'wishlisted' => $wishlisted,
        ]);
    }
}
