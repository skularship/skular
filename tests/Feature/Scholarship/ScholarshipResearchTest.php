<?php

use App\Ai\Agents\ScholarshipAnalysisAgent;
use App\Ai\Agents\ScholarshipResearchAgent;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipReportServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\ReportedField;
use App\Livewire\Scholarships\Show;
use App\Livewire\Track\Berkas;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipInfoReport;
use App\Models\ScholarshipStep;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Revisi 2026-12-06: the AI reads the official page first and lists the berkas (shared by every mentee), the mentee
 * ticks and saves, then the steps follow. Weekly refresh, reports read by the AI, escalation when still wrong.
 */

/**
 * A fake structured research result.
 *
 * @return array<string, mixed>
 */
function fakeResearch(): array
{
    return [
        'documents' => [
            ['name' => 'Transkrip nilai', 'detail' => 'Legalisir kampus.', 'required' => true, 'example' => 'transkrip_nama.pdf', 'source_id' => 'S1', 'source_quote' => 'Berkas: transkrip.'],
            ['name' => 'Surat rekomendasi', 'detail' => 'Dari dosen.', 'required' => false, 'example' => '', 'source_id' => 'umum', 'source_quote' => ''],
        ],
        'stages' => [
            ['kind' => 'berkas', 'title' => 'Seleksi administrasi', 'needs' => 'Berkas dicek lengkap atau belum.', 'example' => 'Semua berkas PDF rapi.', 'timing' => '', 'source_id' => 'S1', 'source_quote' => 'Berkas: transkrip.'],
            ['kind' => 'wawancara', 'title' => 'Wawancara', 'needs' => 'Panel menggali motivasimu.', 'example' => 'Cerita STAR dua menit.', 'timing' => 'Setelah administrasi', 'source_id' => 'umum', 'source_quote' => ''],
            ['kind' => 'aneh', 'title' => 'Pengumuman', 'needs' => '', 'example' => '', 'timing' => '', 'source_id' => 'S1', 'source_quote' => 'Berkas: transkrip.'],
        ],
        'files' => [
            ['title' => 'Guidebook 2027', 'url' => 'https://93.184.215.14/files/guidebook.pdf', 'kind' => 'guidebook'],
            ['title' => 'File karangan', 'url' => 'https://karangan.example/file.pdf', 'kind' => 'panduan'],
        ],
        'requires_essay' => true,
        'requires_interview' => true,
        'requires_language_test' => false,
        'requirement_tags' => ['rekomendasi'],
    ];
}

beforeEach(function () {
    Http::fake([
        '93.184.215.14/persyaratan' => Http::response('<html><body><p>Unggah surat rekomendasi dari dosen pembimbing.</p></body></html>', 200, ['Content-Type' => 'text/html']),
        '93.184.215.14/*' => Http::response('<html><body><p>Berkas: transkrip.</p><a href="/persyaratan">Persyaratan lengkap</a><a href="/files/guidebook.pdf">Guidebook 2027</a></body></html>', 200, ['Content-Type' => 'text/html']),
    ]);
});

test('the research keeps only berkas found in a source, and keeps only real file links', function () {
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);

    expect(app(ScholarshipResearchServiceInterface::class)->research($scholarship))->toBeTrue();

    $scholarship->refresh();

    // Keputusan Farhan 2026-12-08 (strict): "Surat rekomendasi" has no quote, so it is never shown.
    expect(array_column($scholarship->research_documents, 'name'))->toBe(['Transkrip nilai'])
        ->and($scholarship->research_documents[0]['source_url'])->toBe('https://93.184.215.14/beasiswa')
        ->and($scholarship->research_documents[0]['verified'])->toBeFalse()
        ->and($scholarship->research_status)->toBe('done')
        ->and(array_column($scholarship->research_files ?? [], 'url'))->toBe(['https://93.184.215.14/files/guidebook.pdf'])
        ->and($scholarship->researched_at)->not->toBeNull();
});

