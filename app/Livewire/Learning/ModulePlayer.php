<?php

namespace App\Livewire\Learning;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\CvServiceInterface;
use App\Contracts\ModuleFeedbackServiceInterface;
use App\Contracts\ModuleOutlineServiceInterface;
use App\Contracts\PracticeSubmissionServiceInterface;
use App\Contracts\ProgressServiceInterface;
use App\Data\CvSectionData;
use App\Data\ModuleProgressData;
use App\Data\PracticeFieldData;
use App\Enums\ActivityName;
use App\Enums\AiFeedbackStatus;
use App\Enums\CheckpointStatus;
use App\Enums\FeedbackDifficulty;
use App\Enums\PracticeFieldType;
use App\Models\Module;
use App\Models\PracticeForm;
use App\Models\QuickQuestion;
use App\Models\User;
use App\Models\UserPracticeResponse;
use App\Services\ModuleFeedbackService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Plays a single module through the Skular learning loop:
 * pembukaan → praktik (video + materi + latihan) → quick question → checkpoint.
 *
 * @property-read array<string, string> $steps
 * @property-read Collection<int, PracticeForm> $activeForms
 * @property-read Collection<int, QuickQuestion> $questions
 * @property-read int $progress
 * @property-read int $practicePending
 * @property-read ModuleProgressData|null $nextModule
 * @property-read Collection<int, CvSectionData> $cvSources
 */
#[Title('Belajar Modul')]
class ModulePlayer extends Component
{
    use WithFileUploads;

    /**
     * Maximum AI feedback requests a single mentee may trigger per minute.
     */
    private const AI_RATE_LIMIT_PER_MINUTE = 10;

    /**
     * Polling interval in seconds while an evaluation runs outside this request.
     *
     * Submitting and "Nilai ulang" grade the answer inside their own request,
     * so polling is only a fallback: another tab holds the evaluation lock, or
     * the page was opened while a request was still grading. It stops as
     * soon as the outcome is stored or the evaluation is flagged as stalled.
     */
    public const EVALUATION_POLL_SECONDS = 5;

    #[Locked]
    public Module $module;

    #[Url(as: 'section')]
    public string $section = 'opening';

    /**
     * Practice answers, grouped by practice form id.
     *
     * @var array<int|string, array<string, mixed>>
     */
    public array $answers = [];

    /**
     * Quick question answers, keyed by question id.
     *
     * @var array<int, string>
     */
    public array $quick_answers = [];

    public bool $quick_checked = false;

    /**
     * "Seberapa membantu modul ini?" (1-5) in the mandatory module feedback.
     */
    public ?int $helpful_score = null;

    /**
     * "Bagian mana yang paling menyulitkan?" (FeedbackDifficulty value).
     */
    public string $difficulty = '';

    /**
     * Answer to the module's open feedback question.
     */
    public string $open_answer = '';

    /**
     * Why the module was not helpful; required for a score of 1-3.
     */
    public string $low_score_reason = '';

    public bool $module_completed = false;

    /**
     * Why the mentee was sent back from the checkpoint, shown on the Praktik step.
     */
    public ?string $gate_notice = null;

    /**
     * Whether the checkpoint is already stored as started.
     *
     * Once true, section clicks skip ProgressService::startModule(), which
     * re-resolves the whole learning path (applications, scholarships and
     * checkpoints) only to find the module already in progress. Locked so a
     * client cannot flip it; access itself is re-authorised on every mount.
     */
    #[Locked]
    public bool $module_started = false;

    /**
     * Practice form id of the CV reference source opened in the "Data dirimu" panel.
     *
     * Only changed through toggleCvSource(), which checks the id against this
     * module's sources; locked so the browser cannot set it directly. The
     * panel is read only and never touches $answers.
     */
    #[Locked]
    public ?int $open_cv_source = null;

    /**
     * Practice responses for this module, loaded at most once per request.
     *
     * @var Collection<int, UserPracticeResponse>|null
     */
    private ?Collection $responses_cache = null;

