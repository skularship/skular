<?php

namespace App\Livewire\Journey;

use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Livewire\Concerns\WritesWithAiHelp;
use App\Models\JourneyAnswer;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One Langkah 2/3 question per screen (/kenali-diri/tanya/{key}), ESTAFET QuestionView.
 *
 * M1 is written alone, M2 can be tidied after the mentee writes, M3 lets AI
 * draft from saved facts once prerequisites are met, M4 lets AI prepare
 * non-personal material. Locked steps show a lock screen instead.
 */
#[Title('Kenali diri')]
class Question extends Component
{
    use CelebratesSmallWins;
    use WritesWithAiHelp;

    /**
     * Question key, e.g. "ikigai.suka".
     */
    #[Locked]
    public string $key = '';

    /**
     * Load the question and the mentee's saved answer.
     *
     * @param  string  $key  Question key from the route.
     */
    public function mount(string $key): void
    {
        $question = app(JourneyContentServiceInterface::class)->question($key);

        abort_if($question === null, 404);

        $this->key = $key;

        $saved = JourneyAnswer::query()->where('user_id', $this->currentUser()->id)->where('question_key', $key)->first();

        $this->answer = $saved instanceof JourneyAnswer ? $saved->body : '';
        $this->restoreMeter($saved?->journey_ai_draft_id);
        $this->answer_mode = $question['mode'] === 'M4' && $this->answer === '' ? 'ai' : 'self';
    }

    /**
     * Ask AI for a draft (M3) or material (M4).
     */
    public function requestDraft(): void
    {
        $this->askAi(fn (JourneyAiServiceInterface $ai, User $user) => $ai->draftAnswer($user, $this->key));
    }

    /**
     * Ask AI to tidy the mentee's own text (M2).
     */
    public function requestTidy(): void
    {
        $this->askAi(fn (JourneyAiServiceInterface $ai, User $user) => $ai->tidyAnswer($user, $this->key, $this->answer));
    }

    /**
     * Save the answer and go to the next question (or the step's end screen).
     */
    public function save(): void
    {
        try {
            app(JourneyServiceInterface::class)->saveAnswer($this->currentUser(), $this->key, $this->answer, $this->draft_id);
        } catch (ValidationException $exception) {
            $this->addError('answer', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: 'success');
        $this->smallWin(__('Satu jawaban lagi beres!'));
        $this->redirect($this->nextUrl(), navigate: true);
    }

    /**
     * URL after saving: next question of the step, then Peta diri, 3B, the Daftar path (after Wawancara) or Profil Diri.
     */
    private function nextUrl(): string
    {
        $content = app(JourneyContentServiceInterface::class);
        $question = $content->question($this->key) ?? [];
        $step = $content->steps()[$question['step']] ?? null;

        if ($step === null) {
            return route('journey.index');
        }

        $keys = array_keys($step['questions']);
        $index = array_search($this->key, $keys, true);
        $next = is_int($index) ? ($keys[$index + 1] ?? null) : null;

        if ($next !== null) {
            return route('journey.question', ['key' => $next]);
        }

        if ($question['step'] === 'l2') {
            return route('journey.map');
        }

        // Langkah 5 is the last stop of the Daftar path.
        if ($question['step'] === 'l5') {
            return route('dashboard');
        }

        if ($question['step'] === 'l3a') {
            $snapshot = app(JourneyServiceInterface::class)->snapshot($this->currentUser());
            $first_3b = array_key_first($content->steps()['l3b']['questions'] ?? []);

            if ($snapshot->needs_3b && ! $snapshot->l3b_done && $first_3b !== null) {
                return route('journey.question', ['key' => $first_3b]);
            }
        }

        return route('profile.self');
    }

    /**
     * Render the question screen.
     *
     * @return View The livewire.journey.question view.
     */
    public function render(): View
    {
        $content = app(JourneyContentServiceInterface::class);
        $journey = app(JourneyServiceInterface::class);
        $question = $content->question($this->key) ?? [];
        $step = $content->steps()[$question['step']];
        $keys = array_keys($step['questions']);
        $index = (int) array_search($this->key, $keys, true);
        $snapshot = $journey->snapshot($this->currentUser());

        $tone = match ($question['group'] ?? '') {
            'SWOT', 'Solusi' => 'leaf',
            'Benang merah' => 'honey',
            'Arah' => 'coral',
            'Wawancara' => 'navy',
            'Masalah' => 'tangerine',
            default => 'sky',
        };

        return view('livewire.journey.question', [
            'question' => $question,
            'step' => $step,
            'keys' => $keys,
            'index' => $index,
            'snapshot' => $snapshot,
            'open' => (bool) ($snapshot->unlocked[$question['step']] ?? false),
            'prereq' => $journey->prerequisites($snapshot, $this->key),
            'tone' => $tone,
            // The Daftar step this question belongs to, for the "Kenapa langkah ini penting?" fold.
            'path_step' => match ($question['step'] ?? '') {
                'l2' => 'nyambung',
                'l3a', 'l3b' => 'mimpi',
                'l5' => 'wawancara',
                default => null,
            },
            'back' => $index > 0 ? route('journey.question', ['key' => $keys[$index - 1]]) : route('journey.step', ['step' => $question['step']]),
            // Revisi 2026-12-05: sub-steps can be jumped between (tap a segment, the arrows, or swipe) without saving.
            'prev_url' => $index > 0 ? route('journey.question', ['key' => $keys[$index - 1]]) : null,
            'next_url' => isset($keys[$index + 1]) ? route('journey.question', ['key' => $keys[$index + 1]]) : null,
            'overview_url' => route('journey.step', ['step' => $question['step']]),
            'save_label' => $index + 1 < count($keys) ? __('Lanjut') : __('Selesai langkah ini'),
            'ai_remaining' => $this->aiRemaining(),
            'content' => $content,
        ]);
    }
}
