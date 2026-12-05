<?php

use App\Ai\Agents\EssayDraftAgent;
use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Exceptions\JourneyAiException;
use App\Livewire\Track\Essay;
use App\Models\EssayBlock;
use App\Models\JourneyAiDraft;
use App\Models\JourneyAiUsage;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\ScholarshipApplication;
use App\Models\Subscription;
use App\Models\User;
use Livewire\Livewire;

/**
 * Revisi 2026-12-05 on the essay page: free canvas next to the blocks (never overwriting block text), real excerpts
 * per block without percentages, and "Isi dengan AI" for the whole essay (opens after every experience and the
 * benang merah; stored as a draft with a paraphrase checklist, never as the essay).
 */
// AI requests cost Diamond since 2026-12-05; these tests cover the AI flow itself, the Diamond charge has its own tests.
// The editor behaviour is tested here with the essay open for everyone; the Pro gate has its own tests below.
beforeEach(fn () => config(['journey.ai.diamond_cost' => 0, 'plans.free.essay' => true]));

function essayMentee(bool $ready = true): User
{
    $user = User::factory()->profiled()->create();
    JourneyExperience::factory()->count(5)->for($user)->create();
    app(JourneyServiceInterface::class)->setChampions($user, JourneyExperience::query()->where('user_id', $user->id)->pluck('id')->take(3)->all());

    if ($ready) {
        JourneyAnswer::query()->create(['user_id' => $user->id, 'question_key' => 'benang_merah', 'body' => 'Aku selalu bikin belajar jadi lebih dekat buat anak-anak.', 'mode' => 'self', 'attempts' => 1]);
    }

    return $user;
}

test('the essay page shows word ranges instead of percentages and real excerpts per block', function () {
    $user = essayMentee();
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $user->id]);

    $html = $this->actingAs($user)->get(route('jalur.esai', $application))->assertOk()
        ->assertSeeHtml('data-test="essay-mode-canvas"')
        ->assertSeeHtml('data-test="essay-real-examples"')
        ->assertSeeHtml('data-test="essay-pitfalls"')
        ->assertSee('Esai lolos 2025')
        ->getContent();

    expect($html)->not->toMatch('/<span class="num text-xs text-muted">\d+%<\/span>/');
});

test('Isi dengan AI stays locked until the benang merah is filled, without calling the model', function () {
    EssayDraftAgent::fake()->preventStrayPrompts();
    $user = essayMentee(ready: false);
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $user->id]);

    expect(app(JourneyAiServiceInterface::class)->fullEssayReadiness($user)['ok'])->toBeFalse();
    expect(fn () => app(JourneyAiServiceInterface::class)->draftFullEssay($user, $application))->toThrow(JourneyAiException::class);
    expect(JourneyAiUsage::query()->where('user_id', $user->id)->value('count') ?? 0)->toBe(0);

    $this->actingAs($user)->get(route('jalur.esai', $application))->assertOk()->assertSee('benang merah')->assertDontSeeHtml('data-test="request-full-draft"');
});

test('the whole-essay draft is stored as a draft with a checklist and only reaches the canvas on request', function () {
    EssayDraftAgent::fake([[
        'text' => "Paragraf pembuka dari ceritaku.\n\nRencana [angka anggota] orang.",
        'notes' => ['Isi angka anggota.'],
        'suggestions' => ['Ganti pembuka dengan kejadian di kelas kebun.'],
    ]])->preventStrayPrompts();

    $user = essayMentee();
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $user->id]);
    EssayBlock::query()->create(['scholarship_application_id' => $application->id, 'block_key' => 'hook', 'body' => 'Hook versiku sendiri.', 'is_done' => true]);

    $component = Livewire::actingAs($user)->test(Essay::class, ['application' => $application])
        ->call('requestFullDraft')
        ->assertSet('full_draft', true)
        ->assertSeeHtml('data-test="paraphrase-checklist"')
        ->assertSee('Ganti pembuka dengan kejadian di kelas kebun.')
        ->assertSee('Isi semua [penanda] dengan data dan angka milikmu.');

    EssayDraftAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, '<rencana_esai>') && str_contains($prompt->prompt, 'Aku selalu bikin belajar'));

    $draft = JourneyAiDraft::query()->where('user_id', $user->id)->sole();
    expect($draft->subject_key)->toBe($application->id.'.full')
        ->and($application->fresh()->essay_canvas)->toBeNull();

    $component->call('useFullDraft')
        ->assertSet('essay_mode', 'canvas')
        ->assertSet('draft_id', $draft->id)
        ->assertSet('answer', $draft->body);

    // Not saved until the mentee saves; the hook block is untouched and the canvas started from the blocks.
    expect($application->fresh()->essay_canvas)->toBe('Hook versiku sendiri.')
        ->and(EssayBlock::query()->where('scholarship_application_id', $application->id)->value('body'))->toBe('Hook versiku sendiri.');

    $component->set('answer', 'Esai versiku sendiri yang sudah kutulis ulang dari awal.')->call('saveCanvas', true)->assertDispatched('celebrate');

    $fresh = $application->fresh();
    expect($fresh->essay_canvas)->toBe('Esai versiku sendiri yang sudah kutulis ulang dari awal.')
        ->and($fresh->essay_canvas_draft_id)->toBe($draft->id)
        ->and($fresh->essay_canvas_done_at)->not->toBeNull()
        ->and(app(ScholarshipTrackServiceInterface::class)->pathSummaries($user, collect([$fresh]), true)[$fresh->id]['essay_done'])->toBe(count(config('journey.essay.blocks')));
});

test('switching back to blocks keeps both texts', function () {
    $user = essayMentee();
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)->test(Essay::class, ['application' => $application])
        ->set('answer', 'Hook dari blok.')
        ->call('setMode', 'canvas')
        ->assertSet('answer', 'Hook dari blok.')
        ->set('answer', 'Kanvas lebih panjang.')
        ->call('setMode', 'blocks')
        ->assertSet('essay_mode', 'blocks')
        ->assertSet('answer', 'Hook dari blok.');

    expect($application->fresh()->essay_canvas)->toBe('Kanvas lebih panjang.')
        ->and($application->fresh()->essay_mode)->toBe('blocks');
});

test('the essay editor is Pro: a free mentee sees a sample under the cloud and cannot send anything', function () {
    config(['plans.free.essay' => false, 'pricing.enabled' => true]);
    $user = essayMentee();
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get(route('jalur.esai', $application))->assertOk()
        ->assertSeeHtml('data-test="essay-pro-locked"')
        ->assertSeeHtml('data-test="pro-cloud"')
        ->assertSeeHtml('data-test="why-esai"');

    Livewire::actingAs($user)->test(Essay::class, ['application' => $application])
        ->assertSet('pro_locked', true)
        ->call('selectBlock', 'hook')
        ->assertForbidden();

    $pro = essayMentee();
    Subscription::query()->create(['user_id' => $pro->id, 'plan' => 'pro_1bln', 'active_until' => now()->addMonth()]);
    $pro_application = ScholarshipApplication::factory()->primary()->create(['user_id' => $pro->id]);

    $this->actingAs($pro->fresh())->get(route('jalur.esai', $pro_application))->assertOk()
        ->assertDontSeeHtml('data-test="essay-pro-locked"');
});
