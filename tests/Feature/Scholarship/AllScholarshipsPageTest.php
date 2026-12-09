<?php

use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\LocationScope;
use App\Livewire\Scholarships\Index;
use App\Livewire\Scholarships\Show;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
    ]);
});

/**
 * Create a mentee-visible scholarship with predictable attributes.
 */
function catalogScholarship(string $name, array $attributes = []): Scholarship
{
    return Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create(array_merge([
        'scholarship_name' => $name,
        'institution' => 'Yayasan '.Str::slug($name),
        'scope' => LocationScope::DalamNegeri,
        'closing_date' => now()->addDays(30)->toDateString(),
    ], $attributes));
}

test('drafts and archived scholarships are never listed', function () {
    catalogScholarship('Beasiswa Aktif Uji');
    Scholarship::factory()->draft()->create(['scholarship_name' => 'Beasiswa Draft Rahasia']);
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Arsip', 'status' => 'archived']);

    Livewire::actingAs($this->mentee)
        ->test(Index::class)
        ->assertSee('Beasiswa Aktif Uji')
        ->assertDontSee('Beasiswa Draft Rahasia')
        ->assertDontSee('Beasiswa Arsip');
});

test('closed scholarships are hidden by default and revealed on request', function () {
    Scholarship::factory()->closed()->create(['scholarship_name' => 'Beasiswa Ditutup Uji']);

    Livewire::actingAs($this->mentee)
        ->test(Index::class)
        ->call('showEverything')
        ->assertDontSee('Beasiswa Ditutup Uji')
        ->set('include_closed', true)
        ->assertSee('Beasiswa Ditutup Uji');
});

test('search matches both the name and the institution', function () {
    catalogScholarship('Beasiswa Alpha Unggulan');
    catalogScholarship('Beasiswa Beta', ['institution' => 'Universitas Nusantara']);

    Livewire::actingAs($this->mentee)
        ->test(Index::class)
        ->set('search', 'Alpha')
        ->assertSee('Beasiswa Alpha Unggulan')
        ->assertDontSee('Beasiswa Beta');

    Livewire::actingAs($this->mentee)
        ->test(Index::class)
        ->set('search', 'Nusantara')
        ->assertSee('Beasiswa Beta')
        ->assertDontSee('Beasiswa Alpha Unggulan');
});

test('the level and location filters narrow the list', function () {
    catalogScholarship('Beasiswa S1 Uji', ['level' => EducationLevel::S1]);
    catalogScholarship('Beasiswa S2 Uji', ['level' => EducationLevel::S2]);

    Livewire::actingAs($this->mentee)
        ->test(Index::class)
        ->set('level', EducationLevel::S2->value)
        ->assertSee('Beasiswa S2 Uji')
        ->assertDontSee('Beasiswa S1 Uji');
});

test('the deadline sort puts the closest deadline first', function () {
    // A mentee without Profil Diri sees no recommendations, so every scholarship stays in the catalog grid.
    catalogScholarship('Beasiswa Lambat', ['closing_date' => now()->addDays(40)->toDateString()]);
    catalogScholarship('Beasiswa Cepat', ['closing_date' => now()->addDays(3)->toDateString()]);

    $component = Livewire::actingAs(User::factory()->create())->test(Index::class)->set('sort', 'deadline');

    $names = $component->viewData('scholarships')->pluck('scholarship_name')->all();

    expect($names)->toBe(['Beasiswa Cepat', 'Beasiswa Lambat']);
});

test('the catalog distinguishes initial, search, and filtered empty states', function () {
    Livewire::actingAs($this->mentee)
        ->test(Index::class)
        ->assertSee('Belum ada beasiswa yang tersedia')
        ->set('search', 'tidak-ada-hasil')
        ->assertSee('Yah, belum ketemu!')
        ->assertDontSee('Belum ada beasiswa yang tersedia')
        ->set('search', '')
        ->set('level', EducationLevel::S2->value)
        ->assertSee('Tidak ada hasil untuk filter ini')
        ->call('resetFilters')
        ->assertSee('Belum ada beasiswa yang tersedia');
});

