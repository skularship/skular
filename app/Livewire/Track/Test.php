<?php

namespace App\Livewire\Track;

use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Livewire\Track\Concerns\LoadsOwnApplication;
use App\Models\ScholarshipApplication;
use App\Support\LanguageScore;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Language test plan of one track (/jalur/{application}/tes), ESTAFET TesView:
 * a backwards plan from the deadline and the mentee's score, which marks the
 * "Sertifikat tes bahasa" berkas as ready.
 */
#[Title('Tes bahasa')]
class Test extends Component
{
    use CelebratesSmallWins;
    use LoadsOwnApplication;

    /**
     * The mentee's application.
     */
    #[Locked]
    public int $application_id = 0;

    /**
     * Score as typed.
     */
    public string $score = '';

    /**
     * Shown inside its Daftar step sheet (P3 2026-12-08, objektif 1): no page hero, no bottom bar.
     */
    #[Locked]
    public bool $inline = false;

    /**
     * Open the plan.
     *
     * @param  ScholarshipApplication  $application  Route model.
     */
    public function mount(ScholarshipApplication $application): void
    {
        abort_unless($application->user_id === $this->mentee()->id, 404);

        $this->application_id = $application->id;
        $this->score = (string) $application->test_score;

        // Banyak (Langkah v2): an empty score starts from the mentee's latest score on another pick. It is only a
        // suggestion in the form; this application keeps nothing until the mentee saves (rule 9).
        if (trim($this->score) === '') {
            $this->score = (string) $this->mentee()->scholarshipApplications()
                ->whereKeyNot($application->id)
                ->whereNotNull('test_score')->where('test_score', '!=', '')
                ->latest('updated_at')
                ->value('test_score');
        }
    }

    /**
     * Save the score.
     */
    public function save(): void
    {
        try {
            app(ScholarshipTrackServiceInterface::class)->saveTestScore($this->mentee(), $this->application(), $this->score);
        } catch (ValidationException $exception) {
            $this->addError('score', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: 'success');
        $this->dispatch('daftar-refresh');
        $this->smallWin(__('Skor tesmu tercatat!'));
    }

    /**
     * Render the plan.
     *
     * @return View The livewire.track.test view.
     */
    public function render(): View
    {
        $application = $this->application();

        // Revisi 2026-12-10: the minimum score this scholarship asks for, and whether the saved score reaches it.
        $minimums = $application->scholarship->languageMinimums();
        $known = array_intersect_key(LanguageScore::parse($application->test_score), $minimums);

        return view('livewire.track.test', [
            'application' => $application,
            'plan' => app(JourneyContentServiceInterface::class)->testPlan(),
            'saved' => filled($application->test_score),
            'target' => $minimums === [] ? null : LanguageScore::line($minimums),
            'target_met' => $known === [] ? null : collect($known)->contains(fn (float $score, string $key): bool => $score >= $minimums[$key]),
        ]);
    }
}
