<?php

use App\Ai\Agents\ScholarshipResearchAgent;
use App\Contracts\JourneyServiceInterface;
use App\Enums\ScholarshipStatus;
use App\Livewire\Dashboard;
use App\Livewire\Scholarships\Show;
use App\Models\PageView;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;

/*
 * V2.9.0 (keputusan Farhan 2026-12-08): the steps follow the real selection timeline (the interview after submitting),
 * the AI names a source for every piece of data and studies each scholarship once, deeply (booklet included), and
 * Daftar has two views ("Jalan" by default, "Simpel") whose choice is tracked.
 */

/**
 * A deep research answer: stages in their real order with their phase, and a source per eligibility field.
 *
 * @return array<string, mixed>
 */
function timelineResearch(): array
{
    return [
        'documents' => [['name' => 'Transkrip nilai', 'detail' => '', 'required' => true, 'example' => '', 'source_id' => 'S1', 'source_quote' => 'Unggah transkrip nilai.']],
        'stages' => [
            ['kind' => 'berkas', 'title' => 'Seleksi administrasi', 'needs' => 'Berkas dicek.', 'example' => '', 'timing' => 'Maret', 'after_submit' => false, 'source_id' => 'S1', 'source_quote' => 'Unggah transkrip nilai.'],
            ['kind' => 'tes', 'title' => 'Tes potensi akademik', 'needs' => 'Tes daring.', 'example' => '', 'timing' => 'April', 'after_submit' => true, 'source_id' => 'B1', 'source_quote' => 'Peserta yang lolos administrasi mengikuti tes potensi akademik.'],
            ['kind' => 'wawancara', 'title' => 'Wawancara substansi', 'needs' => 'Panel.', 'example' => '', 'timing' => 'Mei', 'after_submit' => true, 'source_id' => 'B1', 'source_quote' => 'Wawancara dilaksanakan setelah pengumuman tes.'],
        ],
        'files' => [],
        'requires_essay' => true,
        'requires_interview' => true,
        'requires_language_test' => false,
        'requirement_tags' => [],
        'min_semester' => 0,
        'max_semester' => 0,
        'min_gpa' => 3.0,
        'max_age' => 0,
        'sktm_required' => false,
        'study_fields' => [],
        'campus_types' => [],
        'campuses' => [],
        'provinces' => [],
        'opening_date' => '',
        'closing_date' => '',
        'usual_open_month' => 0,
        'field_sources' => [
            ['field' => 'min_gpa', 'source_id' => 'B1', 'source_quote' => 'IPK minimal 3,00 dari skala 4.'],
            ['field' => 'max_age', 'source_id' => 'umum', 'source_quote' => ''],
            ['field' => 'bukan_field', 'source_id' => 'S1', 'source_quote' => 'Unggah transkrip nilai.'],
        ],
    ];
}

beforeEach(function () {
    Http::fake([
        '93.184.215.30/files/booklet.pdf' => Http::response('%PDF-1.4 booklet', 200, ['Content-Type' => 'application/pdf']),
        '93.184.215.30/*' => Http::response('<html><body><p>Unggah transkrip nilai.</p><a href="/files/booklet.pdf">Booklet Beasiswa 2027</a></body></html>', 200, ['Content-Type' => 'text/html']),
    ]);
    Process::fake([
        '*pdftotext*' => Process::result("Peserta yang lolos administrasi mengikuti tes potensi akademik.\nWawancara dilaksanakan setelah pengumuman tes.\nIPK minimal 3,00 dari skala 4."),
    ]);
});

test('an interview and a selection test happen after submitting, a berkas, essay or language score before', function () {
    $scholarship = Scholarship::factory()->create();
    $step = fn (string $kind, string $title, ?bool $after = null): ScholarshipStep => new ScholarshipStep(['scholarship_id' => $scholarship->id, 'kind' => $kind, 'title' => $title, 'after_submit' => $after]);

    expect($step('wawancara', 'Wawancara')->happensAfterSubmit())->toBeTrue()
        ->and($step('lainnya', 'LGD')->happensAfterSubmit())->toBeTrue()
        ->and($step('esai', 'Esai')->happensAfterSubmit())->toBeFalse()
        ->and($step('berkas', 'Administrasi')->happensAfterSubmit())->toBeFalse()
        ->and($step('tes', 'Skor IELTS')->pathKey())->toBe('tes')
        ->and($step('tes', 'Tes Potensi Akademik')->pathKey())->toBe('lainnya')
        // The stored answer (AI research or the team) wins over the kind.
        ->and($step('wawancara', 'Wawancara awal', false)->happensAfterSubmit())->toBeFalse()
        ->and($step('tes', 'Skor TOEFL', true)->pathKey())->toBe('lainnya');
});

test('the path puts the stages after submitting behind Kirim and ends with Catat Hasil', function () {
    $mentee = User::factory()->create();
    $scholarship = Scholarship::factory()->create(['requires_language_test' => false]);
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id, 'scholarship_id' => $scholarship->id])->load('scholarship');

    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'wawancara', 'title' => 'Wawancara', 'source' => 'team']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 2, 'kind' => 'esai', 'title' => 'Esai', 'source' => 'team']);

    $journey = app(JourneyServiceInterface::class);
    $special = $journey->path($journey->snapshot($mentee), $application)['special'];

    expect(array_column($special, 'key'))->toBe(['esai', 'export', 'kirim', 'wawancara', 'hasil'])
        ->and(array_column($special, 'phase', 'key'))->toBe(['kirim' => 'submit', 'wawancara' => 'after', 'hasil' => 'after']);
});