test('the catalog paginates nine scholarships per page', function () {
    collect(range(1, 12))->each(fn (int $i) => catalogScholarship('Beasiswa Halaman '.$i));

    $component = Livewire::actingAs(User::factory()->create())->test(Index::class);

    $page = $component->viewData('scholarships');

    expect($page->total())->toBe(12)
        ->and($page->count())->toBe(9)
        ->and($page->hasMorePages())->toBeTrue();
});

test('the detail page renders the stored scholarship fields', function () {
    $scholarship = catalogScholarship('Beasiswa Detail Uji', [
        'location' => 'Jakarta',
        'estimated_quota' => 25,
        'minimum_value' => 3.50,
        'maximum_age' => 25,
        'note' => 'Catatan penting untuk pendaftar.',
    ]);

    $this->actingAs($this->mentee)
        ->get(route('scholarships.show', $scholarship))
        ->assertOk()
        ->assertSee('Beasiswa Detail Uji')
        ->assertSee('Jakarta')
        ->assertSee('Persyaratan')
        ->assertSee('Catatan penting untuk pendaftar.');
});

test('a draft scholarship detail is not reachable', function () {
    $draft = Scholarship::factory()->draft()->create();

    $this->actingAs($this->mentee)
        ->get(route('scholarships.show', $draft))
        ->assertNotFound();
});

test('adding a scholarship from the detail page stores the selection', function () {
    $scholarship = catalogScholarship('Beasiswa Tambah Uji');

    Livewire::actingAs($this->mentee)
        ->test(Show::class, ['scholarship' => $scholarship])
        ->call('addToSelection')
        ->assertHasNoErrors();

    expect($this->mentee->scholarshipApplications()->count())->toBe(1);
});

test('the detail page enforces the plan scholarship cap', function () {
    $max = app(ScholarshipApplicationServiceInterface::class)->maxSelections($this->mentee);

    collect(range(1, $max))->each(fn (int $i) => ScholarshipApplication::factory()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => catalogScholarship('Beasiswa Terpilih '.$i)->id,
    ]));

    $sixth = catalogScholarship('Beasiswa Keenam');

    Livewire::actingAs($this->mentee)
        ->test(Show::class, ['scholarship' => $sixth])
        ->call('addToSelection')
        ->assertHasErrors('selection');

    expect($this->mentee->scholarshipApplications()->count())->toBe($max);
});

test('an already selected scholarship shows the continue call to action', function () {
    $scholarship = catalogScholarship('Beasiswa Sudah Dipilih');
    ScholarshipApplication::factory()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => $scholarship->id,
    ]);

    Livewire::actingAs($this->mentee)
        ->test(Show::class, ['scholarship' => $scholarship])
        ->assertSeeHtml('data-test="study-scholarship"')
        ->call('study')
        ->assertRedirect(route('dashboard'));
});

test('pelajari ticks the scholarship into pilihanku and opens its steps', function () {
    $scholarship = catalogScholarship('Beasiswa Langsung Pelajari');

    Livewire::actingAs($this->mentee)
        ->test(Show::class, ['scholarship' => $scholarship])
        ->call('study')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $application = $this->mentee->scholarshipApplications()->where('scholarship_id', $scholarship->id)->first();

    expect($application)->not->toBeNull()
        ->and($application->is_primary)->toBeTrue();
});

test('funding has its own filter apart from the study destination', function () {
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Dana Penuh', 'scope' => LocationScope::Penuh, 'funding_type' => FundingType::Penuh]);
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Dana Parsial', 'scope' => LocationScope::Parsial, 'funding_type' => FundingType::Parsial]);

    Livewire::actingAs(User::factory()->create())
        ->test(Index::class)
        ->assertSeeHtml('data-test="funding-penuh"')
        ->assertDontSeeHtml('value="Penuh"')
        ->set('funding', FundingType::Penuh->value)
        ->assertSee('Beasiswa Dana Penuh')
        ->assertDontSee('Beasiswa Dana Parsial');
});