test('a quote is traced to the source it is really in, only word for word, and linked pages are read too', function () {
    $research = fakeResearch();
    $research['documents'][0]['source_quote'] = 'Wajib transkrip legalisir rektor';
    $research['documents'][1]['source_id'] = 'S2';
    $research['documents'][1]['source_quote'] = 'surat rekomendasi dari dosen pembimbing';
    $research['documents'][] = ['name' => 'Rekomendasi dosen', 'detail' => '', 'required' => true, 'example' => '', 'source_id' => 'S1', 'source_quote' => 'Unggahlah surat rekomendasi dari dosen pembimbing'];
    ScholarshipResearchAgent::fake([$research])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);
    $scholarship->refresh();
    $by_name = collect($scholarship->research_documents)->keyBy('name');

    // Made-up and reworded quotes ("Unggahlah ...", the loose 75%-of-words match, TPA in BU) are dropped.
    expect(array_column($scholarship->research_documents, 'name'))->toBe(['Surat rekomendasi'])
        ->and($by_name['Surat rekomendasi']['source_url'])->toBe('https://93.184.215.14/persyaratan')
        ->and($by_name['Surat rekomendasi']['source_quote'])->toBe('surat rekomendasi dari dosen pembimbing')
        ->and(array_column($scholarship->research_sources, 'url'))->toContain('https://93.184.215.14/persyaratan');

    ScholarshipResearchAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, '<sumber id="S2"'));
});

test('a real quote about something else never marks a berkas as found in the source', function () {
    $research = fakeResearch();
    // QC 2026-12-05 (live run): the quote is really on the page, but it is about recommendations, not the transcript.
    $research['documents'][0]['source_id'] = 'S2';
    $research['documents'][0]['source_quote'] = 'Unggah surat rekomendasi dari dosen pembimbing.';
    $research['documents'][1]['source_id'] = 'S2';
    $research['documents'][1]['source_quote'] = 'Unggah surat rekomendasi dari dosen pembimbing.';
    ScholarshipResearchAgent::fake([$research])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);
    $by_name = collect($scholarship->refresh()->research_documents)->keyBy('name');

    expect($by_name->has('Transkrip nilai'))->toBeFalse()
        ->and($by_name['Surat rekomendasi']['source_url'])->toBe('https://93.184.215.14/persyaratan');
});

test('the selection stages become the special steps straight away, without a second AI call', function () {
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    ScholarshipAnalysisAgent::fake()->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'lainnya', 'title' => 'Tebakan lama', 'source' => ScholarshipStep::SOURCE_AI]);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);
    $scholarship->refresh();
    $steps = $scholarship->steps()->get();

    // The interview has no quote in any source, so it is not a stage of this scholarship (strict, 2026-12-08).
    expect($steps->pluck('title')->all())->toBe(['Seleksi administrasi', 'Pengumuman'])
        ->and($steps[0]->body)->toBe('Berkas dicek lengkap atau belum.')
        ->and($steps[1]->kind->value)->toBe('lainnya')
        ->and($steps->pluck('source')->unique()->all())->toBe([ScholarshipStep::SOURCE_AI])
        ->and($scholarship->research_stages[0]['source_url'])->toBe('https://93.184.215.14/beasiswa')
        ->and($scholarship->analysis_status)->toBe('done')
        ->and(app(ScholarshipAnalysisServiceInterface::class)->isPending($scholarship))->toBeFalse();

    ScholarshipAnalysisAgent::assertNeverPrompted();
});

test('steps written by the team are never replaced by the research stages', function () {
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'esai', 'title' => 'Esai dari tim', 'source' => ScholarshipStep::SOURCE_TEAM]);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);

    expect($scholarship->steps()->pluck('title')->all())->toBe(['Esai dari tim']);
});

test('only the relevant lines of a long page are sent to the AI', function () {
    $filler = str_repeat('<p>Berita kampus dan kegiatan lain yang tidak berhubungan sama sekali.</p>', 400);
    Http::fake([
        '93.184.215.15/*' => Http::response('<html><body>'.$filler.'<p>Persyaratan: unggah ijazah dan transkrip.</p>'.$filler.'</body></html>', 200, ['Content-Type' => 'text/html']),
    ]);
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.15/beasiswa']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);

    // The page has ~56k characters of filler; the prompt keeps the opening and the requirement line only.
    ScholarshipResearchAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'Persyaratan: unggah ijazah dan transkrip.')
        && mb_strlen($prompt->prompt) < 3000);
});

test('a huge inline style, a country picker and the same page in another language never reach the AI', function () {
    $css = '<style>'.str_repeat('.ant-input{display:none}', 30000).'</style>';
    Http::fake([
        '93.184.215.16/*' => Http::response('<html><head>'.$css.'</head><body><p>Persyaratan: unggah ijazah.</p><select><option>Afghanistan</option><option>Albania</option></select><a href="/en/beasiswa">English</a></body></html>', 200, ['Content-Type' => 'text/html']),
    ]);
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.16/beasiswa']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);

    ScholarshipResearchAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'Persyaratan: unggah ijazah.')
        && ! str_contains($prompt->prompt, 'ant-input')
        && ! str_contains($prompt->prompt, 'Afghanistan')
        && ! str_contains($prompt->prompt, '<sumber id="S2"'));
});

