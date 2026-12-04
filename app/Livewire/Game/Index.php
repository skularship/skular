<?php

namespace App\Livewire\Game;

use App\Contracts\GameServiceInterface;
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
 */
#[Title('Game')]
class Index extends Component
{
    /**
     * Render the game board.
     *
     * @return View The livewire.game.index view.
     */
    public function render(GameServiceInterface $game): View
    {
        $statements = $game->statements();
        $user = Auth::user();
        $quiz = $game->scholarshipStatements($user instanceof User ? $user : null);

        return view('livewire.game.index', [
            'statements' => array_values($statements),
            'quiz' => count($quiz) >= (int) config('game.scholarship_quiz.min_statements', 6) ? $quiz : [],
            'seconds' => (int) config('game.seconds_per_question', 12),
            'hearts' => (int) config('game.hearts', 3),
            'round_size' => (int) config('game.round_size', 15),
        ]);
    }
}
