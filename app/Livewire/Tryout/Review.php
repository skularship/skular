<?php

namespace App\Livewire\Tryout;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\TryoutAttemptServiceInterface;
use App\Contracts\TryoutResultServiceInterface;
use App\Data\TryoutReviewItemData;
use App\Enums\ActivityName;
use App\Enums\TryoutAttemptStatus;
use App\Exceptions\TryoutReviewLockedException;
use App\Models\TryoutAttempt;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pro review of a finished attempt (route tryout.review): every question of
 * every subtest (unanswered and never-reached ones too) with the mentee's
 * answer, the key, the explanation and the passage/audio/transcript of its
 * block (Writing/Speaking: the outline), a number grid per subtest coloured
 * by result, filters (subtest; benar/salah/kosong) and "Tanya mentor soal ini".
 * Gratis sees a locked page; the key never reaches the HTML.
 */
#[Title('Pembahasan Try Out')]
class Review extends Component
{
    #[Locked]
    public int $attempt_id;

    /**
     * Subtest filter: "" (all) or a TryoutSkill value of this attempt.
     */
    #[Url(as: 'subtes', except: '')]
    public string $skill = '';

    /**
     * Result filter: "" (all), "salah" (answered wrong), "kosong" (not answered) or "benar".
     */
    #[Url(as: 'tampil', except: '')]
    public string $show = '';

    /**
     * Load the mentee's own finished attempt.
     */
    public function mount(TryoutAttempt $attempt, ActivityTrackerInterface $tracker, TryoutAttemptServiceInterface $attempts): void
    {
        abort_unless($attempt->isOwnedBy($this->user()), 403);
        abort_if($attempt->status === TryoutAttemptStatus::InProgress, 404);

        $this->attempt_id = $attempt->id;

        // Older attempts dropped unanswered questions; give them back so every question can be reviewed.
        $attempts->fillReviewSlots($attempt);

        $tracker->track(ActivityName::TryoutReviewOpened, ['tryout_attempt_id' => $attempt->id], $this->user());
    }

    /**
     * Render the review, or the locked page for Gratis.
     *
     * @return View The livewire.tryout.review view.
     */
    public function render(TryoutResultServiceInterface $results): View
    {
        $attempt = TryoutAttempt::query()->with('tryout')->findOrFail($this->attempt_id);
        abort_unless($attempt->isOwnedBy($this->user()), 403);

        $locked = false;
        /** @var Collection<int, TryoutReviewItemData> $items */
        $items = collect();

        try {
            $items = $results->review($this->user(), $attempt);
        } catch (TryoutReviewLockedException) {
            $locked = true;
        }

        $all = $items;
        $in_skill = $items->when($this->skill !== '', fn (Collection $rows): Collection => $rows->where('skill', $this->skill))->values();
        $items = $in_skill
            ->when(in_array($this->show, ['benar', 'salah', 'kosong'], true), fn (Collection $rows): Collection => $rows->filter(fn (TryoutReviewItemData $item): bool => self::statusOf($item) === $this->show))
            ->values();

        $counts = ['benar' => 0, 'salah' => 0, 'kosong' => 0];

        foreach ($in_skill as $item) {
            $status = self::statusOf($item);

            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return view('livewire.tryout.review', [
            'attempt' => $attempt,
            'locked' => $locked,
            // A review bought with Diamond opens the key and explanation only; the AI mentor stays Pro.
            'can_mentor' => app(EntitlementServiceInterface::class)->can($this->user(), 'tryout_mentor'),
            'items' => $items,
            'total' => $in_skill->count(),
            'counts' => $counts,
            'grid' => $in_skill->groupBy('skill')->map(fn (Collection $rows): array => [
                'label' => (string) $rows->first()?->skill_label,
                'items' => $rows->map(fn (TryoutReviewItemData $item): array => [
                    'sequence' => $item->sequence,
                    'status' => self::statusOf($item),
                    'anchor' => self::anchorOf($item),
                ])->values()->all(),
            ])->all(),
            'skills' => $all->mapWithKeys(fn (TryoutReviewItemData $item): array => [$item->skill => $item->skill_label])->all(),
        ]);
    }

    /**
     * Jump to one question from the number grid: clear the result filter so the card is on the page.
     */
    public function jump(): void
    {
        $this->show = '';
    }

    /**
     * Result of one question: benar, salah, kosong (not answered) or esai (Writing/Speaking, no key).
     */
    public static function statusOf(TryoutReviewItemData $item): string
    {
        if ($item->is_productive) {
            return 'esai';
        }

        if (! $item->answered) {
            return 'kosong';
        }

        return $item->is_correct ? 'benar' : 'salah';
    }

    /**
     * HTML id of a question card, the target of the number grid.
     */
    public static function anchorOf(TryoutReviewItemData $item): string
    {
        return 'soal-'.$item->skill.'-'.$item->sequence;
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
