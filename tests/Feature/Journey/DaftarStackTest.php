<?php

use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Enums\EducationLevel;
use App\Livewire\Dashboard;
use App\Models\Scholarship;
use App\Models\User;
use Livewire\Livewire;

/**
 * Daftar (revisi 2026-12-05): one stacked scholarship card with up/down, far locked steps folded into a stub,
 * and sheets that lead with a filled example.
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

test('only the first locked step of each zone is drawn and the rest fold into a stub', function () {
    $component = Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="langkah-stub"')
        ->assertSeeHtml('data-test="langkah-nyambung"')
        ->assertDontSeeHtml('data-test="langkah-mimpi"');

    $component->set('show_all', true)
        ->assertSeeHtml('data-test="langkah-mimpi"')
        ->assertDontSeeHtml('data-test="langkah-stub"');
});

test('an open step sheet leads with a filled example and a locked one shows a teaser', function () {
    Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="example-cerita"')
        ->assertSee('Contoh hasil yang bagus')
        ->assertSeeHtml('data-test="peek-nyambung"')
        ->assertSee('Nanti hasilmu kira-kira begini');
});
