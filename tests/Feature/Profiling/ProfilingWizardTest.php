<?php

use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\UserProfileData;
use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\StudyField;
use App\Livewire\Profiling\Wizard;
use App\Models\Cluster;
use App\Models\Scholarship;
use App\Models\User;
use Livewire\Livewire;

/**
 * A complete, valid profiling batch as the browser sends it.
 *
 * @return array<string, string>
 */
function validProfilingAnswers(int $cluster_id): array
{
    return [
        'level' => 'S1',
        'age' => '21',
        'gpa' => '3.75',
        'has_sktm' => '1',
        'desired_level' => 'S2',
        'desired_location' => 'luar_negeri',
        'cluster' => (string) $cluster_id,
        'study_field' => 'sains',
        'campus_type' => 'negeri',
        'province' => 'Jawa Barat',
        'phone' => '081234567890',
    ];
}

test('a guest is redirected to login before profiling', function () {
    $this->get(route('profiling'))->assertRedirect(route('login'));
});

test('unverified mentees cannot open the profiling wizard', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('profiling'))
        ->assertRedirect(route('verification.notice'));
});

test('the wizard starts on the first question', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->assertSet('step', 1)
        ->assertSee('Kamu cari beasiswa untuk jenjang apa?');
});

test('the wizard navigates and answers on the client without step endpoints', function () {
    expect(method_exists(Wizard::class, 'next'))->toBeFalse()
        ->and(method_exists(Wizard::class, 'goBack'))->toBeFalse()
        ->and(method_exists(Wizard::class, 'goToStep'))->toBeFalse()
        ->and(method_exists(Wizard::class, 'selectChoice'))->toBeFalse()
        ->and(method_exists(Wizard::class, 'finish'))->toBeFalse();
});

test('the location step only offers domestic and international study destinations', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profiling'))
        ->assertOk()
        ->assertSee('Preferensi lokasi beasiswa')
        ->assertSee('data-test="option-desired-location-dalam_negeri"', false)
        ->assertSee('data-test="option-desired-location-luar_negeri"', false)
        ->assertDontSee('data-test="option-desired-location-Tunjangan saja"', false)
        ->assertDontSee('data-test="option-desired-location-Parsial"', false)
        ->assertDontSee('data-test="option-desired-location-Penuh"', false);
});

test('a funding category cannot be submitted as a location preference', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'desired_location' => 'Penuh'])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 6)
        ->assertHasErrors(['desired_location']);

    expect($user->refresh()->profile_completed_at)->toBeNull();
});

test('finishing the wizard shows matching scholarships on the recommendation page', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    $domestic = Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scholarship_name' => 'Beasiswa Domestik Pasca Wizard',
        'scope' => LocationScope::DalamNegeri,
    ]);

    Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scholarship_name' => 'Beasiswa Internasional Pasca Wizard',
        'scope' => LocationScope::LuarNegeri,
    ]);

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'desired_location' => 'dalam_negeri'])
        ->assertHasNoErrors()
        ->assertRedirect(route('scholarships.index').'#rekomendasi');

    expect($user->refresh()->desired_location)->toBe(LocationScope::DalamNegeri);

    // The catalogue opens with the profile filters on (revisi 2026-12-05); "Tampilkan semua" lifts them.
    // Recommendations open behind the match button on every visit (revisi 2026-12-06 malam).
    $this->actingAs($user)
        ->get(route('scholarships.index'))
        ->assertOk()
        ->assertSeeInOrder(['Beasiswa mana yang paling klop sama kamu?', 'Semua beasiswa', 'Beasiswa Domestik Pasca Wizard'])
        ->assertDontSee('Beasiswa Internasional Pasca Wizard');

    $this->actingAs($user)
        ->get(route('scholarships.index', ['semua' => 1]))
        ->assertOk()
        ->assertSee('Beasiswa Domestik Pasca Wizard')
        ->assertSee('Beasiswa Internasional Pasca Wizard');
});

