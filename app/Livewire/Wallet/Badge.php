<?php

namespace App\Livewire\Wallet;

use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\MissionServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Diamond badge at the top of every mentee page (revisi 2026-12-08; EXP hidden since 2026-12-09). The panel lists today's missions with a
 * "Klaim" button and links to the Diamond shop. The browser reports small actions (a finished game round, looking at
 * Pilihanku) through window event `skular:mission`; MissionServiceInterface caps them on the server.
 */
class Badge extends Component
{
    use CelebratesSmallWins;

    /**
     * Diamond balance shown on the badge (Alpine watches it for the "+n" bubble).
     */
    public int $diamonds = 0;

    /**
     * Total XP shown on the badge.
     */
    public int $xp = 0;

    /**
     * Whether the panel was opened (missions load lazily).
     */
    public bool $opened = false;

    /**
     * Open the panel.
     */
    public function open(): void
    {
        $this->opened = true;
    }

    /**
     * Claim a finished mission.
     */
    public function claim(string $key, MissionServiceInterface $missions): void
    {
        try {
            $result = $missions->claim($this->user(), $key);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', variant: 'info', text: (string) collect($exception->errors())->flatten()->first());

            return;
        }

        if ($result['xp'] === 0) {
            return;
        }

        $found = $result['diamonds'] + $result['bonus'];
        $this->dispatch('sfx', name: $found > 0 ? 'unlock' : 'success');

        if ($result['bonus'] > 0) {
            $this->celebrate(
                title: __('Semua misi hari ini beres!'),
                lines: [__('Kamu dapat :n Diamond. Langka, simpan baik-baik ya.', ['n' => $found])],
                badge: 'sparkles',
                cta: __('Mantap'),
            );
        } elseif ($result['diamonds'] > 0) {
            $this->smallWin(__('Wah, langka! +:n Diamond', ['n' => $result['diamonds']]));
        } else {
            // Revisi 2026-12-09 (Farhan): EXP is not shown to mentees.
            $this->smallWin(__('Misi beres!'));
        }
    }

    /**
     * Claim a reached one-time milestone (revisi 2026-12-10: profiling done before the gift existed).
     */
    public function claimWay(string $key): void
    {
        $added = app(EffortRewardServiceInterface::class)->claimMilestone($this->user(), $key);

        if ($added > 0) {
            $this->dispatch('sfx', name: 'unlock');
            $this->dispatch('wallet-updated');
            $this->smallWin(__('+:n Diamond, mantap!', ['n' => $added]));
        }
    }

    /**
     * A small action reported by the browser (browse | game).
     */
    public function report(string $kind, MissionServiceInterface $missions): void
    {
        if (! in_array($kind, ['browse', 'game'], true)) {
            return;
        }

        $missions->record($this->user(), $kind);
    }

    /**
     * Refresh after another component gave XP or Diamond.
     */
    #[On('wallet-updated')]
    public function refreshWallet(): void
    {
        // Rendering again reads the new numbers.
    }

    /**
     * Render the badge.
     *
     * @return View The livewire.wallet.badge view.
     */
    public function render(MissionServiceInterface $missions): View
    {
        $user = $this->user();
        $summary = $missions->summary($user);
        $this->diamonds = $summary['diamonds'];
        $this->xp = $summary['xp'];

        return view('livewire.wallet.badge', [
            'summary' => $summary,
            'missions' => $this->opened ? $missions->missions($user) : [],
            'earn_ways' => $this->opened ? app(EffortRewardServiceInterface::class)->ways($user) : [],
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