    /**
     * The section being left by a query string (back/forward) update.
     */
    private ?string $previous_section = null;

    /**
     * Resolve the module, verify access and hydrate stored answers.
     */
    public function mount(Module $module, ProgressServiceInterface $progress_service): void
    {
        // The module curriculum is archived (2026-12-08): code and answers stay, old links land on Daftar.
        if (! config('content.module_player')) {
            throw new HttpResponseException(redirect()->route('dashboard'));
        }

        // Draft modules are still being written, so mentees must not open them
        // even when they guess the URL.
        abort_unless($module->isPublished(), 404);

        // Try Out theory modules are read (Pro only) on the Try Out theory page;
        // they never run the Quick Question, practice and checkpoint flow.
        abort_if($module->is_tryout_theory, 404);

        $user = $this->user();

        // checkpointFor resolves the derived unlock state without writing a
        // progress row, and returns null for a module outside the active path.
        $checkpoint = $progress_service->checkpointFor($user, $module);

        if ($checkpoint === null || $checkpoint->status === CheckpointStatus::Locked) {
            throw new AuthorizationException('Modul ini masih terkunci. Selesaikan modul sebelumnya dulu ya.');
        }

        // Free access comes with honest feedback per module: no module opens
        // before the mentee agreed on the commitment screen.
        if (! $user->hasFeedbackCommitment()) {
            throw new HttpResponseException(redirect()->route('feedback.commitment', ['modul' => $module->id]));
        }

        $this->module = $module->loadMissing(['fase', 'practiceForms', 'quickQuestions', 'scholarship', 'coreSections']);

        if ($this->section === 'pahami') {
            $this->section = 'praktik';
        }

        if (! array_key_exists($this->section, $this->steps)) {
            $this->section = 'opening';
        }

        $this->module_completed = $checkpoint->isCompleted();

        if (! $this->module_completed && $checkpoint->status === CheckpointStatus::Available) {
            $progress_service->startModule($user, $this->module);
        }

        $this->module_started = true;

        app(ActivityTrackerInterface::class)->track(ActivityName::ModuleOpened, ['module_id' => $module->id], $user);

        $this->prefill($user);

        $this->guardCheckpointSection();
    }

    /**
     * Reload the relations every request reads.
     *
     * Livewire rehydrates the module without its relations; without this the
     * outline step labels and the computed form/question lists each query the
     * same rows again on every section click.
     */
    public function hydrate(): void
    {
        $this->module->loadMissing(['practiceForms', 'quickQuestions', 'coreSections']);
    }

    /**
     * Mark the module as started once per component lifetime.
     */
    private function ensureStarted(): void
    {
        if ($this->module_started) {
            return;
        }

        $this->progressService()->startModule($this->user(), $this->module);

        $this->module_started = true;
    }

    /**
     * Open the module and jump straight to the Praktik section.
     */
    public function start(): void
    {
        $this->ensureStarted();

        $this->section = 'praktik';

        $this->notifySectionChanged();
    }

    /**
     * Move to another learning section.
     */
    public function goToSection(string $section): void
    {
        if ($section === 'pahami') {
            $section = 'praktik';
        }

        if (! array_key_exists($section, $this->steps) || $section === $this->section) {
            return;
        }

        if (! $this->module_completed && $section !== 'opening') {
            $this->ensureStarted();
        }

        $this->section = $section;

        $this->guardCheckpointSection();

        $this->notifySectionChanged();
    }

    /**
     * Remember the section that is being left by a query string update.
     */
    public function updatingSection(): void
    {
        $this->previous_section = $this->section;
    }

    /**
     * Scroll to the top when the section changes through the URL/history API.
     *
     * Section buttons call notifySectionChanged() directly because Livewire
     * only runs `updated` hooks for frontend property updates. This hook covers
     * the back/forward buttons, which set `section` from the query string.
     */
    public function updatedSection(string $section): void
    {
        if ($section === 'pahami') {
            $section = 'praktik';
            $this->section = 'praktik';
        }

        if ($section === $this->previous_section) {
            return;
        }

        if (! array_key_exists($section, $this->steps)) {
            return;
        }

        $this->guardCheckpointSection();

        $this->notifySectionChanged();
    }

