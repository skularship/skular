<?php

namespace App\Livewire\Tryout\Sections;

use App\Contracts\TryoutAnswerServiceInterface;
use App\Enums\TryoutQuestionType;
use App\Enums\TryoutSkill;
use App\Exceptions\TryoutAnswerRejectedException;
use App\Exceptions\TryoutSectionExpiredException;
use App\Livewire\Tryout\Concerns\InteractsWithAttemptSection;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Listening, Reading and SAT Math subtest (child of the Runner). One question at a
 * time; an answer is locked once sent because the next question depends
 * on it. Exams whose real test allows it offer "Lewati dulu": the question is
 * set aside unanswered and can be opened again from the number panel. Listening shows the audio card of the active block (plays counted
 * by the server), Reading the passage in a left panel (tabs on phones).
 * The component only ever holds TryoutQuestionViewData, never the key.
 * Revisi 2026-12-05: in those same exams an answered number opens the question again to change the answer
 * ($revising), while the active question waits.
 */
class ObjectiveSection extends Component
{
    use InteractsWithAttemptSection;

    /**
     * Answers per minute a mentee may send (PRD 3.10: throttle 60,1).
     */
    private const ANSWERS_PER_MINUTE = 60;

    #[Locked]
    public int $attempt_section_id;

    /**
     * The active question as TryoutQuestionViewData::toArray(), or null.
     *
     * @var array<string, mixed>|null
     */
    #[Locked]
    public ?array $question = null;

    /**
     * Picked letter or typed text.
     */
    public string $answer = '';

    /**
     * Number of answered questions.
     */
    #[Locked]
    public int $answered = 0;

    /**
     * Code of the answered question being changed (number panel), or null for the active question.
     */
    #[Locked]
    public ?string $revising = null;

    /**
     * Listening: show the "Bagian X dari Y" card before a new unit.
     */
    public bool $show_block_intro = false;

    /**
     * Load the active (or resumed) question.
     */
    public function mount(int $attempt_section_id, TryoutAnswerServiceInterface $answers): void
    {
        $this->attempt_section_id = $attempt_section_id;
        $section = $this->attemptSection();

        $this->answered = $section->answers()->whereNotNull('answered_at')->count();
        $this->loadQuestion($answers);
        $this->show_block_intro = $section->skill === TryoutSkill::Listening && $this->question !== null && $this->isFirstOfBlock();
    }

    /**
     * Send the answer of the active question and show the next one.
     */
    public function submit(TryoutAnswerServiceInterface $answers): void
    {
        if ($this->question === null) {
            return;
        }

        $response = trim($this->answer);

        if ($response === '') {
            $this->addError('answer', __('Pilih atau tulis jawabanmu dulu ya.'));

            return;
        }

        if ($this->tooManyAttempts('answer', self::ANSWERS_PER_MINUTE)) {
            $this->addError('answer', __('Terlalu cepat. Tunggu sebentar lalu kirim lagi.'));

            return;
        }

        if ($this->revising !== null) {
            $this->saveRevision($answers, $response);

            return;
        }

        try {
            $result = $answers->answerObjective($this->attemptSection(), (string) $this->question['code'], $response);
        } catch (TryoutSectionExpiredException $exception) {
            $this->dispatch('toast', variant: 'info', text: $exception->getMessage());
            $this->dispatch('section-closed');

            return;
        } catch (TryoutAnswerRejectedException $exception) {
            $this->dispatch('toast', variant: 'warning', text: $exception->getMessage());
            $this->answer = '';
            $this->loadQuestion($answers);

            return;
        }

        $this->answer = '';
        $this->answered = $result->answered_count;
        $this->resetErrorBag();

        if ($result->section_finished) {
            $this->question = null;
            $this->dispatch('section-closed');

            return;
        }

        $this->question = $result->next_question?->toArray();
        $this->show_block_intro = $result->new_block && $this->attemptSection()->skill === TryoutSkill::Listening;
        $this->dispatch('tryout-question-changed', new_block: $result->new_block);
    }

