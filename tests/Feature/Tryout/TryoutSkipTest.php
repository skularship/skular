<?php

use App\Contracts\TryoutAnswerServiceInterface;
use App\Contracts\TryoutAttemptServiceInterface;
use App\Enums\TryoutMode;
use App\Exceptions\TryoutAnswerRejectedException;
use App\Livewire\Tryout\Sections\ObjectiveSection;
use App\Models\Tryout;
use App\Models\TryoutAnswer;
use App\Models\TryoutQuestion;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->tryout = Tryout::factory()->withIeltsSections(question_count: 4, units: 2, per_level: 2)->create();
    $this->attempts = app(TryoutAttemptServiceInterface::class);
    $this->answers = app(TryoutAnswerServiceInterface::class);
    $this->attempt = $this->attempts->start($this->user, $this->tryout, TryoutMode::Practice);
    $this->section = $this->attempts->currentSection($this->attempt);
});

test('lewati dulu sets the question aside and serves another one', function () {
    $first = $this->answers->currentQuestion($this->section);

    $result = $this->answers->skipObjective($this->section, $first->code);

    expect($result->next_question->code)->not->toBe($first->code)
        ->and(TryoutAnswer::query()->whereHas('question', fn ($q) => $q->where('code', $first->code))->first()->skipped_at)->not->toBeNull();

    $states = collect($this->answers->questionSlots($this->section))->pluck('state', 'code');

    expect($states[$first->code])->toBe('skipped')
        ->and($states[$result->next_question->code])->toBe('current');
});

test('a skipped question can be opened again and the active one is set aside', function () {
    $first = $this->answers->currentQuestion($this->section);
    $second = $this->answers->skipObjective($this->section, $first->code)->next_question;

    $view = $this->answers->openSkipped($this->section, $first->code);

    $states = collect($this->answers->questionSlots($this->section))->pluck('state', 'code');

    expect($view->code)->toBe($first->code)
        ->and($states[$first->code])->toBe('current')
        ->and($states[$second->code])->toBe('skipped');

    $key = TryoutQuestion::query()->where('code', $first->code)->value('answer_key');
    $this->answers->answerObjective($this->section, $first->code, (string) $key);

    expect(TryoutAnswer::query()->whereNotNull('answered_at')->count())->toBe(1);
});

test('skipped questions come back once nothing new is left', function () {
    $first = $this->answers->currentQuestion($this->section);
    $this->answers->skipObjective($this->section, $first->code);

    // Answer everything else; the last answer must bring the skipped question back.
    for ($i = 0; $i < 3; $i++) {
        $view = $this->answers->currentQuestion($this->section);
        $this->answers->answerObjective($this->section, $view->code, 'A');
    }

    expect($this->answers->currentQuestion($this->section)?->code)->toBe($first->code);

    expect(fn () => $this->answers->skipObjective($this->section, $first->code))
        ->toThrow(TryoutAnswerRejectedException::class);
});

test('an exam whose real test does not allow skipping refuses it', function () {
    $this->tryout->forceFill(['exam_type' => 'toefl'])->save();
    $first = $this->answers->currentQuestion($this->section->fresh());

    expect(fn () => $this->answers->skipObjective($this->section->fresh(), $first->code))
        ->toThrow(TryoutAnswerRejectedException::class);
});

test('an answered question can be opened again and its answer changed while the subtest runs', function () {
    $first = $this->answers->currentQuestion($this->section);
    $key = (string) TryoutQuestion::query()->where('code', $first->code)->value('answer_key');
    $wrong = $key === 'A' ? 'B' : 'A';

    $next = $this->answers->answerObjective($this->section, $first->code, $wrong)->next_question;

    $opened = $this->answers->openAnswered($this->section, $first->code);

    expect($opened['question']->code)->toBe($first->code)
        ->and($opened['response'])->toBe($wrong);

    $this->answers->reviseObjective($this->section, $first->code, $key);

    $row = TryoutAnswer::query()->whereHas('question', fn ($q) => $q->where('code', $first->code))->first();

    expect($row->response)->toBe($key)
        ->and($row->is_correct)->toBeTrue()
        // The active question is still the one that was waiting.
        ->and($this->answers->currentQuestion($this->section)?->code)->toBe($next->code);
});

test('changing an answer is refused for exams that lock answers', function () {
    $this->tryout->forceFill(['exam_type' => 'toefl'])->save();
    $section = $this->section->fresh();
    $first = $this->answers->currentQuestion($section);
    $this->answers->answerObjective($section, $first->code, 'A');

    expect(fn () => $this->answers->openAnswered($section->fresh(), $first->code))
        ->toThrow(TryoutAnswerRejectedException::class)
        ->and(fn () => $this->answers->reviseObjective($section->fresh(), $first->code, 'B'))
        ->toThrow(TryoutAnswerRejectedException::class);
});

test('a number not served yet can be jumped to from the panel; questions on the way are skipped', function () {
    $this->actingAs($this->user);

    $component = Livewire\Livewire::test(ObjectiveSection::class, ['attempt_section_id' => $this->section->id])
        ->call('dismissBlockIntro')
        ->assertSeeHtml('data-test="jump-slot"')
        ->call('jumpTo', 3);

    expect($component->get('question')['sequence'])->toBe(3);

    $states = collect($this->answers->questionSlots($this->section))->pluck('state', 'sequence');

    expect($states[1])->toBe('skipped')
        ->and($states[2])->toBe('skipped')
        ->and($states[3])->toBe('current');
});
