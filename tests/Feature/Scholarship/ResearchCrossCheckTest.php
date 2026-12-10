<?php

use App\Ai\Agents\ScholarshipResearchAgent;
use App\Ai\Agents\ScholarshipSourceSearchAgent;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Models\Scholarship;
use Illuminate\Support\Facades\Http;

/**
 * Riset multi-sumber (permintaan Farhan 2026-12-09, "jangan cuma cari dari 1 laman ... akurat dan akuntabel"): the
 * deep research also reads independent pages from the internet, only to cross-check the funding amount. A figure is
 * kept when its quote (with the number) is in an official source, or when two different sites write it.
 */

/**
 * A research result with funding, quoting the official page (S1) and the comparison pages (W1, W2).
 *
 * @return array<string, mixed>
 */
function crossCheckResearch(): array
{
    return [
        'documents' => [
            ['name' => 'Transkrip nilai', 'detail' => '', 'required' => true, 'example' => '', 'source_id' => 'S1', 'source_quote' => 'Berkas: transkrip nilai terakhir.'],
            // Only a comparison page says it: never a berkas.
            ['name' => 'Surat rekomendasi', 'detail' => '', 'required' => true, 'example' => '', 'source_id' => 'W1', 'source_quote' => 'melampirkan surat rekomendasi kepala sekolah'],
        ],
        'stages' => [],
        'files' => [],
        'requires_essay' => false,
        'requires_interview' => false,
        'requires_language_test' => false,
        'requirement_tags' => [],
        'funding' => [
            'items' => [
                ['label' => 'Biaya hidup', 'amount' => 1500000, 'amount_max' => 0, 'unit' => 'bulan', 'currency' => 'IDR', 'source_id' => 'S1', 'source_quote' => 'Biaya hidup Rp1.500.000 per bulan'],
                ['label' => 'Uang buku', 'amount' => 2000000, 'amount_max' => 0, 'unit' => 'tahun', 'currency' => 'IDR', 'source_id' => 'W1', 'source_quote' => 'uang buku Rp2.000.000 per tahun'],
                // One site only (the other page that writes it does not name the scholarship).
                ['label' => 'Uang transport', 'amount' => 750000, 'amount_max' => 0, 'unit' => 'sekali', 'currency' => 'IDR', 'source_id' => 'W2', 'source_quote' => 'Uang transport Rp750.000 sekali'],
                // The quote is real but does not write this number.
                ['label' => 'Asrama', 'amount' => 5000000, 'amount_max' => 0, 'unit' => 'tahun', 'currency' => 'IDR', 'source_id' => 'S1', 'source_quote' => 'Biaya hidup Rp1.500.000 per bulan'],
            ],
            'total_min' => 20000000,
            'total_max' => 0,
            'total_precision' => 'exact',
            'total_basis' => 'per tahun',
            'total_source_id' => 'S1',
            'total_quote' => 'Total bantuan hingga Rp20 juta per tahun',
            'year' => (int) now()->year,
        ],
    ];
}

/**
 * The search result: three pages on other sites, plus the official site and a second page of W1's site (both skipped).
 *
 * @return array<string, mixed>
 */
function crossCheckSearch(): array
{
    return ['results' => [
        ['url' => 'https://93.184.215.20/berita', 'title' => 'Kampus', 'kind' => 'kampus', 'year' => (int) now()->year],
        ['url' => 'https://93.184.215.20/lagi', 'title' => 'Kampus lagi', 'kind' => 'kampus', 'year' => (int) now()->year],
        ['url' => 'https://93.184.215.14/beasiswa', 'title' => 'Resmi', 'kind' => 'lain', 'year' => 0],
        ['url' => 'https://93.184.215.21/artikel', 'title' => 'Media', 'kind' => 'media', 'year' => (int) now()->year],
        ['url' => 'https://93.184.215.22/lain', 'title' => 'Lain', 'kind' => 'media', 'year' => (int) now()->year],
    ]];
}

beforeEach(function () {
    config(['ai.scholarship_research.cross_check.enabled' => true]);
    $html = fn (string $text): array => [$text, 200, ['Content-Type' => 'text/html']];

    Http::fake([
        '93.184.215.14/*' => Http::response(...$html('<html><body><p>Beasiswa Contoh Nusantara.</p><p>Berkas: transkrip nilai terakhir.</p><p>Biaya hidup Rp1.500.000 per bulan.</p><p>Total bantuan hingga Rp20 juta per tahun.</p></body></html>')),
        '93.184.215.20/*' => Http::response(...$html('<html><body><p>Beasiswa Contoh Nusantara 2026 memberi uang buku Rp2.000.000 per tahun dan biaya hidup Rp1.500.000 per bulan. Pendaftar wajib melampirkan surat rekomendasi kepala sekolah.</p></body></html>')),
        '93.184.215.21/*' => Http::response(...$html('<html><body><p>Penerima Beasiswa Contoh Nusantara mendapat uang buku Rp2.000.000 per tahun. Uang transport Rp750.000 sekali.</p></body></html>')),
        '93.184.215.22/*' => Http::response(...$html('<html><body><p>Beasiswa lain memberi uang transport Rp750.000 sekali.</p></body></html>')),
    ]);
});

