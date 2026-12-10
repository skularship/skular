<?php

use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\StepAnalyticsServiceInterface;
use App\Enums\AdminRole;
use App\Enums\EducationLevel;
use App\Filament\Widgets\ScholarshipStepCompletion;
use App\Livewire\Dashboard;
use App\Models\Scholarship;
use App\Models\ScholarshipStepSnapshot;
use App\Models\StepDailySnapshot;
use App\Models\StepEvent;
use App\Models\StepFeedback;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * P1 2026-12-08 (objektif 3): step events from Daftar, the official-site click, and the nightly completion snapshot that
 * ranks "langkah terburuk".
 */
beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create();
    $this->scholarship = Scholarship::factory()->forLevel(EducationLevel::S1)->create(['link' => 'https://beasiswa.example.org/daftar']);
    app(ScholarshipApplicationServiceInterface::class)->select($this->mentee, [$this->scholarship->id], $this->scholarship->id);
    $this->application = $this->mentee->scholarshipApplications()->firstOrFail();
});

test('opening a step sheet records one open event and repeats inside the dedupe window are ignored', function () {
    $component = Livewire::actingAs($this->mentee)->test(Dashboard::class);

    $component->call('trackStep', $this->application->id, 'berkas');
    $component->call('trackStep', $this->application->id, 'berkas');

    expect(StepEvent::query()->where('event', 'open')->where('step_key', 'berkas')->count())->toBe(1);
});

test('unknown steps and another mentee\'s application are never recorded', function () {
    $other = User::factory()->profiled()->create();
    $analytics = app(StepAnalyticsServiceInterface::class);

    expect($analytics->record($this->mentee, $this->application->id, 'bukan-langkah', 'open'))->toBeFalse()
        ->and($analytics->record($this->mentee, $this->application->id, 'berkas', 'hapus'))->toBeFalse()
        ->and($analytics->record($other, $this->application->id, 'berkas', 'open'))->toBeFalse()
        ->and(StepEvent::query()->count())->toBe(0);
});

test('the official site button records the click and redirects to the scholarship link', function () {
    $this->actingAs($this->mentee)
        ->get(route('scholarships.official', $this->scholarship))
        ->assertRedirect('https://beasiswa.example.org/daftar');

    expect(StepEvent::query()->where('event', 'official_link')->where('step_key', 'kirim')->where('scholarship_application_id', $this->application->id)->exists())->toBeTrue();
});

test('a link that is not http or https is never followed', function () {
    $this->scholarship->forceFill(['link' => 'javascript:alert(1)'])->save();

    $this->actingAs($this->mentee)->get(route('scholarships.official', $this->scholarship))->assertNotFound();
});

test('the snapshot counts each step on the path and ranks stuck and confusing steps first', function () {
    config(['journey.analytics.min_on_path' => 1]);
    $this->application->forceFill(['created_at' => now()->subDays(10)])->save();
    StepFeedback::query()->create(['user_id' => $this->mentee->id, 'scholarship_application_id' => $this->application->id, 'step_key' => 'berkas', 'verdict' => 'confused']);

    $this->artisan('steps:snapshot')->assertSuccessful();

    $syarat = StepDailySnapshot::query()->where('step_key', 'syarat')->firstOrFail();
    expect($syarat->on_path)->toBe(1)
        ->and($syarat->current)->toBe(1)
        ->and($syarat->stuck)->toBe(1)
        ->and(StepDailySnapshot::query()->where('step_key', 'berkas')->value('confused'))->toBe(1);

    $worst = app(StepAnalyticsServiceInterface::class)->worstSteps(2);
    expect($worst)->toHaveCount(2)
        ->and(collect($worst)->pluck('key')->all())->toContain('syarat');
});

test('the snapshot of the same date is rewritten, never duplicated', function () {
    $this->artisan('steps:snapshot')->assertSuccessful();
    $first = StepDailySnapshot::query()->count();
    $this->artisan('steps:snapshot')->assertSuccessful();

    expect(StepDailySnapshot::query()->count())->toBe($first);
});

test('the snapshot also counts every step per scholarship for the admin completion table', function () {
    $this->artisan('steps:snapshot')->assertSuccessful();

    $completion = app(StepAnalyticsServiceInterface::class)->scholarshipCompletion();
    $row = collect($completion['rows'])->firstWhere('id', $this->scholarship->id);

    expect($completion['date'])->not->toBeNull()
        ->and($row)->not->toBeNull()
        ->and($row['chosen'])->toBe(1)
        ->and($row['finished'])->toBe(0)
        ->and(collect($row['steps'])->firstWhere('key', 'syarat'))->toMatchArray(['on_path' => 1, 'done' => 0, 'current' => 1])
        ->and(ScholarshipStepSnapshot::query()->count())->toBeGreaterThan(1);

    $this->artisan('steps:snapshot')->assertSuccessful();
    expect(ScholarshipStepSnapshot::query()->where('step_key', '_all')->count())->toBe(1);
});

test('the per-scholarship completion widget shows the scholarship and only Super Admin or Co-Admin can recount', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));
    $product = User::factory()->create(['email_verified_at' => now()]);
    $product->assignRole(Role::findOrCreate(AdminRole::AdminProduct->value, 'web'));

    $this->actingAs($admin);
    Livewire::test(ScholarshipStepCompletion::class)
        ->assertSee('Belum ada data')
        ->call('recount')
        ->assertSee($this->scholarship->scholarship_name);

    $this->actingAs($product);
    Livewire::test(ScholarshipStepCompletion::class)->call('recount')->assertForbidden();
});
