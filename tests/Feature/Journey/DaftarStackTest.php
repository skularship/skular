<?php

use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Enums\EducationLevel;
use App\Livewire\Dashboard;
use App\Models\Scholarship;
use App\Models\User;
use Livewire\Livewire;

/**
 * Daftar (revisi 2026-12-05, Langkah v2 2026-12-07): one stacked scholarship card with up/down, every stage open
 * (no stub), and sheets that lead with a filled example.
 */
beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create();
    $this->scholarships = Scholarship::factory()->count(3)->forLevel(EducationLevel::S1)->sequence(
        ['scholarship_name' => 'Beasiswa Tumpuk Satu', 'closing_date' => now()->addDays(10), 'funding_summary' => 'Kuliah gratis + Rp3 jt/bulan'],
        ['scholarship_name' => 'Beasiswa Tumpuk Dua', 'closing_date' => now()->addDays(20)],
        ['scholarship_name' => 'Beasiswa Tumpuk Tiga', 'closing_date' => now()->addDays(30)],
    )->create();

    app(ScholarshipApplicationServiceInterface::class)->select($this->mentee, $this->scholarships->pluck('id')->all(), $this->scholarships[0]->id);
});

test('the stacked card shows one scholarship with its benefit and moves down and up with wrap-around', function () {
    $component = Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="stack-card"')
        ->assertSee('Kuliah gratis + Rp3 jt/bulan')
        ->assertSee('1/3');

    $component->call('switchStep', 1)->assertSet('switch_direction', 'down')->assertSee('2/3');
    $component->call('switchStep', -1)->call('switchStep', -1)->assertSet('switch_direction', 'up')->assertSee('3/3');

    expect($this->mentee->scholarshipApplications()->where('is_primary', true)->value('scholarship_id'))->toBe($this->scholarships[2]->id);
});

test('with every stage open nothing folds into a stub (Langkah v2)', function () {
    Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertDontSeeHtml('data-test="langkah-stub"')
        ->assertSeeHtml('data-test="langkah-esai"')
        ->assertSeeHtml('data-test="langkah-kirim"')
        ->assertDontSeeHtml('data-test="langkah-cerita"');
});

test('an open step sheet leads with a filled example and no teaser lock', function () {
    // Cek Kecocokanmu shows the mentee's own match instead of an example (Langkah v2).
    Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="sheet-match"')
        ->assertDontSeeHtml('data-test="example-syarat"')
        ->assertSeeHtml('data-test="example-berkas"')
        ->assertSee('Contoh hasil yang bagus')
        ->assertDontSee('Nanti hasilmu kira-kira begini');
});
