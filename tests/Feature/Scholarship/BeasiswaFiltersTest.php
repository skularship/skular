<?php

use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\LocationScope;
use App\Livewire\Scholarships\Index;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use App\Models\User;
use Livewire\Livewire;

/**
 * Beasiswa (revisi 2026-12-05): profile filters on by default, Pendanaan apart from Cakupan, Syarat filter, sort by
 * benefit or fewest requirements, benefit line and preview on the card, and the visual detail page.
 */
beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
    ]);
});

test('a profiled mentee opens the page with the filters of their profile', function () {
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Pas Profil', 'scope' => LocationScope::DalamNegeri]);
    Scholarship::factory()->forLevel(EducationLevel::S2)->create(['scholarship_name' => 'Beasiswa Jenjang Lain', 'scope' => LocationScope::DalamNegeri]);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->assertSet('level', 'S1')
        ->assertSet('scope', 'dalam_negeri')
        ->assertSeeHtml('data-test="profile-filters"')
        ->assertSee('Beasiswa Pas Profil')
        ->assertDontSee('Beasiswa Jenjang Lain')
        ->call('showEverything')
        ->assertSet('level', '')
        ->assertSet('show_everything', true)
        ->assertSee('Beasiswa Jenjang Lain')
        ->assertSeeHtml('data-test="apply-profile"')
        ->call('applyProfileFilters')
        ->assertSet('level', 'S1');
});

test('a mentee without a profile opens every scholarship with no filter', function () {
    Livewire::actingAs(User::factory()->create())->test(Index::class)
        ->assertSet('level', '')
        ->assertSet('scope', '');
});

test('funding and requirement filters narrow the list', function () {
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Penuh IELTS', 'funding_type' => FundingType::Penuh, 'requirement_tags' => ['ielts']]);
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Parsial SAT', 'funding_type' => FundingType::Parsial, 'requirement_tags' => ['sat']]);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('showEverything')
        ->set('funding', 'penuh')
        ->assertSee('Beasiswa Penuh IELTS')
        ->assertDontSee('Beasiswa Parsial SAT')
        ->set('funding', '')
        // Every requirement starts checked; unchecking SAT ("aku nggak punya SAT") hides the SAT scholarship.
        ->call('toggleRequirement', 'sat')
        ->assertSee('Beasiswa Penuh IELTS')
        ->assertDontSee('Beasiswa Parsial SAT')
        ->call('toggleRequirement', 'bukan-tag')
        ->assertSet('lacking', ['sat'])
        ->call('clearFilter', 'requirement:sat')
        ->assertSet('lacking', [])
        ->assertSee('Beasiswa Parsial SAT');
});

test('scholarships with the same name show once with a badge per jenjang', function () {
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Kembar']);
    $s2 = Scholarship::factory()->forLevel(EducationLevel::S2)->create(['scholarship_name' => 'Beasiswa Kembar']);

    $html = Livewire::actingAs(User::factory()->create())->test(Index::class)->html();

    expect(substr_count($html, '>Beasiswa Kembar</a>'))->toBe(1)
        ->and($html)->toContain('data-test="level-badge-'.$s2->id.'"');
});

test('recommendations open only after "Cocokkan dengan profilku"', function () {
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Cocok', 'scope' => LocationScope::DalamNegeri]);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->assertSeeHtml('data-test="match-gate"')
        ->call('revealRecommendations')
        ->assertSet('show_recommendations', true)
        ->assertDontSeeHtml('data-test="match-gate"');
});

test('the list can be sorted by the biggest benefit or the fewest requirements', function () {
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Kecil Banyak Syarat', 'benefit_value' => 5_000_000, 'requirement_tags' => ['ielts', 'esai', 'cv']]);
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Besar Sedikit Syarat', 'benefit_value' => 90_000_000, 'requirement_tags' => []]);
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Tanpa Nilai Penuh', 'funding_type' => FundingType::Penuh, 'requirement_tags' => ['cv']]);

    $component = Livewire::actingAs(User::factory()->create())->test(Index::class)
        ->set('sort', 'benefit')
        ->assertSeeInOrder(['Beasiswa Besar Sedikit Syarat', 'Beasiswa Kecil Banyak Syarat', 'Beasiswa Tanpa Nilai Penuh']);

    $component->set('sort', 'requirements')
        ->assertSeeInOrder(['Beasiswa Besar Sedikit Syarat', 'Beasiswa Tanpa Nilai Penuh', 'Beasiswa Kecil Banyak Syarat']);
});

test('a card shows the benefit under the name and a preview on hover', function () {
    Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scholarship_name' => 'Beasiswa Intip', 'funding_summary' => 'Kuliah gratis + Rp2 jt/bulan', 'requirement_tags' => ['ielts']]);

    Livewire::actingAs(User::factory()->create())->test(Index::class)
        ->assertSeeHtml('data-test="card-benefit"')
        ->assertSee('Kuliah gratis + Rp2 jt/bulan')
        ->assertSeeHtml('data-test="card-preview"')
        ->assertSee('IELTS');
});

test('the detail page shows the facts as tiles, the requirements and the selection steps', function () {
    $scholarship = Scholarship::factory()->forLevel(EducationLevel::S1)->create([
        'scholarship_name' => 'Beasiswa Visual',
        'funding_type' => FundingType::Penuh,
        'funding_summary' => 'Kuliah + biaya hidup',
        'requirement_tags' => ['ielts', 'rekomendasi'],
    ]);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'wawancara', 'title' => 'Wawancara panel', 'source' => ScholarshipStep::SOURCE_AI]);

    $this->actingAs($this->mentee)->get(route('scholarships.show', $scholarship))
        ->assertOk()
        ->assertSeeHtml('data-test="detail-tiles"')
        ->assertSee('Kuliah + biaya hidup')
        ->assertSee('Pendanaan penuh')
        ->assertSee('Surat rekomendasi')
        ->assertSeeHtml('data-test="detail-steps"')
        ->assertSee('Wawancara panel')
        ->assertDontSee('AI, belum dicek');
});

test('Beasiswa offers "Sesuaikan ulang" back to profiling', function () {
    Livewire::actingAs($this->mentee)->test(Index::class)
        ->assertSeeHtml('data-test="reprofile"')
        ->assertSee('Sesuaikan ulang');
});
