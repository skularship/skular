<?php

namespace App\Livewire\Journey;

use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Livewire\Concerns\WritesWithAiHelp;
use App\Models\JourneyAiDraft;
use App\Models\JourneyExperience;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One experience, one screen at a time (/kenali-diri/pengalaman/{experience}/{part}),
 * ESTAFET ExperienceView: kategori, info, then Situasi, Tugas, Aksi, Hasil,
 * Pelajaran (the mentee writes or talks first; "Rapikan AI" tidies the story and
 * moves what belongs to a later part there), then a small win screen. "/kenali-diri/pengalaman/baru" reuses an empty experience
 * or starts a new one.
 */
#[Title('Kenali diri')]
class ExperienceEditor extends Component
{
    use CelebratesSmallWins;
    use WritesWithAiHelp;

    /**
     * Screens in order.
     *
     * @var array<int, string>
     */
    public const PARTS = ['kategori', 'info', 'situasi', 'tugas', 'aksi', 'hasil', 'pelajaran'];

    /**
     * The experience being written.
     */
    #[Locked]
    public int $experience_id = 0;

    /**
     * Current screen: a PARTS key or "selesai".
     */
    #[Locked]
    public string $part = 'kategori';

    /**
     * Info form.
     *
     * @var array{name: string, role: string, level: string, stage: string, year: string, status: string}
     */
    public array $info = ['name' => '', 'role' => '', 'level' => '', 'stage' => '', 'year' => '', 'status' => ''];

    /**
     * Whether the level is typed by the mentee ("Lainnya").
     */
    public bool $level_other = false;

    /**
     * Name of the earlier part whose sorted story moved text into this screen (the panel shows it), or ''.
     */
    #[Locked]
    public string $carried_from = '';

    /**
     * Open an experience screen, or start a new experience.
     *
     * @param  JourneyExperience|null  $experience  Route model (null on "baru").
     * @param  string|null  $part  Screen key.
     */
    public function mount(?JourneyExperience $experience = null, ?string $part = null): void
    {
        $journey = app(JourneyServiceInterface::class);
        $user = $this->currentUser();

        if ($experience === null || ! $experience->exists) {
            $empty = JourneyExperience::query()
                ->where('user_id', $user->id)
                ->whereNull('category')
                ->whereNull('name')
                ->whereNull('situation')
                ->latest('id')
                ->first();

            $experience = $empty ?? $journey->createExperience($user);
            $this->redirectRoute('journey.experience', ['experience' => $experience->id, 'part' => 'kategori'], navigate: true);

            return;
        }

        abort_unless($experience->user_id === $user->id, 404);

        $part ??= $experience->nextPart();
        abort_unless(in_array($part, [...self::PARTS, 'selesai'], true), 404);

        $this->experience_id = $experience->id;
        $this->part = $part;
        $this->info = [
            'name' => (string) $experience->name,
            'role' => (string) $experience->role,
            'level' => (string) $experience->level,
            'stage' => (string) $experience->stage,
            'year' => (string) $experience->year,
            'status' => (string) $experience->status,
        ];
        $this->level_other = filled($experience->level) && ! in_array($experience->level, (array) config('journey.levels', []), true);

        if (isset(JourneyExperience::PART_COLUMNS[$part])) {
            $this->answer = $experience->part($part);
            $this->restoreMeter($experience->assist[$part]['ai_draft_id'] ?? null);
            $this->offerCarriedText($experience);
        }
    }

    /**
     * Show the text a "Rapikan AI" on an earlier part moved here, while this part is still empty. It is only offered:
     * the mentee takes it with "Pakai sebagai dasar" and keeps editing before saving.
     */
    private function offerCarriedText(JourneyExperience $experience): void
    {
        if (trim($this->answer) !== '') {
            return;
        }

        $draft = app(JourneyAiServiceInterface::class)->carriedDraft($this->currentUser(), $experience, $this->part);

        if (! $draft instanceof JourneyAiDraft) {
            return;
        }

        $from = (string) ($draft->facts['from'] ?? '');

        $this->ai_draft_id = $draft->id;
        $this->ai_text = $draft->body;
        $this->ai_kind = 'tidy';
        $this->carried_from = (string) (app(JourneyContentServiceInterface::class)->experienceQuestion($from)['name'] ?? $from);
    }

