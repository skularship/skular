<?php

namespace App\Livewire\Tryout;

use App\Contracts\TryoutCatalogServiceInterface;
use App\Enums\TryoutAttemptStatus;
use App\Enums\TryoutExamType;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * "Try Out" page (route tryout.index). Without ?ujian= it shows one card per
 * exam (IELTS, TOEFL iBT, SAT, TOEFL ITP, Tes Bakat Skolastik) with its number
 * of packages; with ?ujian= it lists that exam's packages with their subtests,
 * total duration, labels (Versi uji / Pro) and the mentee's attempt status
 * (Mulai, Lanjutkan, Lihat hasil).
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
     * Render the Try Out list.
     *
     * @return View The livewire.tryout.index view.
     */
    public function render(TryoutCatalogServiceInterface $catalog): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $all = $catalog->published($user);
        $selected = TryoutExamType::tryFrom($this->exam);
        $tryouts = $selected === null ? $all : $all->filter(fn (Tryout $tryout): bool => $tryout->exam_type === $selected)->values();

        /** @var array<int, TryoutAttempt> $latest */
        $latest = $user->tryoutAttempts()
            ->whereIn('tryout_id', $all->pluck('id')->all())
            ->latest('id')
            ->get()
            ->unique('tryout_id')
            ->keyBy('tryout_id')
            ->all();

        $exams = collect(TryoutExamType::cases())
            ->filter(fn (TryoutExamType $type): bool => $type->isEnabled())
            ->map(fn (TryoutExamType $type): array => [
                'type' => $type,
                'packages' => $all->filter(fn (Tryout $tryout): bool => $tryout->exam_type === $type)->count(),
                'done' => $all->filter(fn (Tryout $tryout): bool => $tryout->exam_type === $type && ($latest[$tryout->id] ?? null)?->isCompleted() === true)->count(),
            ])
            ->values();

        return view('livewire.tryout.index', [
            'selected' => $selected,
            'exams' => $exams,
            'cards' => $tryouts->map(fn (Tryout $tryout): array => [
                'tryout' => $tryout,
                'attempt' => $latest[$tryout->id] ?? null,
                'in_progress' => ($latest[$tryout->id] ?? null)?->status === TryoutAttemptStatus::InProgress,
            ]),
        ]);
    }
}