    /**
     * "Lewati dulu": set the active question aside (unanswered) and show the next one.
     */
    public function skip(TryoutAnswerServiceInterface $answers): void
    {
        if ($this->question === null || $this->revising !== null || $this->tooManyAttempts('answer', self::ANSWERS_PER_MINUTE)) {
            return;
        }

        try {
            $result = $answers->skipObjective($this->attemptSection(), (string) $this->question['code']);
        } catch (TryoutSectionExpiredException $exception) {
            $this->dispatch('toast', variant: 'info', text: $exception->getMessage());
            $this->dispatch('section-closed');

            return;
        } catch (TryoutAnswerRejectedException $exception) {
            $this->dispatch('toast', variant: 'warning', text: $exception->getMessage());

            return;
        }

        $this->answer = '';
        $this->resetErrorBag();
        $this->question = $result->next_question?->toArray();
        $this->show_block_intro = $result->new_block && $this->attemptSection()->skill === TryoutSkill::Listening;
        $this->dispatch('tryout-question-changed', new_block: $result->new_block);
    }

    /**
     * Jump ahead to a number not served yet (revisi 2026-12-06, exams that allow "Lewati dulu"): every question on the
     * way is set aside as skipped, so it can be opened again from the number panel. The adaptive order is kept.
     *
     * @param  int  $sequence  Target 1-based number.
     */
    public function jumpTo(int $sequence, TryoutAnswerServiceInterface $answers): void
    {
        if ($this->question === null || $this->revising !== null || $this->tooManyAttempts('answer', self::ANSWERS_PER_MINUTE)) {
            return;
        }

        $new_block = false;
        $current = $this->question;

        for ($guard = 0; $current !== null && (int) $current['sequence'] < $sequence && $guard < 200; $guard++) {
            try {
                $result = $answers->skipObjective($this->attemptSection(), (string) $current['code']);
            } catch (TryoutSectionExpiredException $exception) {
                $this->dispatch('toast', variant: 'info', text: $exception->getMessage());
                $this->dispatch('section-closed');

                return;
            } catch (TryoutAnswerRejectedException $exception) {
                $this->dispatch('toast', variant: 'warning', text: $exception->getMessage());

                break;
            }

            $next = $result->next_question;
            $came_back = $next === null || $next->sequence <= (int) $current['sequence'];
            $current = $next?->toArray();
            $new_block = $new_block || $result->new_block;

            // A skipped question coming back means nothing new is left before the target.
            if ($came_back) {
                break;
            }
        }

        $this->question = $current;
        $this->answer = '';
        $this->resetErrorBag();
        $this->show_block_intro = $new_block && $this->attemptSection()->skill === TryoutSkill::Listening;
        $this->dispatch('tryout-question-changed', new_block: $new_block);
    }

    /**
     * Go back to a skipped question (from the number panel).
     */
    public function openSkipped(string $code, TryoutAnswerServiceInterface $answers): void
    {
        try {
            $view = $answers->openSkipped($this->attemptSection(), $code);
        } catch (TryoutSectionExpiredException $exception) {
            $this->dispatch('toast', variant: 'info', text: $exception->getMessage());
            $this->dispatch('section-closed');

            return;
        } catch (TryoutAnswerRejectedException $exception) {
            $this->dispatch('toast', variant: 'warning', text: $exception->getMessage());

            return;
        }

        $this->revising = null;
        $this->answer = '';
        $this->resetErrorBag();
        $this->show_block_intro = false;
        $this->question = $view->toArray();
        $this->dispatch('tryout-question-changed', new_block: false);
    }

    /**
     * Open an answered question again from the number panel to change its answer.
     */
    public function openAnswered(string $code, TryoutAnswerServiceInterface $answers): void
    {
        try {
            $opened = $answers->openAnswered($this->attemptSection(), $code);
        } catch (TryoutSectionExpiredException $exception) {
            $this->dispatch('toast', variant: 'info', text: $exception->getMessage());
            $this->dispatch('section-closed');

            return;
        } catch (TryoutAnswerRejectedException $exception) {
            $this->dispatch('toast', variant: 'warning', text: $exception->getMessage());

            return;
        }

        $this->resetErrorBag();
        $this->show_block_intro = false;
        $this->revising = $code;
        $this->question = $opened['question']->toArray();
        $this->answer = $opened['response'];
        $this->dispatch('tryout-question-changed', new_block: false);
    }