    /**
     * Once the mentee takes a sorted tidy as their base, keep its moved text for the later parts.
     */
    protected function afterUsingAiText(JourneyAiDraft $draft): void
    {
        $this->carried_from = '';

        if ($draft->kind !== 'tidy') {
            return;
        }

        $parts = app(JourneyAiServiceInterface::class)->keepCarriedParts($this->currentUser(), $this->experience(), $draft);

        if ($parts !== []) {
            $content = app(JourneyContentServiceInterface::class);
            $names = collect($parts)->map(fn (string $part): string => (string) ($content->experienceQuestion($part)['name'] ?? $part))->join(', ', ' dan ');

            $this->smallWin(__('Sebagian ceritamu dipindah ke bagian :parts. Nanti tinggal kamu cek.', ['parts' => $names]));
        }
    }

    /**
     * Hide the AI panel (also a moved text the mentee does not want).
     */
    public function closeAiPanel(): void
    {
        $this->ai_draft_id = null;
        $this->ai_text = '';
        $this->ai_kind = '';
        $this->ai_sources = [];
        $this->ai_notes = [];
        $this->ai_error = null;
        $this->carried_from = '';
    }

    /**
     * Save the category and go to the info screen.
     *
     * @param  string  $category  Category key.
     */
    public function pickCategory(string $category): void
    {
        try {
            app(JourneyServiceInterface::class)->saveCategory($this->currentUser(), $this->experience(), $category);
        } catch (ValidationException $exception) {
            $this->addError('category', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->goNext();
    }

    /**
     * Pick the level of the experience.
     *
     * @param  string  $level  A config('journey.levels') value; "Lainnya" opens a text box instead.
     */
    public function setLevel(string $level): void
    {
        $this->level_other = $level === 'Lainnya';
        $this->info['level'] = ! $this->level_other && in_array($level, (array) config('journey.levels', []), true) ? $level : '';
    }

    /**
     * Pick the education stage the experience happened in (tap again to clear).
     *
     * @param  string  $stage  A config('journey.stages') value.
     */
    public function setStage(string $stage): void
    {
        $valid = in_array($stage, (array) config('journey.stages', []), true);
        $this->info['stage'] = $valid && $this->info['stage'] !== $stage ? $stage : '';
    }

    /**
     * Pick the status of the experience.
     *
     * @param  string  $status  A config('journey.statuses') value.
     */
    public function setStatus(string $status): void
    {
        $this->info['status'] = in_array($status, (array) config('journey.statuses', []), true) ? $status : '';
    }

    /**
     * Save name, role, level, year and status.
     */
    public function saveInfo(): void
    {
        $this->resetErrorBag();

        try {
            app(JourneyServiceInterface::class)->saveInfo($this->currentUser(), $this->experience(), $this->info);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, (string) ($messages[0] ?? ''));
            }

            return;
        }

        $this->goNext();
    }

    /**
     * Ask AI to tidy and sort the mentee's own story for this STAR+L part (moved text goes to later parts).
     */
    public function requestTidy(): void
    {
        $this->askAi(fn (JourneyAiServiceInterface $ai, User $user) => $ai->tidyExperiencePart($user, $this->experience(), $this->part, $this->answer));
    }

    /**
     * Not used on experience screens (no M3), kept for the shared answer card.
     */
    public function requestDraft(): void
    {
        $this->ai_error = __('Bagian ini ditulis sendiri ya.');
    }

