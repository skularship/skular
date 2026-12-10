<?php

namespace App\Livewire\Track;

use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Livewire\Concerns\WritesWithAiHelp;
use App\Livewire\Track\Concerns\LoadsOwnApplication;
use App\Models\EssayBlock;
use App\Models\JourneyAiDraft;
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
 * Revisi 2026-12-05: a free canvas mode (the whole essay in one box, the six
 * blocks only as optional guide), real excerpts of passed essays per block,
 * and "Isi dengan AI": once every experience and the benang merah are done,
 * the AI drafts the whole essay from the mentee's facts (stored as a draft
 * with a paraphrase checklist, never as the essay).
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
     * Revisi 2026-12-05 (Farhan): the essay editor is Pro (plans.*.essay). A locked page shows a sample under the
     * Pro cloud and accepts no action.
     */
    #[Locked]
    public bool $pro_locked = false;

    /**
     * Block being written.
     */
    #[Locked]
    public string $active = 'hook';

    /**
     * Editor mode: blocks (six blocks) or canvas (one free box). Stored on the Jalur.
     */
    #[Locked]
    public string $essay_mode = 'blocks';

    /**
     * Whether the AI panel shows a whole-essay draft ("Isi dengan AI").
     */
    #[Locked]
    public bool $full_draft = false;

    /**
     * Paraphrase suggestions of the whole-essay draft.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $ai_suggestions = [];

    /**
     * Open the essay at the first unfinished block.
     *
     * @param  ScholarshipApplication  $application  Route model.
     */
    public function mount(ScholarshipApplication $application): void
    {
        abort_unless($application->user_id === $this->mentee()->id, 404);

        $this->application_id = $application->id;
        $this->pro_locked = ! app(ApplicationAccessServiceInterface::class)->can($this->mentee(), $application, 'essay');

        if ($this->pro_locked) {
            return;
        }

        $this->essay_mode = $application->essay_mode === 'canvas' ? 'canvas' : 'blocks';

        if ($this->essay_mode === 'canvas') {
            $this->loadCanvas($application);

            return;
        }

        $blocks = app(ScholarshipTrackServiceInterface::class)->essayBlocks($application);
        $keys = array_keys((array) config('journey.essay.blocks', []));
        $this->active = collect($keys)->first(fn (string $key): bool => ! (($blocks[$key] ?? null)?->is_done)) ?? ($keys[0] ?? 'hook');
        $this->loadBlock();
    }

    /**
     * A locked (non-Pro) page renders no editor, so any later request is refused: the essay stays Pro on the server.
     */
    public function hydrate(): void
    {
        abort_if($this->pro_locked, 403);
    }

    /**
     * Banyak (Langkah v2): put this block's text from another of the mentee's scholarships into the editor. Nothing
     * is saved and the other scholarship's block is untouched; the mentee adjusts it and saves (rule 9).
     *
     * @param  int  $application_id  Another application of the same mentee.
     */
    public function useFromOther(int $application_id): void
    {
        $other = $this->mentee()->scholarshipApplications()->whereKeyNot($this->application()->id)->whereKey($application_id)->first();

        if ($other === null || $this->essay_mode !== 'blocks') {
            return;
        }

        $body = (string) (app(ScholarshipTrackServiceInterface::class)->essayBlocks($other)[$this->active]->body ?? '');

        if (trim($body) !== '') {
            $this->answer = $body;
            $this->smallWin(__('Teksnya masuk. Sesuaikan dengan beasiswa ini, lalu simpan.'));
        }
    }

    /**
     * Switch block; unsaved text of the current block is kept as a draft first.
     *
     * @param  string  $key  Block key.
     */
    public function selectBlock(string $key): void
    {
        if ($this->essay_mode !== 'blocks' || ! array_key_exists($key, (array) config('journey.essay.blocks', [])) || $key === $this->active) {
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
     * Switch between "Per blok" and "Kanvas bebas"; the current text is kept first, the other mode's text is never
     * overwritten.
     *
     * @param  string  $mode  blocks | canvas.
     */
    public function setMode(string $mode): void
    {
        $mode = $mode === 'canvas' ? 'canvas' : 'blocks';

        if ($mode === $this->essay_mode) {
            return;
        }

        $tracks = app(ScholarshipTrackServiceInterface::class);
        $application = $this->application();

        if ($this->essay_mode === 'canvas') {
            if (trim($this->answer) !== trim((string) $application->essay_canvas)) {
                $tracks->saveEssayCanvas($this->mentee(), $application, $this->answer, $application->essay_canvas_done_at !== null && trim($this->answer) !== '', $this->draft_id);
            }
        } else {
            $saved = $tracks->essayBlocks($application)[$this->active] ?? null;

            if (trim($this->answer) !== '' && trim($this->answer) !== trim((string) $saved?->body)) {
                $this->persist(false);
            }
        }

        $tracks->setEssayMode($this->mentee(), $application, $mode);
        $this->essay_mode = $mode;
        $this->closeFullDraft();
        $application->refresh();

        $mode === 'canvas' ? $this->loadCanvas($application) : $this->loadBlock();
        $this->dispatch('sfx', name: 'select');
    }

    /**
     * "Isi dengan AI": draft the whole essay from the mentee's own facts.
     */
    public function requestFullDraft(): void
    {
        $this->full_draft = false;
        $this->ai_suggestions = [];

        $this->askAi(fn (JourneyAiServiceInterface $ai, User $user) => $ai->draftFullEssay($user, $this->application()));

        if ($this->ai_draft_id !== null) {
            $this->full_draft = true;
            $this->ai_suggestions = (array) (JourneyAiDraft::query()->where('user_id', $this->mentee()->id)->find($this->ai_draft_id)?->facts['suggestions'] ?? []);
        }
    }

    /**
     * Move the whole-essay draft to the canvas so the mentee rewrites it there (it is saved only when the mentee
     * saves, and the Kata-katamu meter follows it).
     */
    public function useFullDraft(): void
    {
        if (! $this->full_draft || $this->ai_draft_id === null) {
            return;
        }

        $draft = JourneyAiDraft::query()->where('user_id', $this->mentee()->id)->find($this->ai_draft_id);

        if (! $draft instanceof JourneyAiDraft) {
            return;
        }

        if ($this->essay_mode !== 'canvas') {
            $this->setMode('canvas');
        }

        $this->answer = $draft->body;
        $this->draft_id = $draft->id;
        $this->meter_source = $draft->body;
        $this->meter_own = $draft->ownText();
        $this->closeFullDraft();
        $this->dispatch('sfx', name: 'next');
    }

    /**
     * Hide the whole-essay draft panel.
     */
    public function closeFullDraft(): void
    {
        if ($this->full_draft) {
            $this->closeAiPanel();
        }

        $this->full_draft = false;
        $this->ai_suggestions = [];
    }

    /**
     * Save the canvas essay (done = the whole essay counts as finished).
     *
     * @param  bool  $done  Mark as finished.
     */
    public function saveCanvas(bool $done = false): void
    {
        try {
            app(ScholarshipTrackServiceInterface::class)->saveEssayCanvas($this->mentee(), $this->application(), $this->answer, $done, $this->draft_id);
        } catch (ValidationException $exception) {
            $this->addError('answer', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->resetErrorBag();
        $this->dispatch('sfx', name: $done ? 'success' : 'tap');

        if ($done) {
            $this->celebrate(
                title: __('Esaimu jadi utuh!'),
                lines: [__('Jujur, ini langkah paling berat dan kamu beresin. Baca sekali lagi besok pagi dengan mata segar, ya.')],
                badge: 'trophy',
            );
        } else {
            $this->smallWin(__('Tersimpan aman.'));
        }
    }

    /**
     * Ask AI to draft the block from Profil Diri.
     */
    public function requestDraft(): void
    {
        $this->full_draft = false;

        $this->askAi(fn (JourneyAiServiceInterface $ai, User $user) => $ai->draftEssayBlock($user, $this->application(), $this->active));
    }

    /**
     * Ask AI to tidy the mentee's text.
     */
    public function requestTidy(): void
    {
        if ($this->essay_mode === 'canvas') {
            $this->ai_error = __('Di kanvas bebas, rapikan per bagian sendiri dulu ya. Rapikan AI tersedia di mode Per blok.');

            return;
        }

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
            $blocks_done = count(array_filter(app(ScholarshipTrackServiceInterface::class)->essayBlocks($this->application()), fn (EssayBlock $block): bool => $block->is_done));

            if ($this->application()->essayFinished($blocks_done)) {
                $this->celebrate(
                    title: __('Enam blok esai beres!'),
                    lines: [__('Anjay, esaimu sudah utuh. Baca sekali lagi dari awal biar alurnya makin nyambung.')],
                    badge: 'trophy',
                );
            } else {
                $this->smallWin(__('Satu blok esai beres!'));
            }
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
     * Load the canvas text into the editor.
     */
    private function loadCanvas(ScholarshipApplication $application): void
    {
        $this->answer = (string) $application->essay_canvas;
        $this->restoreMeter($application->essay_canvas_draft_id);
        $this->answer_mode = 'self';
        $this->resetErrorBag();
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

        if ($this->pro_locked) {
            return view('livewire.track.essay-locked', [
                'application' => $application,
                'blocks' => (array) config('journey.essay.blocks', []),
            ]);
        }
        $content = app(JourneyContentServiceInterface::class);
        $essay = $content->essay();
        $blocks = app(ScholarshipTrackServiceInterface::class)->essayBlocks($application);
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $active = $essay['blocks'][$this->active];

        /** @var array<int, string> $source_keys */
        $source_keys = $active['source_keys'] ?? [];
        $source_texts = [];
        $missing = [];
        $links = [];

        foreach ($source_keys as $key) {
            if ($key === 'jagoan') {
                foreach ($snapshot->champions->take(3) as $experience) {
                    /** @var JourneyExperience $experience */
                    $source_texts[] = $experience->name.': '.$experience->action;
                }

                if ($snapshot->champions->isEmpty()) {
                    $missing[] = __('pilih jagoan');
                    $links[] = ['label' => __('Pilih jagoan'), 'url' => route('journey.index').'#jagoan'];
                }

                continue;
            }

            if ($snapshot->answer($key) !== '') {
                $source_texts[] = $snapshot->answer($key);
            } else {
                $missing[] = (string) ($content->question($key)['title'] ?? $key);
                $links[] = ['label' => __('Isi sekarang'), 'url' => route('journey.question', ['key' => $key])];
            }
        }

        $words = fn (?string $text): int => count(preg_split('/\s+/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $other_words = 0;

        foreach ($this->essay_mode === 'blocks' ? $blocks : [] as $key => $block) {
            if ($key !== $this->active) {
                $other_words += $words($block->body);
            }
        }

        $colors = ['tangerine' => 'var(--color-tangerine)', 'coral' => 'var(--color-coral)', 'honey' => 'var(--color-honey)', 'leaf' => 'var(--color-leaf)', 'sky' => 'var(--color-sky)', 'navy' => 'var(--color-navy)'];

        // Same block already written for another pick: offered as a starting point (useFromOther()).
        $reuse = EssayBlock::query()
            ->whereIn('scholarship_application_id', $user->scholarshipApplications()->whereKeyNot($application->id)->select('id'))
            ->where('block_key', $this->active)
            ->where('body', '!=', '')
            ->with('application.scholarship')
            ->get()
            ->map(fn (EssayBlock $block): array => ['id' => (int) $block->scholarship_application_id, 'name' => (string) $block->application->scholarship->scholarship_name])
            ->all();

        return view('livewire.track.essay', [
            'reuse' => $reuse,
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
            'prereq' => ['ok' => $source_texts !== [], 'missing' => $missing, 'links' => $links],
            'source_texts' => $source_texts,
            'other_words' => $other_words,
            'colors' => $colors,
            'ai_remaining' => app(JourneyAiServiceInterface::class)->remaining($user),
            'content' => $content,
            'full_ready' => app(JourneyAiServiceInterface::class)->fullEssayReadiness($user),
            'real_examples' => (array) config('journey.essay.real_examples.'.$this->active, []),
            'all_examples' => (array) config('journey.essay.real_examples', []),
            'pitfalls' => (array) config('journey.essay.pitfalls', []),
            'paraphrase_checklist' => (array) config('journey.essay.paraphrase_checklist', []),
            'canvas_done' => $application->essay_canvas_done_at !== null,
            'story_doors' => $snapshot->storyDoors(),
        ]);
    }
}