test('every single choice question renders one radio group bound to frontend state', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profiling'))
        ->assertOk()
        ->assertSee('x-model="answers.level"', false)
        ->assertSee('name="answers.level"', false)
        ->assertSee('x-model="answers.desired_location"', false)
        ->assertSee('x-model="answers.has_sktm"', false)
        ->assertSee('type="radio"', false)
        ->assertDontSee('wire:model="level"', false);

    // The wizard itself never writes per answer (the page layout's Live Mentor may use $wire.set on its own).
    Livewire::actingAs($user)->test(Wizard::class)->assertDontSeeHtml('$wire.set');
});

test('answering a question does not write anything to the profile', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Wizard::class);

    expect($user->refresh()->level)->toBeNull()
        ->and($user->age)->toBeNull()
        ->and($user->profile_completed_at)->toBeNull();
});

test('finishing the wizard persists the whole batch and opens the recommendations', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', validProfilingAnswers($cluster->id))
        ->assertDispatched('celebrate', fn (string $name, array $params): bool => str_starts_with($params['title'], 'Profilmu jadi'))
        ->assertHasNoErrors()
        ->assertRedirect(route('scholarships.index').'#rekomendasi');

    $user->refresh();

    expect($user->level->value)->toBe('S1')
        ->and($user->age)->toBe(21)
        ->and((float) $user->gpa)->toBe(3.75)
        ->and($user->has_sktm)->toBeTrue()
        ->and($user->desired_level->value)->toBe('S2')
        ->and($user->desired_location->value)->toBe('luar_negeri')
        ->and($user->cluster_id)->toBe($cluster->id)
        ->and($user->phone)->toBe('081234567890')
        ->and($user->hasCompletedProfile())->toBeTrue()
        ->and(session('profiling_level'))->toBeNull();
});

test('an incomplete batch is rejected and points at the first missing question', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [])
        // Keputusan Farhan 2026-12-09: the goal (target jenjang) is the first question.
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 1)
        ->assertHasErrors(['desired_level', 'level']);

    expect($user->refresh()->profile_completed_at)->toBeNull();
});

test('the age question enforces the allowed range on the final batch', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'age' => '10'])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 4)
        ->assertHasErrors(['age']);

    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'age' => '61'])
        ->assertHasErrors(['age']);

    expect($user->refresh()->profile_completed_at)->toBeNull();
});

test('the gpa question rejects values outside the four point scale', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'gpa' => '4.5'])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 3)
        ->assertHasErrors(['gpa']);
});

test('a school or first semester student answers the report average instead of an IPK', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $student = User::factory()->create();

    Livewire::actingAs($student)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'level' => 'SMP', 'age' => '14', 'gpa' => null])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 3)
        ->assertHasErrors(['report_average']);

    Livewire::actingAs($student)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'level' => 'SMA', 'age' => '16', 'gpa' => null, 'report_average' => '86.5'])
        ->assertReturned(['ok' => true]);

    expect($student->refresh()->report_average)->toBe('86.50')
        ->and($student->gpa)->toBeNull();

    $freshman = User::factory()->create();

    Livewire::actingAs($freshman)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'semester' => '1', 'gpa' => null, 'report_average' => '90'])
        ->assertReturned(['ok' => true]);

    expect($freshman->refresh()->current_semester)->toBe(1)
        ->and($freshman->report_average)->toBe('90.00');
});

test('the province is required for region specific scholarships', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);

    Livewire::actingAs(User::factory()->create())
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'province' => null])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 7)
        ->assertHasErrors(['province']);
});

test('the phone question only accepts digits, plus, dash and spaces', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'phone' => 'nomor saya 0812'])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 8)
        ->assertHasErrors(['phone']);
});

test('an option that is not offered by the backend is rejected', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'level' => 'sarjana'])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 2)
        ->assertHasErrors(['level']);

    expect($user->refresh()->profile_completed_at)->toBeNull();
});

test('the bidang follows the rumpun jurusan, so it is never asked twice', function () {
    $engineering = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->assertDontSeeHtml('data-step="cluster"')
        ->call('submit', [...validProfilingAnswers(0), 'cluster' => null, 'study_field' => 'teknik'])
        ->assertHasNoErrors();

    expect($user->refresh()->cluster_id)->toBe($engineering->id);
});