    /**
     * Save the current STAR+L part and continue.
     */
    public function save(): void
    {
        try {
            app(JourneyServiceInterface::class)->savePart($this->currentUser(), $this->experience(), $this->part, $this->answer, $this->draft_id);
        } catch (ValidationException $exception) {
            $this->addError('answer', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: 'success');

        if ($this->part === self::PARTS[count(self::PARTS) - 1]) {
            $this->celebrateExperience();
        } else {
            $this->smallWin($this->cheer());
        }

        $this->goNext();
    }

    /**
     * Skip an optional part ("Nanti").
     */
    public function skip(): void
    {
        $question = app(JourneyContentServiceInterface::class)->experienceQuestion($this->part);

        if ($question['optional'] ?? false) {
            if ($this->part === self::PARTS[count(self::PARTS) - 1]) {
                $this->celebrateExperience();
            }

            $this->goNext();
        }
    }

    /**
     * A random playful line for the small win after a part (config('journey.cheers')).
     */
    private function cheer(): string
    {
        $cheers = array_values(array_filter((array) config('journey.cheers', []), 'is_string'));

        return $cheers === [] ? __('Ceritamu makin lengkap!') : $cheers[array_rand($cheers)];
    }

    /**
     * Open the full-screen celebration once the last STAR+L screen is done: personal, playful, no score.
     */
    private function celebrateExperience(): void
    {
        $user = $this->currentUser();
        $experience = $this->experience();
        $done = app(JourneyServiceInterface::class)->snapshot($user)->complete_count;
        $min = (int) config('journey.min_experiences', 5);
        $first_name = (string) str($user->name)->before(' ');

        $this->celebrate(
            title: __('Anjay, pengalaman ke-:count beres!', ['count' => max(1, $done)]),
            lines: [
                __('Jujur, cerita ":name" ini bahan esai yang kuat, :first.', ['name' => str((string) $experience->name)->limit(48), 'first' => $first_name]),
                $done >= $min
                    ? __('Bhap! Jagoan udah kebuka. Makin banyak cerita, makin kuat esaimu, gas tambah lagi!')
                    : __('Asek, tinggal :left lagi buat buka pilih jagoan.', ['left' => $min - $done]),
            ],
            badge: 'star',
            cta: __('Gas lanjut!'),
        );
    }

    /**
     * Load the mentee's experience.
     */
    private function experience(): JourneyExperience
    {
        return app(JourneyServiceInterface::class)->experience($this->currentUser(), $this->experience_id);
    }

    /**
     * Go to the next screen (or the win screen).
     */
    private function goNext(): void
    {
        $index = array_search($this->part, self::PARTS, true);
        $next = is_int($index) ? (self::PARTS[$index + 1] ?? 'selesai') : 'selesai';

        $this->redirectRoute('journey.experience', ['experience' => $this->experience_id, 'part' => $next], navigate: true);
    }

    /**
     * Render the current screen.
     *
     * @return View The livewire.journey.experience view.
     */
    public function render(): View
    {
        $content = app(JourneyContentServiceInterface::class);
        $user = $this->currentUser();

        if ($this->experience_id === 0) {
            return view('livewire.journey.experience', ['experience' => null]);
        }

        $experience = $this->experience();
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $index = array_search($this->part, self::PARTS, true);
        $index = is_int($index) ? $index : count(self::PARTS);
        $question = isset(JourneyExperience::PART_COLUMNS[$this->part]) ? $content->experienceQuestion($this->part) : [];
        $next_name = self::PARTS[$index + 1] ?? null;

        return view('livewire.journey.experience', [
            'experience' => $experience,
            'snapshot' => $snapshot,
            'question' => $question,
            'categories' => $content->categories(),
            'levels' => (array) config('journey.levels', []),
            'stages' => (array) config('journey.stages', []),
            'statuses' => (array) config('journey.statuses', []),
            'center' => __('Langkah :index dari :total', ['index' => min($index + 1, count(self::PARTS)), 'total' => count(self::PARTS)]),
            'back' => $index > 0 && $index < count(self::PARTS)
                ? route('journey.experience', ['experience' => $experience->id, 'part' => self::PARTS[$index - 1]])
                : route('journey.index'),
            'save_label' => $next_name !== null
                ? __('Lanjut ke :part', ['part' => mb_strtolower((string) ($content->experienceQuestion($next_name)['name'] ?? $next_name))])
                : __('Selesai'),
            'tone' => match ($this->part) {
                'situasi', 'tugas' => 'coral',
                'aksi' => 'sky',
                'hasil' => 'leaf',
                'pelajaran' => 'honey',
                default => 'sky',
            },
            'min' => (int) config('journey.min_experiences', 5),
            'ai_remaining' => isset(JourneyExperience::PART_COLUMNS[$this->part]) ? app(JourneyAiServiceInterface::class)->remaining($user) : 0,
            'xp_streak' => app(XpServiceInterface::class)->streak($user),
            'content' => $content,
        ]);
    }
}
