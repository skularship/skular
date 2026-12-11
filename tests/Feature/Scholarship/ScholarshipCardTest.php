<?php

use App\Contracts\ScholarshipImageServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\UserProfileData;
use App\Enums\AdminRole;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\ScholarshipStatus;
use App\Filament\Resources\Scholarships\Pages\EditScholarship;
use App\Livewire\Scholarships\Index;
use App\Livewire\Scholarships\Show;
use App\Models\Scholarship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * Create a profiled S1 mentee who prefers domestic study.
 */
function cardMentee(): User
{
    return User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
    ]);
}

/**
 * Create an open scholarship that the card mentee matches.
 *
 * @param  array<string, mixed>  $attributes
 */
function cardScholarship(array $attributes = []): Scholarship
{
    return Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scope' => LocationScope::DalamNegeri,
        ...$attributes,
    ]);
}

test('a scholarship card shows its lazy loaded image', function () {
    $scholarship = cardScholarship(['scholarship_name' => 'Beasiswa Bergambar']);
    $scholarship->forceFill(['image_path' => 'scholarships/kartu.webp'])->saveQuietly();

    Livewire::actingAs(cardMentee())
        ->test(Index::class)
        ->assertSee('Beasiswa Bergambar')
        ->assertSeeHtml('src="/media/beasiswa/scholarships/kartu.webp"')
        ->assertSeeHtml('loading="lazy"')
        ->assertDontSeeHtml('data-test="scholarship-image-placeholder"');
});

test('a scholarship card without an image shows the branded placeholder', function () {
    cardScholarship(['scholarship_name' => 'Beasiswa Tanpa Gambar']);

    Livewire::actingAs(cardMentee())
        ->test(Index::class)
        ->assertSee('Beasiswa Tanpa Gambar')
        ->assertSeeHtml('data-test="scholarship-image-placeholder"');
});

test('the all scholarships page and the detail page show the card image or the placeholder', function () {
    $with_image = cardScholarship(['scholarship_name' => 'Beasiswa Bergambar']);
    $with_image->forceFill(['image_path' => 'scholarships/kartu.webp'])->saveQuietly();
    $without_image = cardScholarship(['scholarship_name' => 'Beasiswa Tanpa Gambar']);
    $mentee = cardMentee();
    $image_html = 'src="/media/beasiswa/scholarships/kartu.webp"';

    Livewire::actingAs($mentee)
        ->test(Index::class)
        ->assertSeeHtml($image_html)
        ->assertSeeHtml('data-test="scholarship-image-placeholder"');

    Livewire::actingAs($mentee)
        ->test(Show::class, ['scholarship' => $with_image])
        ->assertSeeHtml($image_html)
        ->assertDontSeeHtml('data-test="scholarship-image-placeholder"');

    Livewire::actingAs($mentee)
        ->test(Show::class, ['scholarship' => $without_image])
        ->assertSeeHtml('data-test="scholarship-image-placeholder"');
});

test('the recommendation card shows the match label but never the numeric score', function () {
    $mentee = cardMentee();
    // An unmet GPA plus a met age limit gives a distinctive partial score.
    $scholarship = cardScholarship(['minimum_value' => 3.5, 'maximum_age' => 30]);
    $mentee->update(['gpa' => 2.0, 'age' => 22]);

    $match = app(ScholarshipMatchingServiceInterface::class)
        ->matchOne(UserProfileData::fromUser($mentee->fresh()), $scholarship->fresh());

    expect($match->score)->toBeGreaterThan(5)->toBeLessThan(100);

    Livewire::actingAs($mentee->fresh())
        ->test(Index::class)
        ->call('revealRecommendations')
        ->assertSeeHtml('data-test="match-tier"')
        ->assertSeeText($match->tier->label())
        ->assertDontSeeText($match->tier->label().' · ')
        ->assertDontSeeText((string) $match->score);
});