test('the sktm answer maps the card value onto the stored boolean', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'has_sktm' => '0'])
        ->assertHasNoErrors();

    expect($user->refresh()->has_sktm)->toBeFalse();
});

test('extra keys in the batch are ignored and cannot overwrite the profile', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $other = Cluster::factory()->create(['name' => 'bisnis']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [
            ...validProfilingAnswers($cluster->id),
            'cluster_id' => (string) $other->id,
            'profile_completed_at' => '2000-01-01 00:00:00',
        ])
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->cluster_id)->toBe($cluster->id)
        ->and($user->profile_completed_at?->year)->toBe(now()->year);
});

test('submitting the same batch twice does not create duplicate data', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();
    $answers = validProfilingAnswers($cluster->id);

    $component = Livewire::actingAs($user)->test(Wizard::class);

    $component->call('submit', $answers)->assertHasNoErrors();
    $component->call('submit', $answers)->assertHasNoErrors();

    expect(User::query()->count())->toBe(1)
        ->and($user->refresh()->cluster_id)->toBe($cluster->id)
        ->and($user->hasCompletedProfile())->toBeTrue();
});

test('a returning mentee sees their stored answers pre-filled', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->profiled()->create([
        'level' => 'S1',
        'age' => 22,
        'cluster_id' => $cluster->id,
    ]);

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->assertSet('answers.level', 'S1')
        ->assertSet('answers.age', 22);
});

test('a rejected batch writes nothing and can be retried without losing the profile', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)->test(Wizard::class);

    $component
        ->call('submit', [...validProfilingAnswers($cluster->id), 'phone' => 'nomor saya'])
        ->assertHasErrors(['phone'])
        ->assertSet('answers.level', null)
        ->assertSet('step', 1);

    expect($user->refresh()->profile_completed_at)->toBeNull();

    $component
        ->call('submit', validProfilingAnswers($cluster->id))
        ->assertHasNoErrors()
        ->assertRedirect(route('scholarships.index').'#rekomendasi');

    expect($user->refresh()->hasCompletedProfile())->toBeTrue();
});

test('the unified profil diri page exposes both profile and cv tabs and updates the sidebar labels', function () {
    $user = User::factory()->profiled()->create([
        'name' => 'Alya Mentee',
        'phone' => '081298765432',
    ]);

    $this->actingAs($user)
        ->get(route('profiling'))
        ->assertOk()
        ->assertSee('Profil Diri')
        ->assertSee('Profiling')
        ->assertSeeHtml('data-test="tab-self"')
        ->assertSee('CV Saya')
        ->assertSee('Daftar')
        ->assertSee('Pengaturan')
        ->assertDontSee('Roadmap Belajar')
        ->assertSeeHtml('data-test="profile-summary-card"')
        ->assertSee('Alya Mentee');

    $this->actingAs($user)
        ->get(route('profiling', ['tab' => 'cv']))
        ->assertOk()
        ->assertSeeHtml('data-test="cv-tab-content"')
        ->assertSee('Belum ada isi CV')
        ->assertDontSeeHtml('data-test="profiling-wizard"');
});

test('finishing the wizard the first time gives the 30 Diamond gift once and stores the semester', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();
    $answers = [...validProfilingAnswers($cluster->id), 'level' => EducationLevel::S1->value, 'semester' => '5'];

    Livewire::actingAs($user)->test(Wizard::class)->call('submit', $answers)->assertHasNoErrors();
    Livewire::actingAs($user->refresh())->test(Wizard::class)->call('submit', $answers)->assertHasNoErrors();

    expect($user->refresh()->coin_balance)->toBe(30)
        ->and($user->current_semester)->toBe(5);
});

