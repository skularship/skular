<?php

use App\Ai\Agents\JourneyWritingAgent;
use App\Contracts\CoinServiceInterface;
use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\OriginalityCheckerInterface;
use App\Exceptions\JourneyAiException;
use App\Models\JourneyAiDraft;
use App\Models\JourneyAiUsage;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\User;

/**
 * AI help in Kenali Diri: drafts only after the prerequisites, never saved as
 * the answer, quota reserved and given back on failure, and the "Kata-katamu"
 * meter only counting text copied from the AI.
 */
// AI requests cost Diamond since 2026-12-05; these tests cover the AI flow itself, the Diamond charge has its own tests.
beforeEach(fn () => config(['journey.ai.diamond_cost' => 0]));

function aiReadyMentee(): User
{
    $user = User::factory()->profiled()->create();
    JourneyExperience::factory()->count(5)->for($user)->create();
    app(JourneyServiceInterface::class)->setChampions(
        $user,
        JourneyExperience::query()->where('user_id', $user->id)->pluck('id')->take(3)->all(),
    );

    return $user;
}

test('a draft is refused until the prerequisites are met and costs no quota', function () {
    JourneyWritingAgent::fake()->preventStrayPrompts();
    $user = User::factory()->profiled()->create();

    expect(fn () => app(JourneyAiServiceInterface::class)->draftAnswer($user, 'ikigai.suka'))
        ->toThrow(JourneyAiException::class);

    expect(JourneyAiUsage::query()->count())->toBe(0)
        ->and(JourneyAiDraft::query()->count())->toBe(0);
});

test('a self-written question never gets an AI draft', function () {
    JourneyWritingAgent::fake()->preventStrayPrompts();
    $user = aiReadyMentee();

    expect(fn () => app(JourneyAiServiceInterface::class)->draftAnswer($user, 'swot.w'))
        ->toThrow(JourneyAiException::class, 'dijawab sendiri');
});

test('a draft is stored as a suggestion, not as the answer, and uses one quota', function () {
    JourneyWritingAgent::fake([['text' => 'Aku suka ngajarin adik-adik — apalagi soal hitungan.', 'notes' => ['Tambah contoh kapan terakhir kamu begitu.']]])->preventStrayPrompts();
    $user = aiReadyMentee();
    $service = app(JourneyAiServiceInterface::class);
    $before = $service->remaining($user);

    $draft = $service->draftAnswer($user, 'ikigai.suka');

    expect($draft->user_id)->toBe($user->id)
        ->and($draft->body)->not->toContain('—')
        ->and($draft->notes())->toHaveCount(1)
        ->and(JourneyAnswer::query()->where('user_id', $user->id)->count())->toBe(0)
        ->and($service->remaining($user))->toBe($before - 1);
});

test('a failed AI call gives the quota back', function () {
    JourneyWritingAgent::fake(fn () => throw new RuntimeException('provider down'));
    $user = aiReadyMentee();
    $service = app(JourneyAiServiceInterface::class);
    $before = $service->remaining($user);

    expect(fn () => $service->draftAnswer($user, 'ikigai.suka'))->toThrow(JourneyAiException::class);

    expect($service->remaining($user))->toBe($before)
        ->and(JourneyAiDraft::query()->count())->toBe(0);
});

test('the daily quota blocks further requests without calling the model', function () {
    config(['journey.ai.daily_limit' => 1]);
    JourneyWritingAgent::fake([['text' => 'Draf satu.', 'notes' => []]])->preventStrayPrompts();
    $user = aiReadyMentee();
    $service = app(JourneyAiServiceInterface::class);

    $service->draftAnswer($user, 'ikigai.suka');

    expect(fn () => $service->draftAnswer($user, 'ikigai.kuasai'))->toThrow(JourneyAiException::class, 'Jatah bantuan AI');
});

test('tidying needs the mentee to write first', function () {
    JourneyWritingAgent::fake()->preventStrayPrompts();
    $user = aiReadyMentee();
    $experience = JourneyExperience::factory()->for($user)->started()->create();

    expect(fn () => app(JourneyAiServiceInterface::class)->tidyExperiencePart($user, $experience, 'situasi', 'Pendek.'))
        ->toThrow(JourneyAiException::class);
});

