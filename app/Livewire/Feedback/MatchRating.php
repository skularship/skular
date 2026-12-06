<?php

namespace App\Livewire\Feedback;

use App\Contracts\MatchFeedbackServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Small "Seberapa cocok sama dirimu?" rating (revisi 2026-12-06) under the recommendations (after profiling or
 * "Cocokkan") and under a scholarship's match result. Five chips, saved at once, can be changed later.
 */
class MatchRating extends Component
{
    use CelebratesSmallWins;

    /**
     * Where the question sits: rekomendasi | beasiswa.
     */
    #[Locked]
    public string $context = 'rekomendasi';

    /**
     * The scholarship rated (context beasiswa).
     */
    #[Locked]
    public ?int $scholarship_id = null;

    /**
     * The saved rating, 1-5, or null.
     */
    public ?int $rating = null;

    /**
     * Load the mentee's saved rating.
     */
    public function mount(MatchFeedbackServiceInterface $feedback, string $context = 'rekomendasi', ?int $scholarship_id = null): void
    {
        $this->context = in_array($context, MatchFeedbackServiceInterface::CONTEXTS, true) ? $context : 'rekomendasi';
        $this->scholarship_id = $scholarship_id;
        $this->rating = $feedback->ratingFor($this->user(), $this->context, $this->scholarship_id);
    }

    /**
     * Save a rating from 1 (nggak cocok) to 5 (cocok banget).
     */
    public function rate(MatchFeedbackServiceInterface $feedback, int $rating): void
    {
        if ($rating < 1 || $rating > 5) {
            return;
        }

        $feedback->rate($this->user(), $this->context, $rating, $this->scholarship_id);
        $this->rating = $rating;
        $this->smallWin(__('Makasih, masukanmu bikin rekomendasinya makin pas!'));
    }

    /**
     * Render the rating chips.
     */
    public function render(): View
    {
        return view('livewire.feedback.match-rating', [
            'options' => [
                1 => ['emoji' => '😕', 'label' => __('Nggak cocok')],
                2 => ['emoji' => '🤔', 'label' => __('Kurang')],
                3 => ['emoji' => '🙂', 'label' => __('Lumayan')],
                4 => ['emoji' => '😊', 'label' => __('Cocok')],
                5 => ['emoji' => '🤩', 'label' => __('Cocok banget')],
            ],
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
