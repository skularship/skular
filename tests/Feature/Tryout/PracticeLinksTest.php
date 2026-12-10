<?php

use App\Models\Scholarship;
use App\Models\User;
use App\Support\PracticeLinks;

/**
 * Latihan bareng Skular (revisi 2026-12-10): Tes Bahasa leads with the Try Out of the accepted tests and the official
 * certificate links; Tes & Tahap Lain leads with Tes IQ; only http/https official links are shown.
 */
test('tes bahasa follows the tests the scholarship accepts', function () {
    $scholarship = Scholarship::factory()->create(['language_minimums' => ['ielts' => 6.5, 'duolingo' => 105]]);

    $links = PracticeLinks::forStep('tes', $scholarship);

    expect(collect($links['practice'])->pluck('url')->all())->toBe([route('tryout.index', ['ujian' => 'ielts'])])
        ->and(collect($links['official'])->pluck('label')->all())->toBe(['IELTS', 'Duolingo English Test']);
});

test('tes bahasa falls back to IELTS and TOEFL, other tests lead with Tes IQ', function () {
    $links = PracticeLinks::forStep('tes', Scholarship::factory()->create(['language_minimums' => null, 'requirement_tags' => []]));

    expect(collect($links['official'])->pluck('label')->all())->toBe(['IELTS', 'TOEFL iBT'])
        ->and(PracticeLinks::forStep('lainnya', null)['practice'][0]['url'])->toBe(route('iq.index'))
        ->and(PracticeLinks::forStep('berkas', null))->toBeNull();
});

test('only http links are offered as official tests', function () {
    config(['practice.official_urls.ielts' => 'javascript:alert(1)']);

    expect(PracticeLinks::officialUrl('ielts'))->toBeNull()
        ->and(PracticeLinks::officialUrl('duolingo'))->toStartWith('https://');
});

test('the latihan page lists official certificate links', function () {
    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('practice.index'))
        ->assertOk()
        ->assertSeeHtml('data-test="practice-official"');
});
