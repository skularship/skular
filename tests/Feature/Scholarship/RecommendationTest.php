<?php

use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Livewire\Scholarships\Index;
use App\Models\EssayBlock;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Livewire;

/**
 * Beasiswa (one page, revisi 2026-12-04 malam): "Pilihanku" on top, "Rekomendasi" with a special border, every
 * other scholarship below; the round check moves a card in or out of "Pilihanku".
 */
beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
    ]);
});

/**
 * An open S1 scholarship in Indonesia that fits the mentee.
 *
 * @param  array<string, mixed>  $attributes
 */
function fittingScholarship(array $attributes = []): Scholarship
{
    return Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scope' => LocationScope::DalamNegeri,
        ...$attributes,
    ]);
}

test('the old recommendation page leads to the recommendations on Beasiswa', function () {
    $this->actingAs($this->mentee)
        ->get('/profiling/recommendation')
        ->assertRedirect('/scholarships#rekomendasi');
});

test('recommendations only list scholarships that fit the mentee, above the rest', function () {
    fittingScholarship(['scholarship_name' => 'Beasiswa Dalam Negeri Uji']);
    Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scholarship_name' => 'Beasiswa Luar Negeri Uji',
        'scope' => LocationScope::LuarNegeri,
    ]);

    $component = Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('showEverything')
        ->call('revealRecommendations')
        ->assertSeeHtml('data-test="recommendation-section"')
        ->assertSeeInOrder(['Rekomendasi buatmu', 'Beasiswa Dalam Negeri Uji', 'Semua beasiswa', 'Beasiswa Luar Negeri Uji']);

    expect($component->viewData('recommended')->pluck('scholarship.scholarship_name')->all())->toBe(['Beasiswa Dalam Negeri Uji'])
        ->and($component->viewData('recommended')->first()['tier'])->toBeString();
});

test('recommendations are hidden while searching or filtering', function () {
    fittingScholarship(['scholarship_name' => 'Beasiswa Saat Filter']);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->set('search', 'Saat Filter')
        ->assertDontSeeHtml('data-test="recommendation-section"')
        ->assertSee('Hasil pencarian')
        ->assertSee('Beasiswa Saat Filter');
});

test('checking a scholarship moves it into Pilihanku and the first one becomes primary', function () {
    $first = fittingScholarship(['scholarship_name' => 'Beasiswa Centang Pertama']);
    $second = fittingScholarship(['scholarship_name' => 'Beasiswa Centang Kedua']);

    $component = Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('revealRecommendations')
        ->call('toggle', $first->id)
        ->call('toggle', $second->id)
        ->assertDispatched('small-win')
        ->assertSet('just_moved', $second->id)
        ->assertSeeInOrder(['Pilihanku', 'Beasiswa Centang', 'Beasiswa Centang', 'Rekomendasi']);

    expect($component->viewData('mine')->pluck('scholarship_id')->map(fn ($id): int => (int) $id)->all())->toEqualCanonicalizing([$first->id, $second->id])
        ->and($component->viewData('recommended'))->toBeEmpty()
        ->and($this->mentee->scholarshipApplications()->where('is_primary', true)->value('scholarship_id'))->toBe($first->id);
});

test('the same scholarship is never stored twice', function () {
    $scholarship = fittingScholarship();

    Livewire::actingAs($this->mentee)->test(Index::class)->call('toggle', $scholarship->id);

    app(ScholarshipApplicationServiceInterface::class)->select($this->mentee, [$scholarship->id]);

    expect($this->mentee->scholarshipApplications()->count())->toBe(1);
});

test('unchecking a scholarship without preparation moves it out and keeps a primary', function () {
    $first = fittingScholarship();
    $second = fittingScholarship();

    $component = Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('revealRecommendations')
        ->call('toggle', $first->id)
        ->call('toggle', $second->id)
        ->call('toggle', $first->id)
        ->assertSet('just_moved', $first->id);

    expect($this->mentee->scholarshipApplications()->pluck('scholarship_id')->map(fn ($id): int => (int) $id)->all())->toBe([$second->id])
        ->and($this->mentee->scholarshipApplications()->where('is_primary', true)->value('scholarship_id'))->toBe($second->id)
        ->and($component->viewData('recommended')->pluck('scholarship.id')->all())->toContain($first->id);
});

