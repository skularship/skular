<?php

use App\Ai\Agents\JourneyWritingAgent;
use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Exceptions\JourneyAiException;
use App\Models\ChecklistItem;
use App\Models\EssayBlock;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Jalur: essays are saved per block by the mentee, the hook is always their
 * own, berkas progress is the same batched or one by one, and nobody can
 * write into another mentee's Jalur.
 */
// AI requests cost Diamond since 2026-12-05; these tests cover the AI flow itself, the Diamond charge has its own tests.
beforeEach(fn () => config(['journey.ai.diamond_cost' => 0]));

test('an essay block is saved per jalur and a finished block cannot be empty', function () {
    $user = User::factory()->profiled()->create();
    $application = ScholarshipApplication::factory()->for($user)->create();
    $tracks = app(ScholarshipTrackServiceInterface::class);

    expect(fn () => $tracks->saveEssayBlock($user, $application, 'hook', '   ', true, null))->toThrow(ValidationException::class);
    expect(fn () => $tracks->saveEssayBlock($user, $application, 'bukan_blok', 'Isi.', false, null))->toThrow(ValidationException::class);

    $tracks->saveEssayBlock($user, $application, 'hook', 'Malam itu adikku bertanya kenapa sekolahnya berhenti.', true, null);
    $tracks->saveEssayBlock($user, $application, 'hook', 'Malam itu adikku bertanya kenapa dia tidak sekolah lagi.', true, null);

    expect(EssayBlock::query()->where('scholarship_application_id', $application->id)->count())->toBe(1);
});

test('another mentee cannot write into a jalur', function () {
    $owner = User::factory()->profiled()->create();
    $other = User::factory()->profiled()->create();
    $application = ScholarshipApplication::factory()->for($owner)->create();

    expect(fn () => app(ScholarshipTrackServiceInterface::class)->saveEssayBlock($other, $application, 'hook', 'Isi.', false, null))
        ->toThrow(AuthorizationException::class);
});

test('the essay hook is never drafted by AI', function () {
    JourneyWritingAgent::fake()->preventStrayPrompts();
    $user = User::factory()->profiled()->create();
    $application = ScholarshipApplication::factory()->for($user)->create();

    expect(fn () => app(JourneyAiServiceInterface::class)->draftEssayBlock($user, $application, 'hook'))
        ->toThrow(JourneyAiException::class);
});

test('batched berkas progress matches the one-by-one value', function () {
    $user = User::factory()->profiled()->create();
    $first = ScholarshipApplication::factory()->for($user)->create();
    $second = ScholarshipApplication::factory()->for($user)->create();
    ChecklistItem::query()->create(['scholarship_application_id' => $first->id, 'label' => 'Transkrip', 'position' => 1, 'is_done' => true]);
    ChecklistItem::query()->create(['scholarship_application_id' => $second->id, 'label' => 'transkrip ', 'position' => 1, 'is_done' => false]);
    ChecklistItem::query()->create(['scholarship_application_id' => $second->id, 'label' => 'Surat rekomendasi', 'position' => 2, 'is_done' => false]);
    $tracks = app(ScholarshipTrackServiceInterface::class);

    $batched = $tracks->progressFor($user, collect([$first, $second]), false);

    expect($batched[$first->id])->toBe($tracks->progress($first, false))
        ->and($batched[$second->id])->toBe($tracks->progress($second, false));
});