    /**
     * Move one section forward in the learning loop.
     */
    public function nextSection(): void
    {
        $keys = array_keys($this->steps);
        $index = array_search($this->section, $keys, true);
        $index = $index === false ? 0 : (int) $index;

        $this->goToSection($keys[min($index + 1, count($keys) - 1)]);
    }

    /**
     * Move one section back in the learning loop.
     */
    public function previousSection(): void
    {
        $keys = array_keys($this->steps);
        $index = array_search($this->section, $keys, true);
        $index = $index === false ? 0 : (int) $index;

        $this->goToSection($keys[max($index - 1, 0)]);
    }

    /**
     * Open or close one CV reference source in the "Data dirimu" panel.
     *
     * Only one source is open at a time. An id that is not a visible source
     * of this module is ignored (and closes the panel), so the browser can
     * never open anything outside the module's sources. Read only: answers,
     * practice responses and the checkpoint gate are not touched.
     *
     * @param  int  $form_id  Practice form id sent by the browser.
     */
    public function toggleCvSource(int $form_id): void
    {
        if (! $this->cvSources->contains(fn (CvSectionData $source): bool => $source->practice_form_id === $form_id)) {
            $this->open_cv_source = null;

            return;
        }

        $this->open_cv_source = $this->open_cv_source === $form_id ? null : $form_id;
    }

    /**
     * Grade every quick question the mentee has answered.
     */
    public function checkQuickAnswers(): void
    {
        if ($this->questions->isEmpty()) {
            $this->section = 'checkpoint';
            $this->guardCheckpointSection();

            $this->notifySectionChanged();

            return;
        }

        if ($this->questions->contains(fn (QuickQuestion $question): bool => ! array_key_exists($question->id, $this->quick_answers))) {
            throw ValidationException::withMessages([
                'quick_answers' => 'Jawab semua pernyataan dulu sebelum cek hasilnya ya.',
            ]);
        }

        $this->quick_checked = true;
        $this->resetErrorBag('quick_answers');
    }

    /**
     * Submit a practice form and grade it with AI in the same request when enabled.
     *
     * The answers are stored first; when AI evaluation is enabled on the
     * module, the evaluation outcome (Completed or Failed) is known when the
     * request returns. Otherwise the submission is saved directly as Skipped.
     *
     * @throws ValidationException
     */
    public function submitPractice(int $form_id): void
    {
        $form = $this->activeForms->firstWhere('id', $form_id);

        if (! $form instanceof PracticeForm) {
            return;
        }

        $ai_evaluated = (bool) ($this->module->is_ai_evaluated ?? true);

        if ($ai_evaluated && $this->aiRateLimited()) {
            $this->dispatch('toast', variant: 'warning', text: __('Permintaan AI lagi padat banget. Tunggu sebentar lalu coba lagi ya.'));

            return;
        }

        try {
            $response = app(PracticeSubmissionServiceInterface::class)->submit(
                $this->user(),
                $form,
                $this->answers[$form_id] ?? [],
            );
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->prefixErrorKeys($form_id, $exception->errors()));
        }

        $this->responses_cache = null;

        app(ActivityTrackerInterface::class)->track(ActivityName::PracticeSubmitted, [
            'module_id' => $this->module->id,
            'practice_form_id' => $form->id,
            'ai_status' => $response->ai_status->value,
        ], $this->user());