test('the real requirements page one link further is read too, but not a sibling programme', function () {
    // QC 2026-12-05 (live check): the official page links to "Who can apply", which only links on to "Eligibility".
    Http::fake([
        '93.184.215.17/scholarships/who-can-apply*' => Http::response('<html><body><p>Who can apply?</p><a href="/fellowships/who-can-apply/">Fellowships: who can apply</a><a href="/resource-hub/guidance/eligibility/">Eligibility</a></body></html>', 200, ['Content-Type' => 'text/html']),
        '93.184.215.17/resource-hub/*' => Http::response('<html><body><p>Required documents: a valid passport and two references.</p></body></html>', 200, ['Content-Type' => 'text/html']),
        '93.184.215.17/fellowships/*' => Http::response('<html><body><p>Fellowship rules.</p></body></html>', 200, ['Content-Type' => 'text/html']),
        '93.184.215.17/*' => Http::response('<html><body><p>Scholarships for future leaders.</p><a href="/scholarships/who-can-apply/">Who can apply</a></body></html>', 200, ['Content-Type' => 'text/html']),
    ]);
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.17/scholarships/']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);

    ScholarshipResearchAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'url="https://93.184.215.17/resource-hub/guidance/eligibility/"')
        && str_contains($prompt->prompt, 'a valid passport and two references')
        && ! str_contains($prompt->prompt, 'Fellowship rules'));
});

test('when the AI finds nothing at all the mentee can search again instead of a guessed list', function () {
    $research = fakeResearch();
    $research['documents'] = [];
    ScholarshipResearchAgent::fake([$research])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);

    expect(app(ScholarshipResearchServiceInterface::class)->research($scholarship))->toBeFalse();

    $scholarship->refresh();

    expect($scholarship->research_documents)->toBe([])
        ->and($scholarship->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_UNVERIFIED);

    Livewire::actingAs(User::factory()->profiled()->create())->test(Show::class, ['scholarship' => $scholarship])
        ->assertSeeHtml('data-test="research-coming-soon"')
        ->assertSee('Berkasnya belum ketemu')
        ->assertDontSeeHtml('data-test="document-list"');
});

test('a checklist written by the team is never replaced by the AI', function () {
    ScholarshipResearchAgent::fake([fakeResearch()]);
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);

    $scholarship->update(['research_documents' => [['name' => 'Surat dari tim', 'required' => true]]]);

    expect($scholarship->refresh()->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_ADMIN)
        ->and($scholarship->research_documents[0]['key'])->not->toBeEmpty();

    app(ScholarshipResearchServiceInterface::class)->research($scholarship, true);

    expect(array_column($scholarship->refresh()->research_documents, 'name'))->toBe(['Surat dari tim']);
    ScholarshipResearchAgent::assertNeverPrompted();
});

test('a private address is never fetched', function () {
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'http://127.0.0.1/admin']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);

    Http::assertNothingSent();
});

test('refresh is weekly, but a mentee with an unread report may refresh once more', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->infoOnly()->create(['research_status' => 'done', 'researched_at' => now(), 'research_documents' => [['key' => 'a', 'name' => 'KTP', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => null]]]);
    $research = app(ScholarshipResearchServiceInterface::class);

    expect($research->canRefresh($scholarship, $mentee))->toBeFalse();

    app(ScholarshipReportServiceInterface::class)->submit($mentee, $scholarship, ['field' => ReportedField::Requirements->value, 'suggested_value' => 'Surat rekomendasi wajib 2.']);

    expect($research->canRefresh($scholarship, $mentee))->toBeTrue();
});

test('a report after the AI already read one from the same mentee goes to the team', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->create();
    ScholarshipInfoReport::factory()->create(['user_id' => $mentee->id, 'scholarship_id' => $scholarship->id, 'field' => ReportedField::Link, 'ai_read_at' => now()]);

    $report = app(ScholarshipReportServiceInterface::class)->submit($mentee, $scholarship, ['field' => ReportedField::Requirements->value, 'suggested_value' => 'Masih salah setelah refresh.']);

    expect($report->escalated_at)->not->toBeNull();
});

