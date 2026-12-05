<?php

namespace App\Livewire\Tryout;

use App\Contracts\TryoutResultServiceInterface;
use App\Data\TryoutReviewItemData;
use App\Exceptions\TryoutReviewLockedException;
use App\Models\Tryout;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Study mode of a Try Out (route tryout.study, Pro, revisi 2026-12-05): every
 * published question of the package with its key, explanation and source
 * (passage / audio + script), without taking the test. Gratis sees a locked
 * page; the key never reaches a Gratis browser (TryoutResultService::study()).
 */
#[Title('Pelajari soal Try Out')]
class Study extends Component
{
    #[Locked]
    public int $tryout_id;

    /**
     * Subtest filter: "" (all) or a TryoutSkill value of this Try Out.
     */
    #[Url(as: 'subtes', except: '')]
    public string $skill = '';

    /**
     * Load a published Try Out.
     */
    public function mount(Tryout $tryout): void
    {
        abort_unless($tryout->status->isPublished(), 404);

        $this->tryout_id = $tryout->id;
    }

    /**
     * Render the questions, or the locked page for Gratis.
     *
     * @return View The livewire.tryout.study view.
     */
    public function render(TryoutResultServiceInterface $results): View
    {
        $tryout = Tryout::query()->findOrFail($this->tryout_id);
        $locked = false;
        /** @var Collection<int, TryoutReviewItemData> $items */
        $items = collect();

        try {
            $items = $results->study($this->user(), $tryout);
        } catch (TryoutReviewLockedException) {
            $locked = true;
        }

        return view('livewire.tryout.study', [
            'tryout' => $tryout,
            'locked' => $locked,
            'skills' => $items->mapWithKeys(fn (TryoutReviewItemData $item): array => [$item->skill => $item->skill_label])->all(),
            'items' => $items->when($this->skill !== '', fn (Collection $rows): Collection => $rows->where('skill', $this->skill))->values(),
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
