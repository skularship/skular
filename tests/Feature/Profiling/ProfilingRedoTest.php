<?php

use App\Data\UserProfileData;
use App\Livewire\Profiling\Wizard;
use App\Models\Cluster;
use App\Models\User;
use App\Services\ProfilingService;
use Livewire\Livewire;

/**
 * Profiling ulang (revisi 2026-12-10, Farhan): every mentee profiled before config('profiling.version') walks the
 * profiling once more (answers prefilled), Profil Diri offers a jump to any step, and the optional language score
 * reaches the matching.
 */
test('a mentee profiled on an older version is sent to profiling ulang once, then back', function () {
    $mentee = User::factory()->profiled()->create(['profiling_version' => null]);

    $this->actingAs($mentee)->get(route('dashboard'))->assertRedirect(route('profiling', ['ulang' => 1]));

    $this->actingAs($mentee)->get(route('profiling', ['ulang' => 1]))
        ->assertOk()
        ->assertSeeHtml('data-test="profiling-redo"')
        ->assertDontSeeHtml('data-test="profile-summary-card"');

    $cluster = Cluster::factory()->create();

    Livewire::actingAs($mentee)
        ->withQueryParams([])
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'language_score' => 'IELTS 6.5'])
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $mentee->refresh();

    expect($mentee->profiling_version)->toBe((int) config('profiling.version'))
        ->and($mentee->language_score)->toBe('IELTS 6.5')
        ->and(UserProfileData::fromUser($mentee)->language_scores)->toMatchArray(['ielts' => 6.5]);

    $this->actingAs($mentee)->get(route('dashboard'))->assertOk();
});

test('a current mentee is not redirected and sees the step picker on Profil Diri', function () {
    $mentee = User::factory()->profiled()->create();

    $this->actingAs($mentee)->get(route('dashboard'))->assertOk();
    $this->actingAs($mentee)->get(route('profiling'))
        ->assertOk()
        ->assertSeeHtml('data-test="profiling-redo-steps"')
        ->assertSeeHtml('data-test="redo-step-study_field"')
        ->assertSeeHtml('data-test="profile-summary-card"');
});

test('a mentee without a profile is not caught by profiling ulang and a junk language score is ignored', function () {
    $this->actingAs(User::factory()->create(['profiling_version' => null]))->get(route('dashboard'))->assertOk();

    expect(ProfilingService::languageScore('<b>gak tau</b>'))->toBeNull()
        ->and(ProfilingService::languageScore(' TOEFL ITP 550 '))->toBe('TOEFL ITP 550');
});
