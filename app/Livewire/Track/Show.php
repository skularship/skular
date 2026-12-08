<?php

namespace App\Livewire\Track;

use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Data\JourneySnapshot;
use App\Enums\ApplicationResult;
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
        // "Bukti prestasi" follows the story steps, which never gate the path (Langkah v2), so it is not counted.
        $berkas = array_values(array_filter($tracks->berkas($application, $snapshot->profile_complete), fn (array $item): bool => $item['id'] !== 'prestasi' && $item['type'] !== 'khusus'));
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
            ['key' => 'berkas', 'title' => __('Persiapkan berkasnya'), 'note' => __('Sebagian terisi otomatis'), 'value' => $berkas === [] ? 0 : (int) round($ready / count($berkas) * 100), 'label' => $ready.'/'.count($berkas), 'tone' => 'brand', 'url' => route('jalur.berkas', $application), 'icon' => null],
            ['key' => 'esai', 'title' => __('Esai'), 'note' => __('Bahan dari ceritamu'), 'value' => $essay_total === 0 ? 0 : (int) round($essay_done / $essay_total * 100), 'label' => $essay_done.'/'.$essay_total, 'tone' => 'teal', 'url' => route('jalur.esai', $application), 'icon' => null],
            ['key' => 'tes', 'title' => __('Tes bahasa'), 'note' => __('Jadwal mundur dari tenggat'), 'value' => filled($application->test_score) ? 100 : 15, 'label' => filled($application->test_score) ? 'OK' : '', 'tone' => 'leaf', 'url' => route('jalur.tes', $application), 'icon' => 'clock'],
            // Langkah v2: never locked; only AI help per question keeps its prerequisites (with solution links).
            ['key' => 'wawancara', 'title' => __('Latihan wawancara'), 'note' => __('Pakai cerita jagoanmu'), 'value' => $this->interviewPercent($snapshot), 'label' => $this->interviewPercent($snapshot) > 0 ? $this->interviewPercent($snapshot).'%' : '', 'tone' => 'brand', 'url' => route('journey.step', ['step' => 'l5']), 'icon' => null],
        ];

        // Only the selection steps this scholarship asks for (scholarships.requires_* or a written stage of that
        // kind), in the scholarship's own order when its stages are written (Langkah v2, same rule as Daftar).
        $scholarship = $application->scholarship;
        $stage_order = [];

        foreach ($scholarship->steps()->get(['kind', 'position']) as $written) {
            $stage_order[$written->kind->value] ??= $written->position;
        }

        $steps = array_values(array_filter($steps, fn (array $step): bool => match ($step['key']) {
            'esai' => $scholarship->requires_essay || isset($stage_order['esai']),
            'tes' => $scholarship->requires_language_test || isset($stage_order['tes']),
            'wawancara' => $scholarship->requires_interview || isset($stage_order['wawancara']),
            default => true,
        }));
        $default_order = array_flip(array_column($steps, 'key'));
        // Berkas always leads, as on Daftar; the selection steps follow the written order.
        usort($steps, fn (array $a, array $b): int => [$a['key'] === 'berkas' ? -1 : ($stage_order[$a['key']] ?? PHP_INT_MAX), $default_order[$a['key']]]
            <=> [$b['key'] === 'berkas' ? -1 : ($stage_order[$b['key']] ?? PHP_INT_MAX), $default_order[$b['key']]]);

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
            // The stored final result wins, so a stage list that changed later never hides an acceptance (aturan 9).
            'passed' => $application->result === ApplicationResult::Accepted || ($results[end($stages) ?: ''] ?? '') === 'lolos',
            'failed' => in_array('tidak', $results, true),
            ...$this->nextStep($application, $steps),
            'is_pro' => app(EntitlementServiceInterface::class)->can($user, 'checklist'),
        ]);
    }

    /**
     * The primary button: always the first step that is not done yet, in path order (revisi 2026-12-06, Langkah v2:
     * the scholarship's own stage order), so the mentee never has to go back to Daftar to find out what is next.
     * When everything is done it points at the Paket Daftar, then at submit.
     *
     * @param  array<int, array{key: string, value: int, url: string|null}>  $steps  The ordered steps of this page.
     * @return array{next_url: string|null, next_label: string}
     */
    private function nextStep(ScholarshipApplication $application, array $steps): array
    {
        $labels = [
            'berkas' => __('Lanjut: beresin berkas'),
            'esai' => __('Lanjut: tulis esai'),
            'tes' => __('Lanjut: siapkan skor bahasa'),
            'wawancara' => __('Lanjut: latihan wawancara'),
        ];

        foreach ($steps as $step) {
            if ($step['value'] < 100 && $step['url'] !== null && isset($labels[$step['key']])) {
                return ['next_url' => $step['url'], 'next_label' => $labels[$step['key']]];
            }
        }

        return $application->exported_at === null
            ? ['next_url' => route('jalur.paket', $application), 'next_label' => __('Lanjut: ambil Paket Daftar')]
            : ['next_url' => null, 'next_label' => __('Semua siap, gas submit!')];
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
