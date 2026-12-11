<?php

namespace App\Livewire\Tryout;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\TryoutAttemptServiceInterface;
use App\Contracts\TryoutCatalogServiceInterface;
use App\Contracts\TryoutResultServiceInterface;
use App\Enums\TryoutAttemptStatus;
use App\Enums\TryoutDifficulty;
use App\Enums\TryoutExamType;
use App\Enums\TryoutMode;
use App\Exceptions\TryoutNotAvailableException;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * "Try Out" page (route tryout.index). Without ?ujian= it shows one card per
 * exam (IELTS, TOEFL iBT, SAT, TOEFL ITP, Tes Bakat Skolastik) with its number
 * of packages; with ?ujian= it lists that exam's packages with their subtests,
 * total duration, labels (Versi uji / Pro), grouped by difficulty tier Easy / Medium / Pro / Max (revisi
 * 2026-12-11; a tier without a package and the locked Max tier show a "Segera hadir" card), and the mentee's attempt status
 * with its actions (revisi 2026-12-05): Mulai / Lanjutkan, Cek hasil (Pro),
 * "Ulangi Sesi" (free while attempts are left, else coins.retake.tryout
 * Diamond) and "Pelajari soal" (Pro study mode).
 */
#[Title('Try Out')]
class Index extends Component
{
    /**
     * Selected exam (TryoutExamType value) or "" for the exam picker.
     */
    #[Url(as: 'ujian', except: '')]
    public string $exam = '';

    /**
     * "Ulangi Sesi": set the current attempt aside, pay the retake when due, and open the runner of a fresh attempt.
     */
    public function restart(int $tryout_id, TryoutAttemptServiceInterface $attempts, TryoutCatalogServiceInterface $catalog): void
    {
        $tryout = $catalog->published($this->user())->firstWhere('id', $tryout_id);

        if (! $tryout instanceof Tryout) {
            abort(404);
        }

        try {
            $attempt = $attempts->restart($this->user(), $tryout, TryoutMode::Practice);
        } catch (TryoutNotAvailableException $exception) {
            $this->dispatch('toast', variant: 'danger', text: $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            $this->dispatch('toast', variant: 'danger', text: (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->redirectRoute('tryout.runner', ['attempt' => $attempt->id], navigate: false);
    }

    /**
     * Render the Try Out list.
     *
     * @return View The livewire.tryout.index view.
     */
    public function render(TryoutCatalogServiceInterface $catalog, TryoutResultServiceInterface $results, EntitlementServiceInterface $entitlements): View
    {
        $user = $this->user();

        $all = $catalog->published($user);
        $selected = TryoutExamType::tryFrom($this->exam);
        $tryouts = $selected === null ? $all : $all->filter(fn (Tryout $tryout): bool => $tryout->exam_type === $selected)->values();

        /** @var array<int, TryoutAttempt> $latest_completed */
        $latest_completed = $user->tryoutAttempts()
            ->whereIn('tryout_id', $all->pluck('id')->all())
            ->where('status', TryoutAttemptStatus::Completed->value)
            ->latest('id')
            ->get()
            ->unique('tryout_id')
            ->keyBy('tryout_id')
            ->all();

        /** @var array<int, TryoutAttempt> $latest */
        $latest = $user->tryoutAttempts()
            ->whereIn('tryout_id', $all->pluck('id')->all())
            ->latest('id')
            ->get()
            ->unique('tryout_id')
            ->keyBy('tryout_id')
            ->all();

        $cards = $tryouts->map(fn (Tryout $tryout): array => [
            'tryout' => $tryout,
            'attempt' => $latest[$tryout->id] ?? null,
            'completed' => $latest_completed[$tryout->id] ?? null,
            'in_progress' => ($latest[$tryout->id] ?? null)?->status === TryoutAttemptStatus::InProgress,
            // Only worked out for packages the mentee already started (the button shows only there).
            'restart_cost' => isset($latest[$tryout->id]) ? $catalog->restartCost($user, $tryout) : 0,
        ]);

        $exams = collect(TryoutExamType::cases())
            ->filter(fn (TryoutExamType $type): bool => $type->isEnabled())
            ->map(fn (TryoutExamType $type): array => [
                'type' => $type,
                'packages' => $all->filter(fn (Tryout $tryout): bool => $tryout->exam_type === $type)->count(),
                'done' => $all->filter(fn (Tryout $tryout): bool => $tryout->exam_type === $type && ($latest[$tryout->id] ?? null)?->isCompleted() === true)->count(),
                'tiers' => $all->filter(fn (Tryout $tryout): bool => $tryout->exam_type === $type)->map(fn (Tryout $tryout): TryoutDifficulty => $tryout->difficulty)->unique()->values()->all(),
            ])
            ->values();

        return view('livewire.tryout.index', [
            'selected' => $selected,
            'exams' => $exams,
            'can_result' => $results->canSeeResult($user),
            'can_study' => $entitlements->can($user, 'tryout_study'),
            'is_pro' => $entitlements->isPro($user),
            'cards' => $cards,
            // Every tier is listed, also the ones without a package yet: they show as "Segera hadir" (Skular rule:
            // always show what is coming; Max stays locked until the team opens it).
            'tiers' => collect(TryoutDifficulty::cases())->map(fn (TryoutDifficulty $tier): array => [
                'tier' => $tier,
                'cards' => $cards->filter(fn (array $card): bool => $card['tryout']->difficulty === $tier)->values(),
            ]),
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
