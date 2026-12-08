<?php

/**
 * Feedback T1 (keputusan Farhan 2026-12-08): "Langkah ini jelas?" under each step sheet on Daftar. "Bingung" is stored
 * and opens the Tanya / lapor sheet with the step named; the team sees the most confusing steps.
 */

use App\Contracts\StepFeedbackServiceInterface;
use App\Enums\SupportTicketCategory;
use App\Livewire\Dashboard;
use App\Livewire\Support\QuickReport;
use App\Models\ScholarshipApplication;
use App\Models\StepFeedback;
use App\Models\SupportTicket;
use App\Models\User;
use Livewire\Livewire;

it('shows the one-tap step feedback under a step sheet on Daftar', function (): void {
    $user = User::factory()->profiled()->create();
    ScholarshipApplication::factory()->for($user)->create(['is_primary' => true]);

    Livewire::actingAs($user)->test(Dashboard::class)
        ->assertSeeHtml('data-test="step-feedback-berkas"')
        ->assertSee('Langkah ini jelas?');
});

it('stores the latest answer per step and opens Tanya / lapor on Bingung', function (): void {
    $user = User::factory()->profiled()->create();
    $application = ScholarshipApplication::factory()->for($user)->create(['is_primary' => true]);

    Livewire::actingAs($user)->test(Dashboard::class)
        ->call('rateStep', $application->id, 'berkas', 'clear')
        ->assertDispatched('small-win')
        ->call('rateStep', $application->id, 'berkas', 'confused')
        ->assertDispatched('quick-report-open', kind: 'confusing');

    expect(StepFeedback::query()->sole())
        ->step_key->toBe('berkas')
        ->verdict->toBe('confused')
        ->and(app(StepFeedbackServiceInterface::class)->verdictsFor($user, $application->id))->toBe(['berkas' => 'confused']);
});

it('ignores unknown steps and answers, and never touches another mentee scholarship', function (): void {
    $user = User::factory()->profiled()->create();
    $own = ScholarshipApplication::factory()->for($user)->create(['is_primary' => true]);
    $other = ScholarshipApplication::factory()->create();

    $component = Livewire::actingAs($user)->test(Dashboard::class)
        ->call('rateStep', $own->id, 'bukan-langkah', 'confused')
        ->call('rateStep', $own->id, 'berkas', 'marah');

    expect(StepFeedback::query()->count())->toBe(0);

    $component->call('rateStep', $other->id, 'berkas', 'confused')->assertNotFound();
});

it('counts the most confusing steps for the team', function (): void {
    $service = app(StepFeedbackServiceInterface::class);

    foreach (range(1, 3) as $i) {
        $application = ScholarshipApplication::factory()->create();
        $service->record($application->user, $application, 'esai', 'confused');
        $service->record($application->user, $application, 'berkas', $i === 1 ? 'confused' : 'clear');
    }

    $steps = $service->confusingSteps();

    expect($steps)->toHaveCount(2)
        ->and($steps[0])->toMatchArray(['step' => 'esai', 'title' => 'Tulis Esai / Motlet-mu', 'confused' => 3, 'clear' => 0])
        ->and($steps[1])->toMatchArray(['step' => 'berkas', 'confused' => 1, 'clear' => 2]);
});

it('takes "Info beasiswa salah" from the Tanya / lapor sheet', function (): void {
    $user = User::factory()->profiled()->create();

    Livewire::actingAs($user)->test(QuickReport::class)
        ->call('send', 'scholarship', 'Tenggatnya sudah berubah')
        ->assertReturned(true);

    expect(SupportTicket::query()->sole()->category)->toBe(SupportTicketCategory::Scholarship);
});
