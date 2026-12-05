<?php

use App\Ai\Agents\JourneyWritingAgent;
use App\Contracts\JourneyAiServiceInterface;
use App\Livewire\Journey\ExperienceEditor;
use App\Models\JourneyAiDraft;
use App\Models\JourneyExperience;
use App\Models\User;
use Livewire\Livewire;

/**
 * "Rapikan AI" on a long STAR+L story (revisi 2026-12-05): the story is tidied, what belongs to a LATER part moves
 * there as an offer (never an answer), earlier parts are never touched, and the button shows on every part.
 */
beforeEach(fn () => config(['journey.ai.diamond_cost' => 0]));

$story = 'Jadi waktu itu sekolahnya nggak punya kebun. Aku lalu merancang enam sesi kelas kebun dan mengajak lima teman jadi fasilitator. Akhirnya sekolah bikin kebun jadi kegiatan tiap Jumat. Aku belajar anak lebih cepat paham lewat praktik.';

test('the sort prompt carries the STAR+L guide and only the later parts', function () use ($story) {
    JourneyWritingAgent::fake([['text' => 'Aku merancang enam sesi kelas kebun dan mengajak lima teman jadi fasilitator.', 'notes' => [], 'carry' => []]]);
    $user = User::factory()->create();
    $experience = JourneyExperience::factory()->for($user)->create();

    app(JourneyAiServiceInterface::class)->tidyExperiencePart($user, $experience, 'aksi', $story);

    JourneyWritingAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, '<panduan_starl>')
        && str_contains($prompt->prompt, '<bagian_berikutnya>hasil, pelajaran</bagian_berikutnya>')
        && str_contains($prompt->prompt, 'Sudah ditulis di situasi'));
});

test('moved text only lands in later parts and becomes an offer once the mentee uses the tidy', function () use ($story) {
    JourneyWritingAgent::fake([[
        'text' => 'Aku merancang enam sesi kelas kebun dan mengajak lima teman jadi fasilitator.',
        'notes' => ['Bagian situasi sudah ada, jadi tidak diulang.'],
        'carry' => [
            ['part' => 'hasil', 'text' => 'Sekolah menjadikan kebun kegiatan tiap Jumat.'],
            ['part' => 'pelajaran', 'text' => 'Aku belajar anak lebih cepat paham lewat praktik.'],
            ['part' => 'situasi', 'text' => 'Sekolahnya tidak punya kebun.'],
        ],
    ]]);
    $user = User::factory()->create();
    $experience = JourneyExperience::factory()->for($user)->create(['result' => null, 'lesson' => null]);
    $situation_before = $experience->situation;

    Livewire::actingAs($user)
        ->test(ExperienceEditor::class, ['experience' => $experience, 'part' => 'aksi'])
        ->set('answer', $story)
        ->call('requestTidy')
        ->assertSet('ai_kind', 'tidy')
        ->call('rewriteWithOwnStyle')
        ->assertSet('answer', 'Aku merancang enam sesi kelas kebun dan mengajak lima teman jadi fasilitator.');

    $carried = JourneyAiDraft::query()->where('kind', 'carry')->pluck('body', 'subject_key')->all();

    expect($carried)->toBe([
        $experience->id.'.hasil' => 'Sekolah menjadikan kebun kegiatan tiap Jumat.',
        $experience->id.'.pelajaran' => 'Aku belajar anak lebih cepat paham lewat praktik.',
    ])->and($experience->refresh()->situation)->toBe($situation_before)
        ->and($experience->result)->toBeNull();

    // The next part offers the moved text; the mentee still decides and saves it.
    Livewire::actingAs($user)
        ->test(ExperienceEditor::class, ['experience' => $experience, 'part' => 'hasil'])
        ->assertSet('answer', '')
        ->assertSet('ai_text', 'Sekolah menjadikan kebun kegiatan tiap Jumat.')
        ->assertSet('carried_from', 'Aksi')
        ->assertSee('Lanjutan ceritamu dari bagian Aksi')
        ->call('rewriteWithOwnStyle')
        ->assertSet('answer', 'Sekolah menjadikan kebun kegiatan tiap Jumat.');
});

test('declining the tidy keeps nothing for the later parts', function () use ($story) {
    JourneyWritingAgent::fake([['text' => 'Versi rapi.', 'notes' => [], 'carry' => [['part' => 'hasil', 'text' => 'Kebun jadi rutin.']]]]);
    $user = User::factory()->create();
    $experience = JourneyExperience::factory()->for($user)->create(['result' => null]);

    Livewire::actingAs($user)
        ->test(ExperienceEditor::class, ['experience' => $experience, 'part' => 'aksi'])
        ->set('answer', $story)
        ->call('requestTidy')
        ->call('closeAiPanel');

    expect(JourneyAiDraft::query()->where('kind', 'carry')->count())->toBe(0);
});

test('Rapikan AI shows on every STAR+L part and on self-written questions', function () {
    $user = User::factory()->profiled()->create();
    $experience = JourneyExperience::factory()->for($user)->create();

    foreach (['situasi', 'tugas', 'aksi', 'hasil', 'pelajaran'] as $part) {
        Livewire::actingAs($user)
            ->test(ExperienceEditor::class, ['experience' => $experience, 'part' => $part])
            ->assertSeeHtml('data-test="request-tidy"');
    }
});