test('a scholarship outside the mentee semester range does not meet eligibility', function () {
    $scholarship = Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create(['min_semester' => 3, 'max_semester' => 6]);
    $user = User::factory()->create(['level' => EducationLevel::S1, 'current_semester' => 8, 'age' => 21]);

    $match = app(ScholarshipMatchingServiceInterface::class)->matchOne(UserProfileData::fromUser($user), $scholarship);

    expect($scholarship->semesterLabel())->toBe('semester 3-6')
        ->and($scholarship->acceptsSemester(4))->toBeTrue()
        ->and(collect($match?->reasons)->first(fn ($reason): bool => $reason->label === 'Semester')?->satisfied)->toBeFalse();
});

test('a mentee without a profile sees the focused onboarding header instead of the Profil Diri tabs', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profiling'))
        ->assertOk()
        ->assertSeeHtml('data-test="profiling-onboarding-header"')
        ->assertSee('Cari beasiswa yang cocok buatmu')
        ->assertDontSeeHtml('data-test="profil-diri-tabs"');
});

test('the campus step stores the campus, study field, major and province, and points back to itself when incomplete', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'campus_type' => null])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 7)
        ->assertHasErrors(['campus_type']);

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'province' => 'Atlantis'])
        ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['step'] === 7);

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [
            ...validProfilingAnswers($cluster->id),
            'campus_type' => 'swasta',
            'campus_name' => '  Universitas Contoh  ',
            'study_field' => 'sosial_hukum',
            'major' => 'Ilmu Hukum',
            'province' => 'Jawa Timur',
        ])
        ->assertReturned(['ok' => true]);

    $user->refresh();
    expect($user->campus_type)->toBe(CampusType::Swasta)
        ->and($user->campus_name)->toBe('Universitas Contoh')
        ->and($user->study_field)->toBe(StudyField::SosialHukum)
        ->and($user->major)->toBe('Ilmu Hukum')
        ->and($user->province)->toBe('Jawa Timur');
});

test('a mentee profiled before the campus step starts from a study field guessed from their bidang', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->profiled()->create(['cluster_id' => $cluster->id, 'study_field' => null]);

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->assertSet('answers.study_field', 'teknik')
        ->assertSet('answers.campus_type', null);
});

test('the gender answer is optional and kept when given', function () {
    // Revisi 2026-12-09: asked with the age for scholarships limited to one gender.
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Wizard::class)
        ->assertSeeHtml('data-test="input-gender"')
        ->call('submit', validProfilingAnswers($cluster->id))
        ->assertHasNoErrors();

    expect($user->refresh()->gender)->toBeNull();

    Livewire::actingAs($user)->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'gender' => 'perempuan'])
        ->assertHasNoErrors();

    expect($user->refresh()->gender)->toBe(Gender::Perempuan);

    Livewire::actingAs($user)->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'gender' => 'bukan'])
        ->assertHasErrors('gender');
});

test('a school student can say their grade and a graduate their graduation year', function () {
    // Revisi 2026-12-10: both optional, asked on the level step; values that do not fit the level are dropped.
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();
    $school = [...validProfilingAnswers($cluster->id), 'level' => 'SMA', 'gpa' => null, 'report_average' => '88'];

    Livewire::actingAs($user)->test(Wizard::class)
        ->assertSeeHtml('data-test="input-school-grade"')
        ->call('submit', [...$school, 'school_grade' => '12', 'graduation_year' => '2020'])
        ->assertHasNoErrors();

    expect($user->refresh()->school_grade)->toBe(12)->and($user->graduation_year)->toBeNull();

    Livewire::actingAs($user)->test(Wizard::class)
        ->assertSet('answers.school_grade', 12)
        ->call('submit', [...$school, 'school_grade' => 'lulus', 'graduation_year' => (string) now()->year])
        ->assertHasNoErrors();

    expect($user->refresh()->school_grade)->toBeNull()->and($user->graduation_year)->toBe((int) now()->year);

    Livewire::actingAs($user)->test(Wizard::class)
        ->assertSet('answers.school_grade', 'lulus')
        ->call('submit', [...$school, 'school_grade' => '8'])
        ->assertHasNoErrors();

    expect($user->refresh()->school_grade)->toBeNull()->and($user->graduation_year)->toBeNull();
});
