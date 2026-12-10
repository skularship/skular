<?php

use App\Livewire\Track\Test;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use App\Support\PrepPractice;

/**
 * Revisi 2026-12-10 (keputusan Farhan): every selection shows "Latihan bareng Skular" with a button straight to the
 * Try Out / Tes IQ that fits, and the official sites where the real certificates are booked.
 */
test('a scholarship asking IELTS and Duolingo leads to the IELTS Try Out and both official sites first', function () {
    $scholarship = Scholarship::factory()->create([
        'language_minimums' => ['ielts' => 6.5],
        'requirement_tags' => ['duolingo'],
    ]);

    expect(PrepPractice::askedTests($scholarship))->toBe(['ielts', 'duolingo']);

    $practices = collect(PrepPractice::practices($scholarship, 'bahasa'));
    expect($practices->pluck('key')->all())->toBe(['tryout-ielts'])
        ->and($practices->first()['url'])->toBe(route('tryout.index', ['ujian' => 'ielts']));

    $certificates = collect(PrepPractice::certificates($scholarship));
    expect($certificates->take(2)->pluck('key')->all())->toBe(['ielts', 'duolingo'])
        ->and($certificates->take(2)->every(fn (array $row): bool => $row['asked']))->toBeTrue()
        ->and($certificates->pluck('key'))->not->toContain('sat')
        ->and($certificates->every(fn (array $row): bool => str_starts_with($row['url'], 'https://')))->toBeTrue();
});

test('a scholarship naming no test offers the common language Try Outs, Tes IQ and Tes Bakat Skolastik', function () {
    $scholarship = Scholarship::factory()->create(['language_minimums' => null, 'requirement_tags' => []]);

    expect(collect(PrepPractice::practices($scholarship, 'bahasa'))->pluck('key')->all())->toBe(['tryout-ielts', 'tryout-toefl_itp'])
        ->and(collect(PrepPractice::practices($scholarship, 'potensi'))->pluck('key')->all())->toBe(['iq', 'tryout-tbs'])
        ->and(collect(PrepPractice::practices($scholarship))->pluck('key')->all())->toBe(['tryout-ielts', 'tryout-toefl_itp', 'iq', 'tryout-tbs']);
});

test('the detail page and the Tes Bahasa step show the practice buttons and certificate links', function () {
    $scholarship = Scholarship::factory()->create(['language_minimums' => ['ielts' => 6.5]]);

    $this->actingAs(User::factory()->create())
        ->get(route('scholarships.show', $scholarship))
        ->assertOk()
        ->assertSee('data-test="prep-practice-semua"', false)
        ->assertSee('data-test="prep-tryout-ielts"', false)
        ->assertSee('data-test="prep-iq"', false)
        ->assertSee('https://ielts.org/take-a-test/booking-your-test', false);

    $application = ScholarshipApplication::factory()->for($scholarship)->create();

    Livewire\Livewire::actingAs($application->user)->test(Test::class, ['application' => $application])
        ->assertSeeHtml('data-test="prep-practice-bahasa"')
        ->assertSeeHtml('data-test="prep-tryout-ielts"')
        ->assertSeeHtml('data-test="certificate-duolingo"');
});

test('Latihan lists the official certificate sites', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('practice.index'))
        ->assertOk()
        ->assertSee('data-test="practice-certificates"', false)
        ->assertSee('data-test="certificate-ielts"', false)
        ->assertSee('data-test="certificate-duolingo"', false)
        ->assertSee('data-test="certificate-sat"', false);
});