test('the deep research keeps official figures and figures two sites agree on, and nothing else', function () {
    ScholarshipSourceSearchAgent::fake([crossCheckSearch()])->preventStrayPrompts();
    ScholarshipResearchAgent::fake([crossCheckResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara', 'link' => 'https://93.184.215.14/beasiswa']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship, force: true, deep: true);
    $scholarship->refresh();
    $items = collect($scholarship->funding_breakdown)->keyBy('label');

    expect($items->keys()->all())->toBe(['Biaya hidup', 'Uang buku'])
        ->and($items['Biaya hidup']['source_url'])->toBe('https://93.184.215.14/beasiswa')
        ->and($items['Biaya hidup']['confirmations'])->toBe(2)
        ->and($items['Uang buku']['source_url'])->toBe('https://93.184.215.20/berita')
        ->and($items['Uang buku']['confirmations'])->toBe(2)
        ->and($items['Uang buku']['origin'])->toBe('ai')
        ->and($scholarship->benefit_value)->toBe(20000000)
        ->and($scholarship->funding_precision)->toBe('around')
        ->and($scholarship->funding_basis)->toBe('per tahun')
        ->and($scholarship->funding_year)->toBe((int) now()->year)
        ->and($scholarship->funding_source)->toBe('ai')
        ->and($scholarship->fundingHeadline()['amount'])->toBe('±Rp20 juta');

    // Berkas only from the official sources; comparison pages are listed as such.
    expect(array_column($scholarship->research_documents, 'name'))->toBe(['Transkrip nilai'])
        ->and(collect($scholarship->research_sources)->where('label', 'Sumber pembanding (bukan resmi)')->pluck('url')->all())
        ->toBe(['https://93.184.215.20/berita', 'https://93.184.215.21/artikel']);

    ScholarshipResearchAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, '<sumber id="W2"')
        && ! str_contains($prompt->prompt, '93.184.215.22'));
});

test('funding checked by the team is never touched by the research', function () {
    ScholarshipSourceSearchAgent::fake([crossCheckSearch()])->preventStrayPrompts();
    ScholarshipResearchAgent::fake([crossCheckResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create([
        'scholarship_name' => 'Beasiswa Contoh Nusantara',
        'link' => 'https://93.184.215.14/beasiswa',
        'benefit_value' => 9000000,
        'funding_precision' => 'exact',
        'funding_source' => 'admin',
        'funding_breakdown' => [['label' => 'Dana tim', 'amount' => 9000000, 'origin' => 'admin']],
    ]);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship, force: true, deep: true);
    $scholarship->refresh();

    expect($scholarship->benefit_value)->toBe(9000000)
        ->and($scholarship->funding_source)->toBe('admin')
        ->and(array_column($scholarship->funding_breakdown, 'label'))->toBe(['Dana tim']);
});

test('a normal research never searches the internet and never shrinks what the deep research found', function () {
    ScholarshipSourceSearchAgent::fake()->preventStrayPrompts();
    $research = crossCheckResearch();
    $research['funding']['items'] = [$research['funding']['items'][0]];
    ScholarshipResearchAgent::fake([$research])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create([
        'scholarship_name' => 'Beasiswa Contoh Nusantara',
        'link' => 'https://93.184.215.14/beasiswa',
        'funding_source' => 'ai',
        'funding_breakdown' => [
            ['label' => 'Biaya hidup', 'amount' => 1500000, 'origin' => 'ai'],
            ['label' => 'Uang buku', 'amount' => 2000000, 'origin' => 'ai'],
        ],
    ]);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship, force: true);

    expect(array_column($scholarship->refresh()->funding_breakdown, 'label'))->toBe(['Biaya hidup', 'Uang buku'])
        ->and($scholarship->benefit_value)->toBe(20000000);

    ScholarshipSourceSearchAgent::assertNeverPrompted();
});

test('with the cross-check off the deep research reads the official sources only', function () {
    config(['ai.scholarship_research.cross_check.enabled' => false]);
    ScholarshipSourceSearchAgent::fake()->preventStrayPrompts();
    ScholarshipResearchAgent::fake([crossCheckResearch()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara', 'link' => 'https://93.184.215.14/beasiswa']);

    app(ScholarshipResearchServiceInterface::class)->research($scholarship, force: true, deep: true);

    expect(array_column($scholarship->refresh()->funding_breakdown, 'label'))->toBe(['Biaya hidup']);
    ScholarshipSourceSearchAgent::assertNeverPrompted();
});