test('a scholarship closed by the team cannot be selected or made primary', function () {
    $closed = cardScholarship(['scholarship_name' => 'Beasiswa Tutup']);
    $closed->forceFill(['status' => ScholarshipStatus::Closed])->saveQuietly();
    $mentee = cardMentee();

    Livewire::actingAs($mentee)
        ->test(Index::class)
        ->set('include_closed', true)
        ->assertSeeText('Ditutup')
        ->assertSeeHtml('disabled')
        ->assertDontSeeHtml('data-test="make-primary"')
        ->call('toggle', $closed->id);

    expect($mentee->scholarshipApplications()->count())->toBe(0);
});

test('a scholarship whose cycle closed reads Belum dibuka and can still be chosen to prepare early', function () {
    // Keputusan Farhan 2026-12-09: "masuk belum dibuka".
    $closed = cardScholarship([
        'scholarship_name' => 'Beasiswa Siklus Lalu',
        'opening_date' => now()->subMonths(3)->toDateString(),
        'closing_date' => now()->subDay()->toDateString(),
        'usual_open_month' => null,
    ]);
    $mentee = cardMentee();

    Livewire::actingAs($mentee)
        ->test(Index::class)
        ->assertSeeText('Belum dibuka')
        ->assertSeeText('Biasanya buka '.now()->subMonths(3)->locale('id')->translatedFormat('F'))
        ->assertDontSeeText('Sudah tutup')
        ->call('toggle', $closed->id);

    expect($mentee->scholarshipApplications()->pluck('scholarship_id')->all())->toBe([$closed->id]);

    $this->actingAs($mentee)->get(route('scholarships.show', $closed))
        ->assertOk()
        ->assertSeeHtml('data-test="next-cycle"')
        ->assertSee('Belum dibuka');
});

test('the window chip has three plain labels', function () {
    $open = cardScholarship(['opening_date' => now()->subWeek()->toDateString(), 'closing_date' => now()->addMonth()->toDateString()]);
    $later = cardScholarship(['opening_date' => now()->addMonth()->toDateString(), 'closing_date' => now()->addMonths(2)->toDateString()]);
    $usual = cardScholarship(['opening_date' => null, 'closing_date' => null, 'usual_open_month' => 3]);
    $unknown = cardScholarship(['opening_date' => null, 'closing_date' => null, 'usual_open_month' => null]);

    expect($open->opennessLabel())->toBe('Sedang buka')
        ->and($later->opennessLabel())->toBe('Belum dibuka')
        ->and($usual->opennessLabel())->toBe('Belum dibuka')
        ->and($unknown->opennessLabel())->toBe('Belum ada kabar');
});

test('the Daftar card tells open and not-open scholarships apart with registration dates only', function () {
    $today = CarbonImmutable::create(2026, 6, 10);
    $open = cardScholarship(['opening_date' => '2026-06-01', 'closing_date' => '2026-06-20']);
    $soon = cardScholarship(['opening_date' => '2026-07-10', 'closing_date' => '2026-08-31']);
    $last_cycle = cardScholarship(['opening_date' => '2026-03-03', 'closing_date' => '2026-04-15']);
    $usual = cardScholarship(['opening_date' => null, 'closing_date' => null, 'usual_open_month' => 3]);
    $unknown = cardScholarship(['opening_date' => null, 'closing_date' => null, 'usual_open_month' => null]);

    expect($open->registrationTiming($today))->toMatchArray(['state' => 'open', 'open' => true, 'days' => 10, 'text' => 'tutup 10 hari lagi'])
        ->and($soon->registrationTiming($today))->toMatchArray(['state' => 'soon', 'open' => false, 'days' => 30, 'text' => 'buka 30 hari lagi'])
        ->and($last_cycle->registrationTiming($today))->toMatchArray(['state' => 'usual', 'text' => 'biasanya 3 Mar - 15 Apr', 'short' => 'Biasanya Mar-Apr'])
        ->and($usual->registrationTiming($today))->toMatchArray(['state' => 'usual', 'text' => 'biasanya buka Maret'])
        ->and($unknown->registrationTiming($today))->toMatchArray(['state' => 'unknown', 'short' => null]);
});

