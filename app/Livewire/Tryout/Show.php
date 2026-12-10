<?php

namespace App\Livewire\Tryout;

use App\Contracts\CoinServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\LeaderboardServiceInterface;
use App\Contracts\TryoutAttemptServiceInterface;
use App\Contracts\TryoutCatalogServiceInterface;
use App\Contracts\TryoutResultServiceInterface;
use App\Enums\TryoutMode;
use App\Exceptions\TryoutNotAvailableException;
use App\Models\Tryout;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Intro page of a Try Out (route tryout.show): the four subtests, rules,
 * mode choice (Latihan / Ujian), device checklist, disclaimer and the start
 * button. Resumes an attempt in progress instead of starting a new one.
 * When the plan's attempt limit is used up, "Ulangi pakai Diamond" buys one
 * more attempt of this package (TryoutCatalogServiceInterface::buyRetake()).
 */
#[Title('Try Out')]
class Show extends Component
{
    #[Locked]
    public Tryout $tryout;

    /**
     * Chosen mode: "practice" or "exam".
     */
    public string $mode = 'practice';

    /**
     * Load a published Try Out; drafts are 404 even with a guessed URL.
     */
    public function mount(Tryout $tryout): void
    {
        abort_unless($tryout->status->isPublished(), 404);

        $this->tryout = $tryout->load('sections');
    }

    /**
     * Start (or resume) the attempt and open the runner.
     */
    public function start(TryoutAttemptServiceInterface $attempts): void
    {
        $mode = TryoutMode::tryFrom($this->mode) ?? TryoutMode::Practice;

        try {
            $attempt = $attempts->start($this->user(), $this->tryout, $mode);
        } catch (TryoutNotAvailableException $exception) {
            $this->addError('start', $exception->getMessage());

            return;
        }

        $this->redirectRoute('tryout.runner', ['attempt' => $attempt->id], navigate: false);
    }

    /**
     * "Ulangi Sesi": set the attempt in progress aside, pay the retake when due, and open a fresh attempt.
     */
    public function restart(TryoutAttemptServiceInterface $attempts): void
    {
        $mode = TryoutMode::tryFrom($this->mode) ?? TryoutMode::Practice;

        try {
            $attempt = $attempts->restart($this->user(), $this->tryout, $mode);
        } catch (TryoutNotAvailableException $exception) {
            $this->addError('retake', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            $this->addError('retake', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->redirectRoute('tryout.runner', ['attempt' => $attempt->id], navigate: false);
    }

    /**
     * Spend Diamond for one more attempt of this package.
     */
    public function buyRetake(TryoutCatalogServiceInterface $catalog): void
    {
        try {
            $catalog->buyRetake($this->user(), $this->tryout);
        } catch (ValidationException $exception) {
            $this->addError('retake', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: 'unlock');
        $this->dispatch('toast', variant: 'success', text: __('Paket terbuka lagi. Semangat, kali ini pasti lebih baik!'));
    }

    /**
     * Render the intro page.
     *
     * @return View The livewire.tryout.show view.
     */
    public function render(TryoutCatalogServiceInterface $catalog, CoinServiceInterface $coins, EntitlementServiceInterface $entitlements): View
    {
        $user = $this->user();

        return view('livewire.tryout.show', [
            'restart_cost' => $catalog->restartCost($user, $this->tryout),
            'can_study' => $entitlements->can($user, 'tryout_study'),
            'active_attempt' => $catalog->activeAttempt($user, $this->tryout),
            'latest_completed' => $catalog->latestCompletedAttempt($user, $this->tryout),
            'blocked_reason' => $catalog->blockedReason($user, $this->tryout),
            'modes' => TryoutMode::cases(),
            'can_buy_retake' => $catalog->canBuyRetake($user, $this->tryout),
            'retake_cost' => $catalog->retakePriceFor($user),
            'diamond_balance' => $coins->balance($user),
            'leaderboard' => app(LeaderboardServiceInterface::class)->tryoutBoard($this->tryout, $user, app(TryoutResultServiceInterface::class)->canSeeResult($user)),
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