test('the first tick in the Daftar berkas step saves the researched berkas with that one done', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->forLevel(EducationLevel::S1)->create([
        'research_status' => 'done',
        'researched_at' => now(),
        'research_documents' => [
            ['key' => 'ktp', 'name' => 'KTP', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => null],
            ['key' => 'ijazah', 'name' => 'Ijazah', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => null],
        ],
    ]);

    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id, 'scholarship_id' => $scholarship->id]);

    // The info page only lists the berkas (2 halaman, 2026-12-08); ticking happens on Daftar.
    $this->actingAs($mentee)->get(route('scholarships.show', $scholarship))->assertOk()
        ->assertSee('Berkas yang dibutuhkan')
        ->assertDontSeeHtml('data-test="document-check"')
        ->assertSeeHtml('data-test="go-checklist"');

    Livewire::actingAs($mentee)->test(Berkas::class, ['application' => $application])
        ->assertSeeHtml('data-test="document-check"')
        ->call('tickDocument', 'ktp')
        ->assertDispatched('small-win')
        ->assertDispatched('daftar-refresh')
        ->assertSee('Ijazah');

    expect($application->fresh()->documents_confirmed_at)->not->toBeNull()
        ->and($application->checklistItems()->pluck('is_done', 'label')->all())->toBe(['KTP' => true, 'Ijazah' => false]);

    // A second save never unticks and never duplicates.
    app(ScholarshipTrackServiceInterface::class)->adoptResearchDocuments($application, []);
    expect($application->checklistItems()->pluck('is_done', 'label')->all())->toBe(['KTP' => true, 'Ijazah' => false]);
});

test('a scholarship without a checklist yet may be refreshed again after one day', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->infoOnly()->create(['research_status' => 'unverified', 'researched_at' => now()->subHours(2), 'research_documents' => []]);
    $research = app(ScholarshipResearchServiceInterface::class);

    expect($research->canRefresh($scholarship, $mentee))->toBeFalse();

    $scholarship->update(['researched_at' => now()->subDay()->subMinute()]);

    expect($research->canRefresh($scholarship->fresh(), $mentee))->toBeTrue();
});

test('a stage sentence naming a berkas or a number no source states is dropped, like SKTM for BU', function () {
    // Keputusan Farhan 2026-12-08: the live run told BU applicants to upload SKTM/KIP and claimed IPK 3.25.
    $research = fakeResearch();
    $research['stages'][0]['needs'] = 'Unggah surat rekomendasi, SKTM/KIP, dan transkrip. Pastikan IPK minimal 3.25. Berkas dicek lengkap.';
    $research['documents'][] = ['name' => 'SKTM', 'detail' => '', 'required' => true, 'example' => '', 'source_id' => 'S1', 'source_quote' => 'Wajib melampirkan SKTM dari kelurahan'];
    $research['sktm_required'] = true;
    $research['field_sources'] = [['field' => 'sktm_required', 'source_id' => 'umum', 'source_quote' => '']];
    ScholarshipResearchAgent::fake([$research])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa', 'sktm_require' => false]);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);
    $scholarship->refresh();

    expect($scholarship->steps()->first()->body)->toBe('Berkas dicek lengkap.')
        ->and(array_column($scholarship->research_documents, 'name'))->not->toContain('SKTM')
        ->and($scholarship->sktm_require)->toBeFalse();
});

test('a berkas or stage the team verified is locked from the AI, the rest may still be refreshed', function () {
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);
    $scholarship->forceFill([
        'research_documents' => [
            ['key' => 'abc', 'name' => 'Transkrip nilai', 'detail' => 'Versi tim.', 'required' => true, 'example' => null, 'source_url' => null, 'source_quote' => null, 'verified' => true],
            ['key' => 'old', 'name' => 'Tebakan AI', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => null, 'source_quote' => null, 'verified' => false],
        ],
        'research_status' => 'done',
    ])->saveQuietly();
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'berkas', 'title' => 'Tahap dicek tim', 'source' => ScholarshipStep::SOURCE_AI, 'verified_at' => now()]);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship, force: true);
    $scholarship->refresh();

    expect(array_column($scholarship->research_documents, 'name'))->toBe(['Transkrip nilai'])
        ->and($scholarship->research_documents[0]['detail'])->toBe('Versi tim.')
        ->and($scholarship->steps()->pluck('title')->all())->toBe(['Tahap dicek tim']);
});

