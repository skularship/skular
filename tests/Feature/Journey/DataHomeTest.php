<?php

use App\Livewire\Dashboard;
use App\Livewire\DataHome;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\User;
use Livewire\Livewire;

/**
 * "Rumah Data" (Langkah v2, Manajemen Database): one page with the data a mentee fills once and every chosen
 * scholarship reuses, shown as plain status labels and reached from Daftar and Pengaturan.
 */
test('Rumah Data lists the mentee data with plain statuses and how many picks use it', function () {
    config(['pricing.enabled' => false]);

    $mentee = User::factory()->profiled()->create();
    ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id]);

    $this->actingAs($mentee)->get(route('data.home'))
        ->assertOk()
        ->assertSeeHtml('data-test="data-profil"')
        ->assertSeeHtml('data-test="data-cerita"')
        ->assertSeeHtml('data-test="data-cv"')
        ->assertDontSeeHtml('data-test="data-berkas"')
        ->assertSee('Dipakai di 1 beasiswamu');

    Livewire::actingAs($mentee)->test(DataHome::class)
        ->assertSeeHtml('data-test="data-profil-status"')
        ->assertSee('Siap')
        ->assertSee('Belum diisi');
});

test('Rumah Data never shows another mentee score and counts a written test stage', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->create(['requires_language_test' => false]);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'tes', 'title' => 'Tes bahasa', 'source' => 'team']);
    ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id, 'scholarship_id' => $scholarship->id]);

    ScholarshipApplication::factory()->create([
        'user_id' => User::factory()->create()->id,
        'scholarship_id' => $scholarship->id,
        'test_score' => 'IELTS 8.5 milik orang lain',
    ]);

    $this->actingAs($mentee)->get(route('data.home'))
        ->assertOk()
        ->assertSeeHtml('data-test="data-skor"')
        ->assertDontSee('milik orang lain');
});

test('Daftar and Pengaturan link to Rumah Data', function () {
    $mentee = User::factory()->profiled()->create();

    Livewire::actingAs($mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="daftar-data-home"');

    $this->actingAs($mentee)->get(route('settings.hub'))
        ->assertOk()
        ->assertSeeHtml('data-test="settings-data-home"');
});

test('guests cannot open Rumah Data', function () {
    $this->get(route('data.home'))->assertRedirect(route('login'));
});