test('a mentee without a profile sees the match card that opens profiling', function () {
    $newcomer = User::factory()->create();

    Livewire::actingAs($newcomer)
        ->test(Index::class)
        ->assertSee('Bingung pilih yang mana?')
        ->assertSee('Cari beasiswa yang cocok untukku')
        ->assertDontSeeHtml('data-test="recommendation-section"')
        ->call('findMatches')
        ->assertRedirect(route('profiling'));
});

test('a profiled mentee gets the recommendations instead of the match card', function () {
    Livewire::actingAs($this->mentee)
        ->test(Index::class)
        ->assertDontSee('Bingung pilih yang mana?')
        ->call('findMatches')
        ->assertRedirect(route('scholarships.index').'#rekomendasi');
});

test('the catalog works without profiling and offers a visible clear-filter button', function () {
    catalogScholarship('Beasiswa Tanpa Profil');

    $this->actingAs(User::factory()->create())
        ->get(route('scholarships.index'))
        ->assertOk()
        ->assertSee('Beasiswa Tanpa Profil');

    Livewire::actingAs(User::factory()->create())
        ->test(Index::class)
        ->assertDontSeeHtml('data-test="clear-filters"')
        ->set('level', EducationLevel::S2->value)
        ->assertSeeHtml('data-test="clear-filters"')
        ->call('resetFilters')
        ->assertSet('level', '');
});

test('an empty profile filter offers every scholarship when others are open', function () {
    $mentee = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
    ]);
    Scholarship::factory()->forLevel(EducationLevel::S3)->withoutRequirements()->create([
        'scholarship_name' => 'Beasiswa Doktor Uji',
        'scope' => LocationScope::LuarNegeri,
        'closing_date' => now()->addDays(30)->toDateString(),
    ]);

    Livewire::actingAs($mentee)
        ->test(Index::class)
        ->assertSee('Belum ada lagi yang pas sama profilmu')
        ->assertSeeHtml('data-test="empty-show-everything"')
        ->call('showEverything')
        ->assertSee('Beasiswa Doktor Uji');
});

test('a chosen scholarship never shows again in the list through another jenjang or letter case', function () {
    // Masukan mentee 2026-12-09: "Beasiswa BSI Scholarship muncul 2 kali".
    $chosen = catalogScholarship('BSI Scholarship Uji');
    $other_level = catalogScholarship('BSI Scholarship Uji', ['level' => EducationLevel::SMA]);
    $other_case = catalogScholarship(' bsi scholarship uji ');
    catalogScholarship('Beasiswa Lain Uji');

    app(ScholarshipApplicationServiceInterface::class)->select($this->mentee, [$chosen->id]);

    $component = Livewire::actingAs($this->mentee)->test(Index::class)->set('show_recommendations', false);
    $listed = collect($component->viewData('scholarships')->items());

    expect($listed->pluck('scholarship_name')->all())->toBe(['Beasiswa Lain Uji'])
        ->and($component->viewData('variants')->get(Scholarship::nameKey('BSI Scholarship Uji'))->pluck('id')->sort()->values()->all())
        ->toBe(collect([$chosen->id, $other_level->id, $other_case->id])->sort()->values()->all());
});

test('same-name scholarships of different letter case share one card', function () {
    catalogScholarship('Beasiswa Kembar Uji');
    catalogScholarship('BEASISWA KEMBAR UJI ');

    $listed = collect(Livewire::actingAs($this->mentee)->test(Index::class)->set('show_recommendations', false)->viewData('scholarships')->items());

    expect($listed)->toHaveCount(1);
});