    /**
     * Leave the answered question unchanged and go back to the active one.
     */
    public function cancelRevision(TryoutAnswerServiceInterface $answers): void
    {
        $this->revising = null;
        $this->answer = '';
        $this->resetErrorBag();
        $this->loadQuestion($answers);
        $this->dispatch('tryout-question-changed', new_block: false);
    }

    /**
     * Close the "Bagian X dari Y" card.
     */
    public function dismissBlockIntro(): void
    {
        $this->show_block_intro = false;
    }

    /**
     * Ask the server whether the audio of the active unit may play once more.
     *
     * @return bool True when the browser may play the audio.
     */
    public function playAudio(TryoutAnswerServiceInterface $answers): bool
    {
        $code = $this->question['unit']['code'] ?? null;

        if (! is_string($code)) {
            return false;
        }

        $allowed = $answers->registerAudioPlay($this->attemptSection(), $code);

        if ($allowed && is_array($this->question['unit'] ?? null)) {
            $this->question['unit']['plays_used'] = (int) ($this->question['unit']['plays_used'] ?? 0) + 1;
        }

        return $allowed;
    }

    /**
     * Render the subtest.
     *
     * @return View The livewire.tryout.sections.objective view.
     */
    public function render(TryoutAnswerServiceInterface $answers): View
    {
        $section = $this->attemptSection();
        $slots = $answers->questionSlots($section);
        $type = TryoutQuestionType::tryFrom((string) ($this->question['type'] ?? ''));

        return view('livewire.tryout.sections.objective', [
            'section' => $section,
            'skill' => $section->skill,
            'skill_label' => $section->skill->labelFor($section->attempt->tryout->exam_type),
            'type' => $type,
            'total' => $section->section->question_count,
            'mode' => $section->attempt->mode,
            'can_skip' => $section->attempt->tryout->exam_type->allowsSkipping(),
            'slots' => $slots,
            'skipped_count' => count(array_filter($slots, fn (array $slot): bool => $slot['state'] === 'skipped')),
            ...$this->headerData($section),
        ]);
    }

    /**
     * Store the changed answer, then go back to the active question.
     */
    private function saveRevision(TryoutAnswerServiceInterface $answers, string $response): void
    {
        try {
            $answers->reviseObjective($this->attemptSection(), (string) $this->revising, $response);
        } catch (TryoutSectionExpiredException $exception) {
            $this->dispatch('toast', variant: 'info', text: $exception->getMessage());
            $this->dispatch('section-closed');

            return;
        } catch (TryoutAnswerRejectedException $exception) {
            $this->dispatch('toast', variant: 'warning', text: $exception->getMessage());

            return;
        }

        $this->dispatch('toast', variant: 'success', text: __('Jawaban diubah. Lanjut ke soal aktif ya.'));
        $this->cancelRevision($answers);
    }

    /**
     * Load the served-but-unanswered question (or serve the next one).
     */
    private function loadQuestion(TryoutAnswerServiceInterface $answers): void
    {
        $view = $answers->currentQuestion($this->attemptSection());
        $this->question = $view?->toArray();

        if ($view === null) {
            $this->dispatch('section-closed');
        }
    }

    /**
     * Whether the active question is the first of its unit block.
     */
    private function isFirstOfBlock(): bool
    {
        $rows = $this->attemptSection()->answers()->with('question:id,tryout_unit_id')->get();
        $last = $rows->last();
        $before = $rows->count() > 1 ? $rows->get($rows->count() - 2) : null;

        return $before === null || $before->question->tryout_unit_id !== $last?->question->tryout_unit_id;
    }
}
