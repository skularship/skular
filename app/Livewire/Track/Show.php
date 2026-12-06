<?php

namespace App\Livewire\Track;

use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Data\JourneySnapshot;
use App\Enums\ApplicationStatus;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One scholarship track (/jalur/{application}), ESTAFET JalurView: ticket with
 * the selection stages, the steps for this scholarship (berkas, esai, tes) and
 * the submit/report card. The mentee submits on the official site; Skular only
 * records "Aku sudah submit" and the result of each stage.
 */
#[Title('Jalur beasiswa')]
class Show extends Component
{
    use CelebratesSmallWins;

    /**
     * The mentee's application.
     */
    #[Locked]
    public int $application_id = 0;

    /**
     * "Aku sudah submit" asks once more before saving.
     */
    public bool $confirming = false;

    /**
     * Open the track; other mentees' applications are 404.
     *
     * @param  ScholarshipApplication  $application  Route model.
     */
    public function mount(ScholarshipApplication $application): void
    {
        abort_unless($application->user_id === $this->user()->id, 404);

        $this->application_id = $application->id;
    }

    /**
     * Record that the mentee submitted on the official site.
     */
    public function submit(): void
    {
        $application = $this->application();

        try {
            app(ScholarshipApplicationServiceInterface::class)->confirmSubmission($this->user(), $application, null, null);
        } catch (ValidationException $exception) {
            $this->addError('submit', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        app(XpServiceInterface::class)->award($this->user(), 'submitted:'.$application->id, (int) config('journey.xp.submitted', 50));
        app(EffortRewardServiceInterface::class)->rewardMilestone($this->user(), 'submitted', (string) $application->id);
        $this->confirming = false;
        $this->dispatch('sfx', name: 'success');
        $this->smallWin(__('Pendaftaranmu tercatat. Semoga lolos!'));
    }

    /**
     * Report the result of one selection stage.
     *
     * @param  string  $stage  Stage name.
     * @param  string  $outcome  lolos | tidak.
     */
    public function report(string $stage, string $outcome): void
    {
        try {
            app(ScholarshipTrackServiceInterface::class)->reportStage($this->user(), $this->application(), $stage, $outcome);
        } catch (ValidationException $exception) {
            $this->addError('submit', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: $outcome === 'lolos' ? 'success' : 'select');
    }

    /**
     * The mentee's application with its scholarship.
     */
    private function application(): ScholarshipApplication
    {
        return ScholarshipApplication::query()
            ->with('scholarship')
            ->where('user_id', $this->user()->id)
            ->findOrFail($this->application_id);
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

    /**
     * Render the track.
     *
     * @return View The livewire.track.show view.
     */
    public function render(): View
    {
        $user = $this->user();
        $application = $this->application();
        $tracks = app(ScholarshipTrackServiceInterface::class);
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $berkas = $tracks->berkas($application, $snapshot->profile_complete);
        $ready = count(array_filter($berkas, fn (array $item): bool => $item['status'] === 'siap'));
        $blocks = $tracks->essayBlocks($application);
        $essay_total = count((array) config('journey.essay.blocks', []));
        $essay_done = count(array_filter($blocks, fn ($block): bool => $block->is_done));
        $essay_done = $application->essay_canvas_done_at !== null ? $essay_total : $essay_done;
        $stages = $tracks->stages($application);
        $results = $tracks->stageResults($application);
        $submitted = in_array($application->status, [ApplicationStatus::Submitted, ApplicationStatus::ResultReported], true);

        $stage_index = 0;

        if ($submitted) {
            $stage_index = count($stages);

            foreach ($stages as $index => $stage) {
                if (($results[$stage] ?? '') !== 'lolos') {
                    $stage_index = $index;
                    break;
                }
            }
        }

        $steps = [
            ['key' => 'berkas', 'title' => __('Checklist berkas'), 'note' => __('Sebagian terisi otomatis'), 'value' => $berkas === [] ? 0 : (int) round($ready / count($berkas) * 100), 'label' => $ready.'/'.count($berkas), 'tone' => 'brand', 'url' => route('jalur.berkas', $application), 'icon' => null],
            ['key' => 'esai', 'title' => __('Esai'), 'note' => __('Bahan dari Profil Diri'), 'value' => $essay_total === 0 ? 0 : (int) round($essay_done / $essay_total * 100), 'label' => $essay_done.'/'.$essay_total, 'tone' => 'teal', 'url' => route('jalur.esai', $application), 'icon' => null],
            ['key' => 'tes', 'title' => __('Tes bahasa'), 'note' => __('Jadwal mundur dari tenggat'), 'value' => filled($application->test_score) ? 100 : 15, 'label' => filled($application->test_score) ? 'OK' : '', 'tone' => 'leaf', 'url' => route('jalur.tes', $application), 'icon' => 'clock'],
            ['key' => 'wawancara', 'title' => __('Latihan wawancara'), 'note' => $snapshot->l3a_done ? __('Pakai cerita jagoanmu') : __('Terbuka setelah Arah'), 'value' => $this->interviewPercent($snapshot), 'label' => $snapshot->l3a_done ? $this->interviewPercent($snapshot).'%' : '', 'tone' => 'brand', 'url' => $snapshot->l3a_done ? route('journey.question', ['key' => 'wawancara.perkenalan']) : null, 'icon' => $snapshot->l3a_done ? null : 'lock-closed'],
        ];

        // Only the selection steps this scholarship asks for (scholarships.requires_*).
        $scholarship = $application->scholarship;
        $steps = array_values(array_filter($steps, fn (array $step): bool => match ($step['key']) {
            'esai' => $scholarship->requires_essay,
            'tes' => $scholarship->requires_language_test,
            'wawancara' => $scholarship->requires_interview,
            default => true,
        }));

        return view('livewire.track.show', [
            'application' => $application,
            'scholarship' => $application->scholarship,
            'snapshot' => $snapshot,
            'steps' => $steps,
            'stages' => $stages,
            'results' => $results,
            'stage_index' => $stage_index,
            'submitted' => $submitted,
            'ready_to_submit' => $berkas !== [] && $ready === count($berkas),
            // Revisi 2026-12-06: "Aku sudah submit" is always open; missing berkas is only a suggestion.
            'berkas_left' => max(0, count($berkas) - $ready),
            'passed' => ($results[end($stages) ?: ''] ?? '') === 'lolos',
            'failed' => in_array('tidak', $results, true),
            ...$this->nextStep($application, $berkas === [] || $ready < count($berkas), $essay_done < $essay_total, $snapshot->l3a_done, $this->interviewPercent($snapshot)),
            'is_pro' => app(EntitlementServiceInterface::class)->can($user, 'checklist'),
        ]);
    }

    /**
     * The primary button: always the first step that is not done yet, in path order (revisi 2026-12-06), so the
     * mentee never has to go back to Daftar to find out what is next. When everything is done it points at submit.
     *
     * @return array{next_url: string|null, next_label: string}
     */
    private function nextStep(ScholarshipApplication $application, bool $berkas_open, bool $essay_open, bool $l3a_done, int $interview_percent): array
    {
        $scholarship = $application->scholarship;

        return match (true) {
            $berkas_open => ['next_url' => route('jalur.berkas', $application), 'next_label' => __('Lanjut: beresin berkas')],
            $scholarship->requires_essay && $essay_open => ['next_url' => route('jalur.esai', $application), 'next_label' => __('Lanjut: tulis esai')],
            $scholarship->requires_language_test && blank($application->test_score) => ['next_url' => route('jalur.tes', $application), 'next_label' => __('Lanjut: siapkan skor bahasa')],
            $scholarship->requires_interview && $l3a_done && $interview_percent < 100 => ['next_url' => route('journey.question', ['key' => 'wawancara.perkenalan']), 'next_label' => __('Lanjut: latihan wawancara')],
            $scholarship->requires_interview && ! $l3a_done => ['next_url' => route('journey.index'), 'next_label' => __('Lanjut: isi Arah dulu')],
            $application->exported_at === null => ['next_url' => route('jalur.paket', $application), 'next_label' => __('Lanjut: ambil Paket Daftar')],
            default => ['next_url' => null, 'next_label' => __('Semua siap, gas submit!')],
        };
    }

    /**
     * Share of the interview practice questions the mentee answered.
     *
     * @return int 0-100.
     */
    private function interviewPercent(JourneySnapshot $snapshot): int
    {
        $progress = $snapshot->step_progress['l5'] ?? ['done' => 0, 'total' => 0];

        return $progress['total'] > 0 ? (int) floor($progress['done'] / $progress['total'] * 100) : 0;
    }
}
