<?php

namespace App\Livewire\Track;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Enums\ApplicationStatus;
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
        $this->confirming = false;
        $this->dispatch('sfx', name: 'success');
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
            ['key' => 'wawancara', 'title' => __('Latihan wawancara'), 'note' => $essay_done >= $essay_total ? __('Pakai cerita jagoanmu') : __('Terbuka setelah esai'), 'value' => 0, 'label' => '', 'tone' => 'brand', 'url' => null, 'icon' => 'lock-closed'],
        ];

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
            'passed' => ($results[end($stages) ?: ''] ?? '') === 'lolos',
            'failed' => in_array('tidak', $results, true),
            'next_url' => $ready < count($berkas) ? route('jalur.berkas', $application) : route('jalur.esai', $application),
            'next_label' => $ready < count($berkas) ? __('Lanjutkan checklist') : __('Tulis esai'),
            'is_pro' => app(EntitlementServiceInterface::class)->can($user, 'checklist'),
        ]);
    }
}