test('the admin checklist is the team\'s only once every row is verified', function () {
    $scholarship = Scholarship::factory()->infoOnly()->create(['research_status' => 'done']);

    $scholarship->update(['research_documents' => [
        ['key' => 'abc', 'name' => 'Transkrip nilai', 'verified' => true],
        ['key' => 'def', 'name' => 'Surat rekomendasi', 'verified' => false],
    ]]);

    expect($scholarship->refresh()->research_status)->toBe('done');

    // A row the team adds itself (no key) is verified.
    $scholarship->update(['research_documents' => [
        ['key' => 'abc', 'name' => 'Transkrip nilai', 'verified' => true],
        ['name' => 'Paspor'],
    ]]);

    expect($scholarship->refresh()->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_ADMIN)
        ->and(array_column($scholarship->research_documents, 'verified'))->toBe([true, true]);
});

test('the strict cleanup removes unsourced AI info but never the team\'s, and queues one strict deep research', function () {
    $scholarship = Scholarship::factory()->infoOnly()->create(['eligibility_source' => 'ai', 'sktm_require' => true, 'research_status' => 'done', 'deep_researched_at' => now()]);
    $scholarship->forceFill(['research_documents' => [
        ['key' => 'a', 'name' => 'SKTM', 'source_url' => null, 'verified' => false],
        ['key' => 'b', 'name' => 'Transkrip', 'source_url' => 'https://93.184.215.14/beasiswa', 'source_quote' => 'Berkas: transkrip.', 'verified' => false],
        ['key' => 'd', 'name' => 'CV', 'source_url' => 'https://93.184.215.14/beasiswa', 'source_quote' => null, 'verified' => false],
        ['key' => 'c', 'name' => 'Paspor', 'source_url' => null, 'verified' => true],
    ]])->saveQuietly();
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'berkas', 'title' => 'Tanpa sumber', 'body' => 'Unggah SKTM.', 'source' => ScholarshipStep::SOURCE_AI]);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 2, 'kind' => 'wawancara', 'title' => 'Wawancara', 'body' => 'Siapkan SKTM.', 'source' => ScholarshipStep::SOURCE_AI, 'source_url' => 'https://93.184.215.14/beasiswa', 'source_quote' => 'Tahap wawancara.']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 3, 'kind' => 'tes', 'title' => 'Tes potensi akademik', 'source' => ScholarshipStep::SOURCE_AI, 'source_url' => 'https://93.184.215.14/beasiswa']);

    $this->artisan('scholarships:strict-cleanup')->assertSuccessful();
    $scholarship->refresh();
    $steps = $scholarship->steps()->get();

    expect(array_column($scholarship->research_documents, 'name'))->toBe(['Transkrip', 'Paspor'])
        ->and($scholarship->sktm_require)->toBeFalse()
        ->and($scholarship->deep_researched_at)->toBeNull()
        ->and($steps->pluck('title')->all())->toBe(['Wawancara'])
        ->and($steps[0]->body)->toBeNull();
});

test('a stage whose quote is not about it, or whose title names a test no source states, is dropped, and flags never guess', function () {
    // Keputusan Farhan 2026-12-08: TPA in BU, Esai in KIP-K.
    $research = fakeResearch();
    $research['stages'][] = ['kind' => 'tes', 'title' => 'Tes potensi akademik', 'needs' => '', 'example' => '', 'timing' => '', 'source_id' => 'S1', 'source_quote' => 'Berkas: transkrip.'];
    $research['stages'][] = ['kind' => 'esai', 'title' => 'Esai motivasi', 'needs' => '', 'example' => '', 'timing' => '', 'source_id' => 'S1', 'source_quote' => 'Berkas: transkrip.'];
    $research['requires_essay'] = true;
    ScholarshipResearchAgent::fake([$research])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa', 'requirement_tags' => []]);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);
    $scholarship->refresh();

    expect($scholarship->steps()->pluck('title')->all())->toBe(['Seleksi administrasi', 'Pengumuman'])
        ->and(array_filter($scholarship->selectionNeeds()))->toBe(['lainnya' => true])
        // "rekomendasi" is written on the requirements page, so the tag stays.
        ->and($scholarship->requirement_tags)->toBe(['rekomendasi']);

    $blank = Scholarship::factory()->infoOnly()->create(['requires_essay' => true, 'requires_interview' => true]);

    expect($blank->selectionNeeds()['esai'])->toBeFalse();
});