test('saving an answer from a draft stores the meter value and keeps one row per question', function () {
    $user = aiReadyMentee();
    $draft = JourneyAiDraft::query()->create([
        'user_id' => $user->id,
        'subject_type' => 'answer',
        'subject_key' => 'ikigai.suka',
        'kind' => 'draft',
        'body' => 'Aku suka menjelaskan pelajaran ke adik kelas sampai mereka paham betul.',
    ]);
    $journey = app(JourneyServiceInterface::class);

    $journey->saveAnswer($user, 'ikigai.suka', 'Aku suka menjelaskan pelajaran ke adik kelas sampai mereka paham betul.', $draft->id);
    $answer = $journey->saveAnswer($user, 'ikigai.suka', 'Aku paling semangat waktu ngajarin adik kelas matematika di teras rumah, lupa waktu.', $draft->id);

    expect(JourneyAnswer::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and($answer->attempts)->toBe(2);
});

test('the meter counts only text copied from the AI, not the mentee own words', function () {
    $meter = app(OriginalityCheckerInterface::class);
    $ai = 'Aku suka menjelaskan pelajaran ke adik kelas sampai mereka paham betul dan senang.';

    expect($meter->percent($ai, $ai))->toBe(0)
        ->and($meter->percent('Waktu SMP aku ngajarin tetangga baca tiap sore di teras rumah nenek.', $ai))->toBe(100)
        // The mentee wrote this first and the AI only tidied it: it stays theirs.
        ->and($meter->percent($ai, $ai, $ai))->toBe(100)
        ->and($meter->copiedSentences($ai, $ai))->not->toBeEmpty();
});

test('another mentee cannot use someone else draft', function () {
    $owner = aiReadyMentee();
    $other = aiReadyMentee();
    $draft = JourneyAiDraft::query()->create([
        'user_id' => $owner->id,
        'subject_type' => 'answer',
        'subject_key' => 'ikigai.suka',
        'kind' => 'draft',
        'body' => 'Draf milik orang lain.',
    ]);

    $answer = app(JourneyServiceInterface::class)->saveAnswer($other, 'ikigai.suka', 'Jawabanku sendiri yang aku tulis dari nol.', $draft->id);

    expect($answer->journey_ai_draft_id)->toBeNull()
        ->and($answer->originality)->toBeNull();
});

test('an AI request costs one Diamond, refused without balance, refunded when the call fails', function () {
    // Pro-price assertions; the non-Pro 2x is covered in TryoutPagesTest.
    config(['coins.non_pro_multiplier' => 1]);
    config(['journey.ai.diamond_cost' => 1, 'coins.effort.enabled' => false]);
    $user = aiReadyMentee();
    $service = app(JourneyAiServiceInterface::class);
    $coins = app(CoinServiceInterface::class);

    JourneyWritingAgent::fake()->preventStrayPrompts();
    expect(fn () => $service->draftAnswer($user, 'ikigai.suka'))->toThrow(JourneyAiException::class, 'Diamond');
    expect(JourneyAiDraft::query()->count())->toBe(0)
        ->and($service->remaining($user))->toBe((int) config('journey.ai.daily_limit'));

    $coins->credit($user, 3, 'admin', 'test:seed');

    JourneyWritingAgent::fake([['text' => 'Aku suka mengajar adik kelas.']])->preventStrayPrompts();
    $service->draftAnswer($user, 'ikigai.suka');
    expect($coins->balance($user->fresh()))->toBe(2);

    JourneyWritingAgent::fake(fn () => throw new RuntimeException('provider down'))->preventStrayPrompts();
    expect(fn () => $service->draftAnswer($user, 'ikigai.suka'))->toThrow(JourneyAiException::class);
    expect($coins->balance($user->fresh()))->toBe(2);
});

test('every missing prerequisite comes with a direct link to where it is filled', function () {
    $user = User::factory()->profiled()->create();
    $journey = app(JourneyServiceInterface::class);
    $check = $journey->prerequisites($journey->snapshot($user), 'ikigai.suka');

    expect($check['ok'])->toBeFalse()
        ->and($check['links'])->toHaveCount(count($check['missing']))
        ->and($check['links'][0]['url'])->toStartWith('http');
});