test('only a chosen scholarship can be made primary', function () {
    $mentee = cardMentee();
    $outsider = cardScholarship();

    Livewire::actingAs($mentee)->test(Index::class)->call('makePrimary', $outsider->id)->assertStatus(404);

    expect($mentee->scholarshipApplications()->count())->toBe(0);
});

test('the detail page shows the match label and reasons for a profiled mentee', function () {
    $scholarship = cardScholarship();

    Livewire::actingAs(cardMentee())
        ->test(Show::class, ['scholarship' => $scholarship])
        ->assertSeeHtml('data-test="match-gate"')
        // Revisi 2026-12-05: ready with the page but hidden until the short animation reveals it in the browser.
        ->assertSeeHtml('data-test="match-result-ready"')
        ->assertDontSeeHtml('data-test="match-result-shown"')
        ->call('checkMatch')
        ->assertSeeHtml('data-test="match-result-shown"')
        ->assertSeeHtml('data-test="match-reasons"')
        ->assertSeeText('Kecocokan dengan profilmu');
});

test('the detail page hides match reasons for a scholarship outside the mentee level', function () {
    $scholarship = Scholarship::factory()->forLevel(EducationLevel::S3)->create();

    Livewire::actingAs(cardMentee())
        ->test(Show::class, ['scholarship' => $scholarship])
        ->assertSeeHtml('data-test="match-out-of-scope"')
        ->assertDontSeeHtml('data-test="match-reasons"')
        ->assertSeeHtml('data-test="find-better-match"')
        ->assertSee('cocokkan=1', false);
});

test('the "carikan yang cocok" link opens the recommendations right away', function () {
    cardScholarship(['scholarship_name' => 'Beasiswa Pas']);
    cardScholarship(['scholarship_name' => 'Beasiswa Pas Juga']);
    $mentee = cardMentee();

    $this->actingAs($mentee)->get(route('scholarships.index'))->assertDontSeeHtml('data-test="recommendation-section"');
    $this->actingAs($mentee)->get(route('scholarships.index', ['cocokkan' => 1]))
        ->assertSeeHtml('data-test="recommendation-section"')
        ->assertSeeHtml('data-test="match-rating"');
});

test('a stored card image is downscaled to a small webp', function () {
    Storage::fake('public');

    $path = app(ScholarshipImageServiceInterface::class)
        ->store(UploadedFile::fake()->image('foto.jpg', 2000, 1000));

    Storage::disk('public')->assertExists($path);

    [$width, $height] = getimagesizefromstring((string) Storage::disk('public')->get($path));

    expect($path)->toStartWith('scholarships/')->toEndWith('.webp')
        ->and($width)->toBe(512)
        ->and($height)->toBe(256);
});

test('replacing a card image removes the previous file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('scholarships/lama.webp', 'x');
    Storage::disk('public')->put('scholarships/baru.webp', 'y');

    $scholarship = cardScholarship(['image_path' => 'scholarships/lama.webp']);
    $scholarship->update(['image_path' => 'scholarships/baru.webp']);

    Storage::disk('public')->assertMissing('scholarships/lama.webp');
    Storage::disk('public')->assertExists('scholarships/baru.webp');
});

test('the admin form rejects a card image larger than 5 MB', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));
    $scholarship = cardScholarship();

    Livewire::actingAs($admin)
        ->test(EditScholarship::class, ['record' => $scholarship->getRouteKey()])
        ->fillForm(['image_path' => UploadedFile::fake()->image('besar.jpg')->size(6000)])
        ->call('save')
        ->assertHasFormErrors(['image_path']);

    expect($scholarship->fresh()->image_path)->toBeNull();
});

test('the admin form stores an accepted card image as a resized webp', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));
    $scholarship = cardScholarship();

    Livewire::actingAs($admin)
        ->test(EditScholarship::class, ['record' => $scholarship->getRouteKey()])
        ->fillForm(['image_path' => UploadedFile::fake()->image('kartu.png', 1200, 1200)])
        ->call('save')
        ->assertHasNoFormErrors();

    $path = $scholarship->fresh()->image_path;

    expect($path)->toEndWith('.webp');
    Storage::disk('public')->assertExists($path);
});
