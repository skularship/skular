<?php

namespace App\Livewire\Track;

use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Enums\ApplicationResult;
use App\Enums\ApplicationStatus;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Submitting and the results of one Jalur, shown inside their dropdowns on Daftar (2 halaman, keputusan Farhan
 * 2026-12-08; /jalur/{application} only redirects there). Part "kirim": the mentee submits on the official site and
 * Skular records "Aku sudah submit". Part "hasil" (the last step, after the stages that follow submitting): the result
 * of each stage (stage names from ScholarshipTrackService::stages()).
 */
class Show extends Component
{
    use CelebratesSmallWins;

    /**
     * The mentee's application.
     */
    #[Locked]
    public int $application_id = 0;

    /**
     * Which part this dropdown shows: kirim | hasil.
     */
    #[Locked]
    public string $part = 'kirim';

    /**
     * "Aku sudah submit" asks once more before saving.
     */
    public bool $confirming = false;

    /**
     * Open the track; other mentees' applications are 404.
     *
     * @param  ScholarshipApplication  $application  Route model.
     * @param  string  $part  kirim | hasil.
     */
    public function mount(ScholarshipApplication $application, string $part = 'kirim'): void
    {
        abort_unless($application->user_id === $this->user()->id, 404);

        $this->application_id = $application->id;
        $this->part = $part === 'hasil' ? 'hasil' : 'kirim';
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
        $this->dispatch('daftar-refresh');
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
        $this->dispatch('daftar-refresh');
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
     * Render the submit card (kirim) or the result card (hasil).
     *
     * @return View The livewire.track.show view.
     */
    public function render(): View
    {
        $application = $this->application();
        $tracks = app(ScholarshipTrackServiceInterface::class);
        $snapshot = app(JourneyServiceInterface::class)->snapshot($this->user());
        // "Bukti prestasi" follows the story steps, which never gate the path (Langkah v2), so it is not counted.
        $berkas = array_values(array_filter($tracks->berkas($application, $snapshot->profile_complete), fn (array $item): bool => $item['id'] !== 'prestasi' && $item['type'] !== 'khusus'));
        $ready = count(array_filter($berkas, fn (array $item): bool => $item['status'] === 'siap'));
        $stages = $tracks->stages($application);
        $results = $tracks->stageResults($application);

        return view('livewire.track.show', [
            'part' => $this->part,
            'application' => $application,
            'scholarship' => $application->scholarship,
            'stages' => $stages,
            'results' => $results,
            'submitted' => in_array($application->status, [ApplicationStatus::Submitted, ApplicationStatus::ResultReported], true),
            // Revisi 2026-12-06: "Aku sudah submit" is always open; missing berkas is only a suggestion.
            'berkas_left' => max(0, count($berkas) - $ready),
            // The stored final result wins, so a stage list that changed later never hides an acceptance (aturan 9).
            'passed' => $application->result === ApplicationResult::Accepted || ($results[end($stages) ?: ''] ?? '') === 'lolos',
            'failed' => in_array('tidak', $results, true),
        ]);
    }
}