        // The submission is saved before the AI call, so a failed evaluation
        // still gets an honest message and a retry action instead of a
        // success toast for work the AI never completed.
        if ($response->ai_status === AiFeedbackStatus::Skipped) {
            $this->dispatch('toast', variant: 'success', text: __('Sip, jawabanmu sudah aman tersimpan!'));
        } elseif ($response->ai_status === AiFeedbackStatus::Completed) {
            $this->dispatch('toast', variant: 'success', text: __('Mantap! Jawabanmu tersimpan dan feedback AI sudah siap.'));
        } elseif ($response->ai_status === AiFeedbackStatus::Failed) {
            $this->dispatch('toast', variant: 'warning', text: __('Jawabanmu tersimpan, tapi feedback AI belum tersedia. Kamu bisa coba lagi.'));
        } else {
            // Another tab still holds the evaluation lock and grades the
            // newest answers; the page polls for its outcome.
            $this->dispatch('toast', variant: 'info', text: __('Jawabanmu tersimpan. AI sedang menilainya, hasilnya muncul otomatis di halaman ini.'));
        }
    }

    /**
     * Grade a stored answer again after a failed or stalled evaluation ("Nilai ulang").
     *
     * Runs the same synchronous evaluation as the first submission, so the
     * outcome is known when the request returns. When another request still
     * holds the evaluation lock nothing changes and the page keeps polling.
     */
    public function retryFeedback(int $form_id): void
    {
        $response = $this->responseFor($form_id);

        if ($response === null || ! $response->canRetryEvaluation()) {
            return;
        }

        $submission_service = app(PracticeSubmissionServiceInterface::class);

        if ($submission_service->isEvaluationRunning($response)) {
            $this->dispatch('toast', variant: 'info', text: __('Jawabanmu sedang dinilai AI. Hasilnya muncul otomatis di halaman ini.'));

            return;
        }

        if ($this->aiRateLimited()) {
            $this->dispatch('toast', variant: 'warning', text: __('Terlalu banyak permintaan AI. Tunggu sebentar lalu coba lagi.'));

            return;
        }

        $response = $submission_service->retryAiFeedback($response);
        $this->responses_cache = null;

        match ($response->ai_status) {
            AiFeedbackStatus::Completed => $this->dispatch('toast', variant: 'success', text: __('Feedback AI berhasil diperbarui.')),
            AiFeedbackStatus::Failed => $this->dispatch('toast', variant: 'warning', text: __('Feedback AI masih belum tersedia. Coba lagi beberapa saat lagi.')),
            default => $this->dispatch('toast', variant: 'info', text: __('Jawabanmu sedang dinilai AI. Hasilnya muncul otomatis di halaman ini.')),
        };
    }

    /**
     * Store (or update) the feedback the mentee leaves for this module.
     *
     * Used on a module that is already completed; an open module sends the
     * feedback together with the checkpoint (submitFeedbackAndContinue).
     *
     * @throws ValidationException When the feedback is incomplete or junk.
     */
    public function saveModuleFeedback(): void
    {
        $blocked = $this->checkpointBlockMessage();

        if ($blocked !== null) {
            $this->addError('module_feedback', $blocked);
            $this->dispatch('toast', variant: 'warning', text: $blocked);

            return;
        }

        $this->storeFeedback();

        $this->dispatch('toast', variant: 'success', text: __('Terima kasih, masukanmu tersimpan!'));
    }

    /**
     * "Kirim masukan & lanjut": store the mandatory feedback, then complete
     * the module and unlock the next one, in one click.
     *
     * @throws ValidationException When the feedback is incomplete or junk.
     */
    public function submitFeedbackAndContinue(ProgressServiceInterface $progress_service): void
    {
        if ($this->module_completed) {
            $this->saveModuleFeedback();

            return;
        }

        $blocked = $this->checkpointBlockMessage();

        if ($blocked !== null) {
            $this->addError('checkpoint', $blocked);

            return;
        }

        $this->storeFeedback();

        $this->completeCheckpoint($progress_service);
    }

    /**
     * Confirm the checkpoint and unlock the next module.
     *
     * Refused until the mandatory module feedback is stored; the same rule is
     * enforced again in ProgressService::completeModule().
     */
    public function confirmCheckpoint(ProgressServiceInterface $progress_service): void
    {
        if ($this->module_completed) {
            return;
        }

        $blocked = $this->checkpointBlockMessage();

        if ($blocked !== null) {
            $this->addError('checkpoint', $blocked);

            return;
        }

        if (! app(ModuleFeedbackServiceInterface::class)->hasSubmitted($this->user(), $this->module)) {
            $this->addError('checkpoint', __('Isi masukan singkat dulu ya, setelah itu modul berikutnya terbuka.'));

            return;
        }

        $this->completeCheckpoint($progress_service);
    }

    /**
     * Validate and store the feedback form, and record it in the behaviour log.
     *
     * @throws ValidationException When the feedback is incomplete or junk.
     */
    private function storeFeedback(): void
    {
        $this->resetErrorBag(['helpful_score', 'difficulty', 'open_answer', 'low_score_reason']);

        $feedback = app(ModuleFeedbackServiceInterface::class)->submit($this->user(), $this->module, [
            'helpful_score' => $this->helpful_score,
            'difficulty' => $this->difficulty,
            'open_answer' => $this->open_answer,
            'low_score_reason' => $this->low_score_reason,
        ]);

        app(ActivityTrackerInterface::class)->track(ActivityName::FeedbackSubmitted, [
            'module_id' => $this->module->id,
            'helpful_score' => $feedback->helpful_score,
            'difficulty' => $feedback->difficulty?->value,
        ], $this->user());
    }

    /**
     * Complete the module through the progress service and tell the mentee.
     */
    private function completeCheckpoint(ProgressServiceInterface $progress_service): void
    {
        $progress_service->completeModule($this->user(), $this->module, $this->averageScore());

        $this->module_completed = true;

        app(ActivityTrackerInterface::class)->track(ActivityName::ModuleCompleted, ['module_id' => $this->module->id], $this->user());

        $this->dispatch('toast', variant: 'success', text: __('Modul selesai! Modul berikutnya sudah terbuka.'));
    }

    /**
     * The learning sections available for this module.
     *
     * Labels come from the shared outline service so the mentee loop and the
     * admin preview can never disagree about the order of the steps.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function steps(): array
    {
        return app(ModuleOutlineServiceInterface::class)->stepLabels($this->module);
    }

    /**
     * The practice forms mentees can submit for this module.
     *
     * @return Collection<int, PracticeForm>
     */
    #[Computed]
    public function activeForms(): Collection
    {
        return $this->module->practiceForms
            ->filter(fn (PracticeForm $form): bool => $form->is_active)
            ->sortBy(['ordering', 'id'])
            ->values();
    }

    /**
     * The quick questions mentees answer between Pahami and Praktik.
     *
     * @return Collection<int, QuickQuestion>
     */
    #[Computed]
    public function questions(): Collection
    {
        return $this->module->quickQuestions
            ->filter(fn (QuickQuestion $question): bool => $question->is_active)
            ->sortBy(['ordering', 'id'])
            ->values();
    }

    /**
     * The CV reference sources of this module, with the signed-in mentee's answers.
     *
     * Only resolved on the Praktik step, the only place the panel is shown;
     * every other step skips the query.
     *
     * @return Collection<int, CvSectionData>
     */
    #[Computed]
    public function cvSources(): Collection
    {
        if ($this->section !== 'praktik') {
            return collect();
        }

        return app(CvServiceInterface::class)->sectionsForModule($this->user(), $this->module);
    }

    /**
     * Count the active practice forms the mentee has not submitted yet.
     */
    #[Computed]
    public function practicePending(): int
    {
        $responses = $this->responses();

        return $this->activeForms
            ->reject(fn (PracticeForm $form): bool => $responses->has($form->id))
            ->count();
    }

    /**
     * Get how far the mentee is in this module as a percentage.
     */
    #[Computed]
    public function progress(): int
    {
        $keys = array_keys($this->steps);

        if (count($keys) <= 1) {
            return 100;
        }

        $index = array_search($this->section, $keys, true);

        if ($index === false) {
            return 0;
        }

        return (int) round($index / (count($keys) - 1) * 100);
    }

    /**
     * Get the roadmap entry that follows this module.
     */
    #[Computed]
    public function nextModule(): ?ModuleProgressData
    {
        return $this->progressService()->nextModule($this->user(), $this->module);
    }

    /**
     * Get the mentee practice responses for this module, keyed by form id.
     *
     * @return Collection<int, UserPracticeResponse>
     */
    private function responses(): Collection
    {
        return $this->responses_cache ??= UserPracticeResponse::query()
            ->where('user_id', $this->user()->id)
            ->whereIn('practice_form_id', $this->activeForms->pluck('id'))
            ->get()
            ->keyBy('practice_form_id');
    }

    /**
     * Get the stored response for a single practice form.
     */
    private function responseFor(int $form_id): ?UserPracticeResponse
    {
        return $this->responses()->get($form_id);
    }

    /**
     * The average score the AI gave across every practice of this module.
     */
    private function averageScore(): ?int
    {
        $scores = $this->responses()
            ->pluck('ai_score')
            ->filter(fn ($score): bool => is_numeric($score))
            ->map(fn ($score): int => (int) $score);

        if ($scores->isEmpty()) {
            return null;
        }

        return (int) round($scores->avg());
    }

    /**
     * Why the checkpoint (and the module feedback) is still closed, if it is.
     *
     * The final step opens only once every active practice form has a saved
     * answer and the AI finished evaluating each of them. A completed module
     * stays open so the mentee can always look back at it.
     *
     * @return 'unsaved'|'evaluating'|'failed'|null
     */
    private function checkpointBlock(): ?string
    {
        if ($this->module_completed) {
            return null;
        }

        $responses = $this->responses();
        $ai_evaluated = (bool) ($this->module->is_ai_evaluated ?? true);
        $blocked = null;

        foreach ($this->activeForms as $form) {
            $response = $responses->get($form->id);

            if ($response === null) {
                return 'unsaved';
            }

            if (! $ai_evaluated) {
                continue;
            }

            if ($response->canRetryEvaluation()) {
                $blocked = 'failed';
            } elseif ($response->ai_status !== AiFeedbackStatus::Completed && $blocked === null) {
                $blocked = 'evaluating';
            }
        }

        return $blocked;
    }

    /**
     * The message explaining why the checkpoint is still closed.
     */
    private function checkpointBlockMessage(): ?string
    {
        return match ($this->checkpointBlock()) {
            'unsaved' => 'Simpan jawaban semua latihan praktik dulu sebelum masuk ke tahap akhir.',
            'evaluating' => 'Jawabanmu sedang dinilai AI. Tahap akhir terbuka setelah penilaian selesai.',
            'failed' => 'Penilaian AI untuk salah satu jawabanmu belum berhasil. Tekan "Nilai ulang" di langkah Praktik dulu ya.',
            default => null,
        };
    }

    /**
     * Send the mentee back to Praktik when the checkpoint is still closed.
     *
     * Runs for every way the section can change (buttons, the URL on first
     * load, and back/forward), so hiding the button is never the only guard.
     */
    private function guardCheckpointSection(): void
    {
        if ($this->section !== 'checkpoint') {
            $this->gate_notice = null;

            return;
        }

        $blocked = $this->checkpointBlockMessage();

        if ($blocked === null) {
            $this->gate_notice = null;

            return;
        }

        $this->section = 'praktik';
        $this->gate_notice = $blocked;
    }

    /**
     * Prefill the form with the mentee's stored answers and feedback.
     */
    private function prefill(User $user): void
    {
        foreach ($this->responses() as $response) {
            $this->answers[(string) $response->practice_form_id] = $response->answers ?? [];
        }

        $this->initialiseCheckboxAnswers();

        $feedback = $user->moduleFeedbacks()->where('module_id', $this->module->id)->first();

        if ($feedback !== null && $feedback->helpful_score !== null) {
            $this->helpful_score = $feedback->helpful_score;
            $this->difficulty = $feedback->difficulty->value ?? '';
            $this->open_answer = (string) $feedback->open_answer;
            $this->low_score_reason = (string) $feedback->low_score_reason;
        }
    }

    /**
     * Give every multiple-choice (checkbox) field an array answer.
     *
     * Livewire binds a group of checkboxes as a list only when the bound value
     * is already an array. A missing or scalar value is bound as a single
     * boolean instead, so ticking one option ticks every option of the field.
     */
    private function initialiseCheckboxAnswers(): void
    {
        foreach ($this->activeForms as $form) {
            $key = (string) $form->id;

            foreach (PracticeFieldData::collectFromSchema($form->fields ?? []) as $field) {
                if ($field->type !== PracticeFieldType::Checkbox) {
                    continue;
                }

                $current = $this->answers[$key][$field->name] ?? null;

                $this->answers[$key][$field->name] = is_array($current)
                    ? array_values(array_filter($current, is_string(...)))
                    : (is_string($current) && $current !== '' ? [$current] : []);
            }
        }
    }

    /**
     * Namespace service validation errors under the practice form they belong to.
     *
     * The service validates a flat answer payload, so its keys arrive as
     * "answers.field" and have to be re-keyed to "answers.{form}.field".
     *
     * @param  array<string, array<int, string>>  $errors
     * @return array<string, array<int, string>>
     */
    private function prefixErrorKeys(int $form_id, array $errors): array
    {
        $prefixed = [];

        foreach ($errors as $field => $messages) {
            $key = preg_replace('/^answers\./', '', (string) $field);

            $prefixed['answers.'.$form_id.'.'.$key] = $messages;
        }

        return $prefixed;
    }

    /**
     * Determine whether the mentee exceeded the AI feedback rate limit.
     *
     * This protects the provider budget from duplicated clicks and retry
     * loops; the stored submission itself is never blocked by this guard.
     */
    private function aiRateLimited(): bool
    {
        $key = 'ai-practice:'.$this->user()->id;

        if (RateLimiter::tooManyAttempts($key, self::AI_RATE_LIMIT_PER_MINUTE)) {
            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }

    /**
     * Tell the browser a new learning section is now rendered.
     *
     * Livewire dispatches this after morphing the response, so the listener in
     * app.js scrolls only once the opening content of the new section exists.
     */
    private function notifySectionChanged(): void
    {
        $this->dispatch('module-section-changed', section: $this->section);
    }

    /**
     * Get the progress service bound in the container.
     */
    private function progressService(): ProgressServiceInterface
    {
        return app(ProgressServiceInterface::class);
    }

    /**
     * Get the authenticated mentee.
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
     * Render the learning loop of one module (route modules.show).
     *
     * @return View The livewire.learning.module-player view.
     */
    public function render(): View
    {
        return view('livewire.learning.module-player', [
            'steps' => $this->steps,
            'forms' => $this->activeForms,
            'questions' => $this->questions,
            'responses' => $this->responses(),
            'difficulty_options' => FeedbackDifficulty::options(),
            'open_question' => app(ModuleFeedbackServiceInterface::class)->openQuestionFor($this->module),
            'low_score_max' => ModuleFeedbackService::LOW_SCORE_MAX,
            'min_text_length' => ModuleFeedbackService::MIN_TEXT_LENGTH,
            'average_score' => $this->averageScore(),
            'checkpoint_block' => $this->checkpointBlock(),
            'checkpoint_block_message' => $this->checkpointBlockMessage(),
            'evaluating' => $this->responses()->contains(fn (UserPracticeResponse $response): bool => $response->isEvaluating()),
            'evaluation_poll_seconds' => self::EVALUATION_POLL_SECONDS,
            'practice_pending' => $this->practicePending,
            'cv_sources' => $this->cvSources,
            // Resolving the next module walks the whole learning path; only the
            // checkpoint section shows it, so other sections skip that work.
            'next_module' => $this->section === 'checkpoint' ? $this->nextModule : null,
        ]);
    }
}