test('a scholarship with preparation cannot be unchecked, so the mentee data stays safe', function () {
    $scholarship = fittingScholarship();

    Livewire::actingAs($this->mentee)->test(Index::class)->call('toggle', $scholarship->id);

    $application = $this->mentee->scholarshipApplications()->firstOrFail();
    EssayBlock::query()->create(['scholarship_application_id' => $application->id, 'block_key' => 'hook', 'body' => 'Kalimat pembuka milikku sendiri.', 'is_done' => false]);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('toggle', $scholarship->id)
        ->assertDispatched('toast', variant: 'info', text: 'Persiapanmu di beasiswa ini sudah jalan, jadi nggak bisa dilepas biar datamu aman.');

    expect(ScholarshipApplication::query()->whereKey($application->id)->exists())->toBeTrue()
        ->and(EssayBlock::query()->where('scholarship_application_id', $application->id)->exists())->toBeTrue();
});

test('a mentee can change which chosen scholarship is primary', function () {
    $first = fittingScholarship();
    $second = fittingScholarship();

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('toggle', $first->id)
        ->call('toggle', $second->id)
        ->call('makePrimary', $second->id)
        ->assertSeeHtml('data-test="make-primary"')
        ->assertSeeHtml('data-test="mine-detail"');

    expect($this->mentee->scholarshipApplications()->where('is_primary', true)->value('scholarship_id'))->toBe($second->id)
        ->and($this->mentee->scholarshipApplications()->where('is_primary', true)->count())->toBe(1);
});

test('draft scholarships cannot be checked but a closed cycle can be prepared for', function () {
    $expired = fittingScholarship(['closing_date' => now()->subDay()]);
    $draft = Scholarship::factory()->forLevel(EducationLevel::S1)->draft()->create(['scope' => LocationScope::DalamNegeri]);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('toggle', $draft->id)
        ->assertDispatched('toast', variant: 'warning')
        ->call('toggle', $expired->id);

    // Keputusan Farhan 2026-12-09: a closed cycle is "Belum dibuka" and is chosen to prepare for the next one.
    expect($this->mentee->scholarshipApplications()->pluck('scholarship_id')->all())->toBe([$expired->id]);
});

test('recommendations show at most six cards and the rest stay in the catalog', function () {
    Scholarship::factory()->count(8)->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scope' => LocationScope::DalamNegeri,
    ]);

    $component = Livewire::actingAs($this->mentee)->test(Index::class)->call('revealRecommendations');

    expect($component->viewData('recommended'))->toHaveCount(Index::RECOMMENDATIONS)
        ->and($component->viewData('scholarships')->total())->toBe(2);
});

test('a mentee without a profile is invited to find matches instead of seeing recommendations', function () {
    $fresh = User::factory()->create();
    fittingScholarship();

    Livewire::actingAs($fresh)->test(Index::class)
        ->assertSeeHtml('data-test="match-cta"')
        ->assertDontSeeHtml('data-test="recommendation-section"');
});

test('recommendations close again on every visit and draw a pick from the top matches', function () {
    foreach (range(1, 9) as $n) {
        fittingScholarship(['scholarship_name' => 'Beasiswa Acak '.$n]);
    }

    $component = Livewire::actingAs($this->mentee)->test(Index::class)->call('revealRecommendations');

    expect($component->get('recommended_ids'))->toHaveCount(Index::RECOMMENDATIONS)
        ->and(Index::RECOMMENDATION_LAYOUTS)->toContain($component->get('recommend_layout'))
        ->and($component->viewData('recommended'))->toHaveCount(Index::RECOMMENDATIONS);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->assertSet('show_recommendations', false)
        ->assertSeeHtml('data-test="match-gate"');
});
