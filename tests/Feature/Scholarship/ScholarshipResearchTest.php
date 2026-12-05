<?php

use App\Ai\Agents\ScholarshipResearchAgent;
use App\Contracts\ScholarshipReportServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\ReportedField;
use App\Livewire\Scholarships\Show;
use App\Models\Scholarship;
use App\Models\ScholarshipInfoReport;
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
            ['name' => 'Transkrip nilai', 'detail' => 'Legalisir kampus.', 'required' => true, 'example' => 'transkrip_nama.pdf', 'source_url' => 'https://93.184.215.14/beasiswa'],
            ['name' => 'Surat rekomendasi', 'detail' => 'Dari dosen.', 'required' => false, 'example' => '', 'source_url' => 'https://karangan.example/palsu'],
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
        '93.184.215.14/*' => Http::response('<html><body><p>Berkas: transkrip.</p><a href="/files/guidebook.pdf">Guidebook 2027</a></body></html>', 200, ['Content-Type' => 'text/html']),
    ]);
});

test('the research saves the berkas, keeps only real file links and source links', function () {
    ScholarshipResearchAgent::fake([fakeResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);

    expect(app(ScholarshipResearchServiceInterface::class)->research($scholarship))->toBeTrue();

    $scholarship->refresh();

    expect($scholarship->research_documents)->toHaveCount(2)
        ->and($scholarship->research_documents[0]['source_url'])->toBe('https://93.184.215.14/beasiswa')
        ->and($scholarship->research_documents[1]['source_url'])->toBeNull()
        ->and(array_column($scholarship->research_files ?? [], 'url'))->toBe(['https://93.184.215.14/files/guidebook.pdf'])
        ->and($scholarship->researched_at)->not->toBeNull();
});

test('a quote counts as a source only when it is really on the official page', function () {
    $research = fakeResearch();
    $research['documents'][0]['source_url'] = '';
    $research['documents'][0]['source_quote'] = 'Berkas: transkrip.';
    $research['documents'][1]['source_quote'] = 'Wajib surat rekomendasi dari rektor';
    ScholarshipResearchAgent::fake([$research])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship);
    $documents = $scholarship->refresh()->research_documents;

    expect($documents[0]['source_url'])->toBe('https://93.184.215.14/beasiswa')
        ->and($documents[0]['source_quote'])->toBe('Berkas: transkrip.')
        ->and($documents[1]['source_url'])->toBeNull()
        ->and($documents[1]['source_quote'])->toBeNull();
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

test('saving the checklist picks the scholarship and adds the berkas with the ticked ones done', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->forLevel(EducationLevel::S1)->create([
        'research_status' => 'done',
        'researched_at' => now(),
        'research_documents' => [
            ['key' => 'ktp', 'name' => 'KTP', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => null],
            ['key' => 'ijazah', 'name' => 'Ijazah', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => null],
        ],
    ]);

    Livewire::actingAs($mentee)->test(Show::class, ['scholarship' => $scholarship])
        ->set('have', ['ktp'])
        ->call('saveDocuments')
        ->assertDispatched('small-win');

    $application = $mentee->scholarshipApplications()->where('scholarship_id', $scholarship->id)->firstOrFail();

    expect($application->documents_confirmed_at)->not->toBeNull()
        ->and($application->checklistItems()->pluck('is_done', 'label')->all())->toBe(['KTP' => true, 'Ijazah' => false]);
});
