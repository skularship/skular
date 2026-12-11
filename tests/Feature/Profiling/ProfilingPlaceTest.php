<?php

use App\Contracts\InstitutionDirectoryInterface;
use App\Contracts\ProfilingServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\UserProfileData;
use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\MatchTier;
use App\Livewire\Profiling\Wizard;
use App\Models\Cluster;
use App\Models\Scholarship;
use App\Models\User;
use Livewire\Livewire;

/**
 * Revisi 2026-12-11 (permintaan Farhan, "logika profiling awal-awal"): level -> target jenjang -> place step (country
 * + school/campus, now or as the destination), which replaces the location and campus questions.
 *
 * @param  array<string, mixed>  $answers
 */
function placeAnswers(array $answers): array
{
    $cluster = Cluster::query()->firstOrCreate(['name' => 'engineering'], Cluster::factory()->raw(['name' => 'engineering']));
    $base = validProfilingAnswers($cluster->id);
    unset($base['desired_location'], $base['campus_type']);

    return [...$base, ...$answers];
}

test('the wizard asks the level, then the target jenjang, then the place', function () {
    expect(array_slice(app(ProfilingServiceInterface::class)->steps(), 0, 4))
        ->toBe(['level', 'desired_level', 'desired_location', 'gpa']);
});

test('an on-going mentee in Indonesia picks a listed campus and its kind follows the list', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Wizard::class)
        ->call('submit', placeAnswers(['level' => 'S1', 'desired_level' => 'S1', 'study_country' => 'Indonesia', 'campus_name' => 'ugm']))
        ->assertReturned(['ok' => true]);

    $user->refresh();
    expect($user->desired_location)->toBe(LocationScope::DalamNegeri)
        ->and($user->desired_countries)->toBeNull()
        ->and($user->campus_name)->toBe('Universitas Gadjah Mada')
        ->and($user->campus_type)->toBe(CampusType::Negeri)
        ->and($user->school_name)->toBeNull()
        ->and($user->campus_is_target)->toBeFalse();
});

test('an on-going mentee names their school or campus', function () {
    Livewire::actingAs(User::factory()->create())->test(Wizard::class)
        ->call('submit', placeAnswers(['level' => 'S1', 'desired_level' => 'S1', 'study_country' => 'Indonesia', 'campus_name' => null]))
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 3)
        ->assertHasErrors(['campus_name']);

    $student = User::factory()->create();

    Livewire::actingAs($student)->test(Wizard::class)
        ->call('submit', placeAnswers(['level' => 'SMA', 'desired_level' => 'SMA', 'age' => '16', 'gpa' => null, 'report_average' => '88', 'study_country' => 'Indonesia', 'school_name' => ' SMA Negeri 1 Contoh ']))
        ->assertReturned(['ok' => true]);

    expect($student->refresh()->school_name)->toBe('SMA Negeri 1 Contoh')
        ->and($student->campus_name)->toBeNull()
        ->and($student->campus_type)->toBe(CampusType::Belum);
});

test('a mentee moving to the next level gives the destination country, the campus is optional', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Wizard::class)
        ->call('submit', placeAnswers(['level' => 'SMA', 'desired_level' => 'S1', 'age' => '17', 'gpa' => null, 'report_average' => '90', 'study_country' => 'Jepang', 'campus_name' => 'University of Tokyo']))
        ->assertReturned(['ok' => true]);

    $user->refresh();
    expect($user->desired_location)->toBe(LocationScope::LuarNegeri)
        ->and($user->desired_countries)->toBe(['Jepang'])
        ->and($user->campus_type)->toBe(CampusType::LuarNegeri)
        ->and($user->campus_name)->toBe('University of Tokyo')
        ->and($user->campus_is_target)->toBeTrue();

    $undecided = User::factory()->create();

    Livewire::actingAs($undecided)->test(Wizard::class)
        ->call('submit', placeAnswers(['level' => 'S1', 'desired_level' => 'S2', 'study_country' => 'luar_negeri']))
        ->assertReturned(['ok' => true]);

    expect($undecided->refresh()->desired_location)->toBe(LocationScope::LuarNegeri)
        ->and($undecided->desired_countries)->toBeNull()
        ->and($undecided->campus_name)->toBeNull();
});

test('an unlisted Indonesian campus keeps the kind the mentee chose, and unknown countries are rejected', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Wizard::class)
        ->call('submit', placeAnswers(['level' => 'S1', 'desired_level' => 'S1', 'study_country' => 'Indonesia', 'campus_name' => 'Institut Kampus Contoh', 'campus_type' => 'swasta']))
        ->assertReturned(['ok' => true]);

    expect($user->refresh()->campus_type)->toBe(CampusType::Swasta);

    Livewire::actingAs($user)->test(Wizard::class)
        ->call('submit', placeAnswers(['study_country' => 'Atlantis']))
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 3)
        ->assertHasErrors(['study_country']);
});

test('the campus search lists the campuses of the chosen country only', function () {
    $directory = app(InstitutionDirectoryInterface::class);

    expect($directory->search('Indonesia', 'ugm')[0]['name'])->toBe('Universitas Gadjah Mada')
        ->and($directory->find('Indonesia', 'Institut Teknologi Bandung')['ownership'])->toBe('negeri')
        ->and(collect($directory->search('Korea Selatan', 'Korea Advanced'))->pluck('name'))->toContain('Korea Advanced Institute of Science & Technology')
        ->and($directory->hasList('Atlantis'))->toBeFalse();

    Livewire::actingAs(User::factory()->create())->test(Wizard::class)
        ->call('searchInstitutions', 'Atlantis', 'univ')
        ->assertReturned([]);
});

test('a target campus outside a scholarship limit only asks to check, it never rules the scholarship out', function () {
    $scholarship = Scholarship::factory()->forLevel(EducationLevel::SMA)->withoutRequirements()->create([
        'scope' => LocationScope::DalamNegeri,
        'campuses' => ['Universitas Gadjah Mada'],
        'campus_types' => ['negeri'],
        'eligibility_checked_at' => now(),
    ]);
    $mentee = fn (array $attributes): UserProfileData => UserProfileData::fromUser(User::factory()->profiled()->create([
        'level' => EducationLevel::SMA,
        'desired_level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
        'gpa' => null,
        'report_average' => 90,
        'campus_is_target' => true,
        ...$attributes,
    ]));
    $matching = app(ScholarshipMatchingServiceInterface::class);

    $fits = $matching->matchOne($mentee(['campus_type' => CampusType::Negeri, 'campus_name' => 'Universitas Gadjah Mada']), $scholarship);
    $other = $matching->matchOne($mentee(['campus_type' => CampusType::Swasta, 'campus_name' => 'Universitas Kampus Contoh']), $scholarship);

    expect($fits?->tier)->not->toBe(MatchTier::Low)
        ->and(collect($fits?->reasons)->firstWhere('label', 'Kampus')->satisfied)->toBeTrue()
        ->and($other?->tier)->toBe(MatchTier::Good)
        ->and(collect($other?->reasons)->firstWhere('label', 'Kampus mitra')->detail)->toContain('Kampus tujuanmu belum ada');
});
