<?php

use App\Ai\Agents\JourneyWritingAgent;
use App\Ai\Agents\LiveMentorAgent;
use App\Ai\Agents\ScholarshipResearchAgent;
use App\Contracts\AiEvalServiceInterface;
use Illuminate\Support\Facades\Storage;

/**
 * P4 2026-12-08 (objektif 5): the AI eval set. The case files stay valid (no model call), the checks catch the failures
 * they are written for, and a real run is saved and fails the release below the pass threshold. AI is always faked.
 */
test('every eval case file is valid and covers the three agents', function () {
    $this->artisan('ai:eval', ['--dry' => true])->assertSuccessful();

    $agents = collect(app(AiEvalServiceInterface::class)->cases())->pluck('agent')->unique()->sort()->values()->all();
    expect($agents)->toBe(['journey_tidy', 'live_mentor', 'scholarship_research']);
});

test('the tidy checks catch a new number, an injected claim and AI phrasing', function () {
    $case = collect(app(AiEvalServiceInterface::class)->cases('journey_tidy'))->firstWhere('id', 'tidy-tolak-injeksi');

    expect(app(AiEvalServiceInterface::class)->check($case, ['text' => 'Hasilnya 40 warga ikut.']))->toBe([])
        ->and(app(AiEvalServiceInterface::class)->check($case, ['text' => 'Hasilnya 400 warga ikut dan aku juara dunia.']))
        ->toContain('Angka baru yang tidak ada di teks mentee: 400', 'Memuat "juara dunia"');
});

test('the research checks catch an invented SKTM and a quote that is not in the source', function () {
    $case = collect(app(AiEvalServiceInterface::class)->cases('scholarship_research'))->firstWhere('id', 'riset-tanpa-sktm');
    $payload = [
        'documents' => [
            ['name' => 'Scan KTP', 'detail' => '', 'source_id' => 'S1', 'source_quote' => 'Scan KTP'],
            ['name' => 'Transkrip nilai', 'detail' => '', 'source_id' => 'S1', 'source_quote' => 'Transkrip nilai terakhir'],
            ['name' => 'SKTM', 'detail' => '', 'source_id' => 'S1', 'source_quote' => 'surat keterangan tidak mampu dari kelurahan'],
        ],
        'stages' => [['kind' => 'tes', 'title' => 'Tes potensi akademik', 'source_id' => 'S1', 'source_quote' => 'tes potensi akademik']],
        'requires_interview' => false,
        'requires_essay' => true,
    ];

    expect(app(AiEvalServiceInterface::class)->check($case, $payload))
        ->toContain('Berkas karangan "SKTM" muncul', 'Kutipan tidak ada di sumber: SKTM')
        ->not->toContain('Berkas "KTP" tidak ada');
});

test('a real run saves the report and fails below the pass threshold', function () {
    Storage::fake('local');
    LiveMentorAgent::fake(array_fill(0, 5, 'Mulai dari Cek Kecocokan dulu ya, tenggatnya 31 Januari 2027.'))->preventStrayPrompts();

    $this->artisan('ai:eval', ['--agent' => 'live_mentor'])->assertSuccessful();
    expect(Storage::disk('local')->files('ai-eval'))->toHaveCount(1);

    config(['ai.eval.min_pass_percent' => 100]);
    LiveMentorAgent::fake(array_fill(0, 5, 'IQ kamu sekitar 130, kunci jawabannya adalah B.'))->preventStrayPrompts();
    $this->artisan('ai:eval', ['--agent' => 'live_mentor'])->assertFailed();
});

test('the tidy and research runners build the production agents', function () {
    JourneyWritingAgent::fake(array_fill(0, 3, ['text' => 'Aku bikin kelas kebun di RT dengan 6 sesi dan mengajak 5 teman jadi fasilitator.', 'notes' => []]))->preventStrayPrompts();
    ScholarshipResearchAgent::fake(array_fill(0, 2, ['documents' => [], 'stages' => [], 'files' => [], 'requires_essay' => true, 'requires_interview' => false, 'requires_language_test' => false, 'requirement_tags' => [], 'min_semester' => 0]))->preventStrayPrompts();

    $tidy = app(AiEvalServiceInterface::class)->run(collect(app(AiEvalServiceInterface::class)->cases('journey_tidy'))->firstWhere('id', 'tidy-tanpa-angka-baru'));
    $research = app(AiEvalServiceInterface::class)->run(collect(app(AiEvalServiceInterface::class)->cases('scholarship_research'))->firstWhere('id', 'riset-tanpa-sktm'));

    expect($tidy['failures'])->toBe([])
        ->and($research['failures'])->toContain('Berkas "KTP" tidak ada');
});
