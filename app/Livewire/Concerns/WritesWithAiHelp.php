<?php

namespace App\Livewire\Concerns;

use App\Contracts\JourneyAiServiceInterface;
use App\Exceptions\JourneyAiException;
use App\Models\JourneyAiDraft;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * Shared answer state for every Kenali Diri, essay and Langkah 3 screen:
 * the mentee's text, the AI panel (draft or tidy suggestion) and the
 * "Kata-katamu" meter.
 *
 * AI text is never written into the answer by the server. The mentee copies
 * it with "Tulis ulang dengan gayamu" and keeps editing; the draft id travels
 * with the answer so the server can store how much is their own words.
 */
trait WritesWithAiHelp
{
    /**
     * The mentee's answer (entangled with the textarea, sent on save).
     */
    public string $answer = '';

    /**
     * "self" (Jawab sendiri) or "ai" (Minta bantuan AI) for M3/M4 questions.
     */
    public string $answer_mode = 'self';

    /**
     * AI suggestion currently shown in the panel.
     */
    #[Locked]
    public ?int $ai_draft_id = null;

    /**
     * Text of the AI suggestion shown in the panel.
     */
    #[Locked]
    public string $ai_text = '';

    /**
     * "draft" or "tidy".
     */
    #[Locked]
    public string $ai_kind = '';

    /**
     * Labels of the mentee facts the AI used.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $ai_sources = [];

    /**
     * Short notes for the mentee.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $ai_notes = [];

    /**
     * Friendly error from the last AI request.
     */
    public ?string $ai_error = null;

    /**
     * AI text the answer started from (meter source); empty when written alone.
     */
    #[Locked]
    public ?int $draft_id = null;

    /**
     * The meter compares the answer with this text.
     */
    #[Locked]
    public string $meter_source = '';

    /**
     * The mentee's own words before an AI tidy (never counted as copied).
     */
    #[Locked]
    public string $meter_own = '';

    /**
     * Copy the AI text into the answer so the mentee rewrites it in their own words.
     */
    public function rewriteWithOwnStyle(): void
    {
        if ($this->ai_draft_id === null || $this->ai_text === '') {
            return;
        }

        $draft = JourneyAiDraft::query()->where('user_id', $this->currentUser()->id)->find($this->ai_draft_id);

        if (! $draft instanceof JourneyAiDraft) {
            return;
        }

        $this->answer = $draft->body;
        $this->draft_id = $draft->id;
        $this->meter_source = $draft->body;
        $this->meter_own = $draft->ownText();
        $this->answer_mode = 'self';
        $this->closeAiPanel();
        $this->afterUsingAiText($draft);
    }

    /**
     * Hook for screens that do more once the mentee takes an AI text as their base (STAR+L carry-over).
     */
    protected function afterUsingAiText(JourneyAiDraft $draft): void {}

    /**
     * Hide the AI panel and keep the mentee's own version.
     */
    public function closeAiPanel(): void
    {
        $this->ai_draft_id = null;
        $this->ai_text = '';
        $this->ai_kind = '';
        $this->ai_sources = [];
        $this->ai_notes = [];
        $this->ai_error = null;
    }

    /**
     * Switch between "Jawab sendiri" and "Minta bantuan AI".
     *
     * @param  string  $mode  self | ai.
     */
    public function setAnswerMode(string $mode): void
    {
        $this->answer_mode = $mode === 'ai' ? 'ai' : 'self';
        $this->ai_error = null;
    }

    /**
     * Remaining AI requests today.
     */
    public function aiRemaining(): int
    {
        return app(JourneyAiServiceInterface::class)->remaining($this->currentUser());
    }

    /**
     * Run an AI request and show its result in the panel.
     *
     * @param  Closure(JourneyAiServiceInterface, User): JourneyAiDraft  $request
     */
    protected function askAi(Closure $request): void
    {
        $this->ai_error = null;

        try {
            $draft = $request(app(JourneyAiServiceInterface::class), $this->currentUser());
        } catch (JourneyAiException $exception) {
            $this->ai_error = $exception->getMessage();

            return;
        }

        $this->ai_draft_id = $draft->id;
        $this->ai_text = $draft->body;
        $this->ai_kind = $draft->kind;
        $this->ai_sources = $draft->sources();
        $this->ai_notes = $draft->notes();

        $this->dispatch('sfx', name: 'ai');
    }

    /**
     * Restore the meter for an answer saved from an AI text.
     */
    protected function restoreMeter(?int $draft_id): void
    {
        $this->draft_id = null;
        $this->meter_source = '';
        $this->meter_own = '';

        if ($draft_id === null) {
            return;
        }

        $draft = JourneyAiDraft::query()->where('user_id', $this->currentUser()->id)->find($draft_id);

        if ($draft instanceof JourneyAiDraft) {
            $this->draft_id = $draft->id;
            $this->meter_source = $draft->body;
            $this->meter_own = $draft->ownText();
        }
    }

    /**
     * The signed-in mentee.
     */
    protected function currentUser(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
