<?php

namespace App\Livewire\Track;

use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Livewire\Concerns\WritesWithAiHelp;
use App\Livewire\Track\Concerns\LoadsOwnApplication;
use App\Models\EssayBlock;
use App\Models\JourneyExperience;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Essay per block (/jalur/{application}/esai), ESTAFET EsaiView: six blocks
 * with word ranges, material from Profil Diri, quick checks, and AI help.
 *
 * Blocks with sources can be drafted by AI from the mentee's own Profil Diri
 * answers; the Hook is written alone and can be tidied. Either way the mentee
 * rewrites the AI text ("Tulis ulang dengan gayamu") and the "Kata-katamu"
 * meter shows how much is already their own words.
 */
#[Title('Esai')]
class Essay extends Component
{
    use CelebratesSmallWins;
    use LoadsOwnApplication;
    use WritesWithAiHelp;

    /**
     * The mentee's application.
     */
    #[Locked]
    public int $application_id = 0;

    /**
     * Block being written.
     */
    #[Locked]
    public string $active = 'hook';

    /**
     * Open the essay at the first unfinished block.
     *
     * @param  ScholarshipApplication  $application  Route model.
     */
    public function mount(ScholarshipApplication $application): void
    {
        abort_unless($application->user_id === $this->mentee()->id, 404);

        $this->application_id = $application->id;
        $blocks = app(ScholarshipTrackServiceInterface::class)->essayBlocks($application);
        $keys = array_keys((array) config('journey.essay.blocks', []));
        $this->active = collect($keys)->first(fn (string $key): bool => ! (($blocks[$key] ?? null)?->is_done)) ?? ($keys[0] ?? 'hook');
        $this->loadBlock();
    }

    /**
     * Switch block; unsaved text of the current block is kept as a draft first.
     *
     * @param  string  $key  Block key.
     */
    public function selectBlock(string $key): void
    {
        if (! array_key_exists($key, (array) config('journey.essay.blocks', [])) || $key === $this->active) {
            return;
        }

        $saved = app(ScholarshipTrackServiceInterface::class)->essayBlocks($this->application())[$this->active] ?? null;

        if (trim($this->answer) !== '' && trim($this->answer) !== trim((string) $saved?->body)) {
            $this->persist(false);
        }

        $this->active = $key;
        $this->closeAiPanel();
        $this->loadBlock();
    }

    /**
     * Ask AI to draft the block from Profil Diri.
     */
    public function requestDraft(): void
    {
        $this->askAi(fn (JourneyAiServiceInterface $ai, User $user) => $ai->draftEssayBlock($user, $this->application(), $this->active));
    }

    /**
     * Ask AI to tidy the mentee's text.
     */
    public function requestTidy(): void
    {
        $this->askAi(fn (JourneyAiServiceInterface $ai, User $user) => $ai->tidyEssayBlock($user, $this->application(), $this->active, $this->answer));
    }

    /**
     * Save the block (done = mark finished and move to the next one).
     *
     * @param  bool  $done  Mark as finished.
     */
    public function saveBlock(bool $done = false): void
    {
        if (! $this->persist($done)) {
            return;
        }

        $this->dispatch('sfx', name: $done ? 'check' : 'tap');

        if ($done) {
            $this->smallWin(__('Satu blok esai beres!'));
        }

        if ($done) {
            $blocks = app(ScholarshipTrackServiceInterface::class)->essayBlocks($this->application());
            $next = collect(array_keys((array) config('journey.essay.blocks', [])))
                ->map(fn (int|string $key): string => (string) $key)
                ->first(fn (string $key): bool => ! (($blocks[$key] ?? null)?->is_done));

            if ($next !== null && $next !== $this->active) {
                $this->active = $next;
                $this->closeAiPanel();
                $this->loadBlock();
            }
        }
    }

    /**
     * Save the current text.
     */
    private function persist(bool $done): bool
    {
        try {
            app(ScholarshipTrackServiceInterface::class)->saveEssayBlock($this->mentee(), $this->application(), $this->active, $this->answer, $done, $this->draft_id);
        } catch (ValidationException $exception) {
            $this->addError('answer', (string) collect($exception->errors())->flatten()->first());

            return false;
        }

        return true;
    }

    /**
     * Load the saved text of the active block.
     */
    private function loadBlock(): void
    {
        $block = app(ScholarshipTrackServiceInterface::class)->essayBlocks($this->application())[$this->active] ?? null;

        $this->answer = $block instanceof EssayBlock ? (string) $block->body : '';
        $this->restoreMeter($block?->journey_ai_draft_id);
        $this->answer_mode = 'self';
        $this->resetErrorBag();
    }

    /**
     * Render the essay editor.
     *
     * @return View The livewire.track.essay view.
     */
    public function render(): View
    {
        $user = $this->mentee();
        $application = $this->application();
        $content = app(JourneyContentServiceInterface::class);
        $essay = $content->essay();
        $blocks = app(ScholarshipTrackServiceInterface::class)->essayBlocks($application);
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $active = $essay['blocks'][$this->active];

        /** @var array<int, string> $source_keys */
        $source_keys = $active['source_keys'] ?? [];
        $source_texts = [];
        $missing = [];

        foreach ($source_keys as $key) {
            if ($key === 'jagoan') {
                foreach ($snapshot->champions->take(3) as $experience) {
                    /** @var JourneyExperience $experience */
                    $source_texts[] = $experience->name.': '.$experience->action;
                }

                if ($snapshot->champions->isEmpty()) {
                    $missing[] = __('pilih jagoan');
                }

                continue;
            }

            if ($snapshot->answer($key) !== '') {
                $source_texts[] = $snapshot->answer($key);
            } else {
                $missing[] = (string) ($content->question($key)['title'] ?? $key);
            }
        }

        $words = fn (?string $text): int => count(preg_split('/\s+/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $other_words = 0;

        foreach ($blocks as $key => $block) {
            if ($key !== $this->active) {
                $other_words += $words($block->body);
            }
        }

        $colors = ['tangerine' => 'var(--color-tangerine)', 'coral' => 'var(--color-coral)', 'honey' => 'var(--color-honey)', 'leaf' => 'var(--color-leaf)', 'sky' => 'var(--color-sky)', 'navy' => 'var(--color-navy)'];

        return view('livewire.track.essay', [
            'application' => $application,
            'essay' => $essay,
            'blocks' => $blocks,
            'block' => $active,
            'position' => (int) array_search($this->active, array_keys($essay['blocks']), true),
            'range' => [
                (int) round(($active['share'][0] ?? 0) / 100 * $essay['target']),
                (int) round(($active['share'][1] ?? 0) / 100 * $essay['target']),
            ],
            'mode' => $source_keys === [] ? 'M2' : 'M3',
            'prereq' => ['ok' => $source_texts !== [], 'missing' => $missing],
            'source_texts' => $source_texts,
            'other_words' => $other_words,
            'colors' => $colors,
            'ai_remaining' => app(JourneyAiServiceInterface::class)->remaining($user),
            'content' => $content,
        ]);
    }
}
