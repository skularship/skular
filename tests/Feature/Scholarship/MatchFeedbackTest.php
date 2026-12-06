<?php

/**
 * "Seberapa cocok sama dirimu?" (revisi 2026-12-06): a small rating after the recommendations and after a match on one
 * scholarship, saved per mentee per place, the latest one wins.
 */

use App\Livewire\Feedback\MatchRating;
use App\Models\MatchFeedback;
use App\Models\Scholarship;
use App\Models\User;
use Livewire\Livewire;

test('a mentee rates the recommendations and can change the rating later', function () {
    $mentee = User::factory()->profiled()->create();

    Livewire::actingAs($mentee)->test(MatchRating::class, ['context' => 'rekomendasi'])
        ->assertSet('rating', null)
        ->call('rate', 4)
        ->assertSet('rating', 4)
        ->call('rate', 2)
        ->assertSet('rating', 2);

    expect(MatchFeedback::query()->where('user_id', $mentee->id)->sole()->rating)->toBe(2);

    Livewire::actingAs($mentee)->test(MatchRating::class, ['context' => 'rekomendasi'])->assertSet('rating', 2);
});

test('a scholarship rating is kept per scholarship and an out of range rating is ignored', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->create();

    Livewire::actingAs($mentee)->test(MatchRating::class, ['context' => 'beasiswa', 'scholarship_id' => $scholarship->id])
        ->call('rate', 9)
        ->assertSet('rating', null)
        ->call('rate', 5);

    expect(MatchFeedback::query()->sole())
        ->context->toBe('beasiswa')
        ->scholarship_id->toBe($scholarship->id)
        ->rating->toBe(5);
});