test('Daftar opens in the Jalan view, the toggle switches to Simpel, and page views carry the view', function () {
    $mentee = User::factory()->create();
    ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id]);

    Livewire::actingAs($mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="view-toggle"')
        ->assertSeeHtml('data-view="jalan"')
        ->assertSeeHtml('data-test="node-kirim"')
        ->assertSeeHtml('data-test="sheet-hasil"')
        ->assertSeeHtml('data-test="after-submit-label"')
        ->call('setView', 'simpel')
        ->assertDontSeeHtml('data-view="jalan"')
        ->assertSeeHtml('data-test="sheet-kirim"')
        ->call('setView', 'ngawur');

    expect($mentee->fresh()->daftar_view)->toBe('simpel')
        ->and($mentee->fresh()->daftar_view_switches)->toBe(1);

    $this->actingAs($mentee)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/140.0 Mobile Safari/537.36'])
        ->get(route('dashboard'))->assertOk();

    expect(PageView::query()->where('route_name', 'dashboard')->value('variant'))->toBe('simpel');
});

test('the deep research reads the booklet once, keeps the phase and source of each stage and a source per field', function () {
    ScholarshipResearchAgent::fake([timelineResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.30/beasiswa', 'eligibility_checked_at' => null, 'minimum_value' => null, 'status' => ScholarshipStatus::Active]);

    $this->artisan('scholarships:research', ['--limit' => 5])->assertSuccessful();
    // A second night leaves it alone: one deep run per scholarship.
    $this->artisan('scholarships:research', ['--limit' => 5])->assertSuccessful();

    ScholarshipResearchAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, '<sumber id="B1"'));
    Process::assertRanTimes(fn ($process): bool => str_contains(implode(' ', (array) $process->command), 'pdftotext'), 1);

    $scholarship->refresh();
    $steps = $scholarship->steps()->orderBy('position')->get()->keyBy('title');

    expect($scholarship->deep_researched_at)->not->toBeNull()
        ->and($scholarship->deep_research_attempts)->toBe(1)
        ->and($steps['Tes potensi akademik']->after_submit)->toBeTrue()
        ->and($steps['Tes potensi akademik']->pathKey())->toBe('lainnya')
        ->and($steps['Wawancara substansi']->source_url)->toBe('https://93.184.215.30/files/booklet.pdf')
        ->and($scholarship->research_field_sources)->toHaveKeys(['min_gpa', 'max_age'])
        ->and($scholarship->research_field_sources)->not->toHaveKey('bukan_field')
        ->and($scholarship->research_field_sources['min_gpa']['url'])->toBe('https://93.184.215.30/files/booklet.pdf')
        ->and($scholarship->research_field_sources['max_age']['url'])->toBeNull();

    Livewire::actingAs(User::factory()->create())->test(Show::class, ['scholarship' => $scholarship])
        ->assertSeeHtml('data-test="field-sources"')
        ->assertSee('IPK minimum')
        ->assertSeeHtml('data-test="stage-after-submit"')
        ->assertSeeHtml('data-test="stage-source"');
});

test('only a language score is the Tes Bahasa step; any other test joins Tes & Tahap Lain', function () {
    // Revisi 2026-12-09: "Tes online" used to land on the language-score step.
    $scholarship = Scholarship::factory()->create();
    $step = fn (string $title, ?bool $after = null): ScholarshipStep => new ScholarshipStep(['scholarship_id' => $scholarship->id, 'kind' => 'tes', 'title' => $title, 'after_submit' => $after]);

    expect($step('Tes online')->pathKey())->toBe('lainnya')
        ->and($step('Tes online')->happensAfterSubmit())->toBeTrue()
        ->and($step('Tes kesehatan')->pathKey())->toBe('lainnya')
        ->and($step('Tes online', false)->pathKey())->toBe('lainnya')
        ->and($step('Tes online', false)->happensAfterSubmit())->toBeFalse()
        ->and($step('Skor TOEFL ITP')->pathKey())->toBe('tes')
        ->and($step('Tes Bahasa Inggris')->pathKey())->toBe('tes')
        ->and($step('UKBI')->happensAfterSubmit())->toBeFalse();
});

test('an essay or language score asked in the requirements adds its step even without a written stage', function () {
    $mentee = User::factory()->create();
    $scholarship = Scholarship::factory()->infoOnly()->create([
        'requirement_tags' => ['ielts'],
        'research_documents' => [
            ['key' => 'motlet', 'name' => 'Motivation letter (maks. 500 kata)', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => null],
        ],
    ]);
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id, 'scholarship_id' => $scholarship->id])->load('scholarship');
    $journey = app(\App\Contracts\JourneyServiceInterface::class);

    $keys = array_column($journey->path($journey->snapshot($mentee), $application)['special'], 'key');

    // The stages are still unknown, so Cek Tahap Seleksi stays as the info step next to them.
    expect($keys)->toContain('esai')
        ->and($keys)->toContain('tes')
        ->and($keys)->toContain('seleksi')
        ->and($keys)->not->toContain('wawancara');

    // Once the stages are written, a written selection test that is not a language score goes after Kirim.
    $scholarship->steps()->create(['kind' => 'berkas', 'title' => 'Seleksi administrasi', 'position' => 1]);
    $scholarship->steps()->create(['kind' => 'tes', 'title' => 'Tes online', 'position' => 2]);
    $path = $journey->path($journey->snapshot($mentee), $application->fresh()->load('scholarship'));
    $legs = collect($path['special']);

    expect($legs->pluck('key')->all())->toBe(['esai', 'tes', 'export', 'kirim', 'lainnya', 'hasil'])
        ->and($legs->firstWhere('key', 'lainnya')['phase'])->toBe('after');
});
