<?php

use App\Livewire\Dashboard;
use App\Livewire\Scholarships\Show as ScholarshipShow;
use App\Livewire\Track\Package;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Livewire;

/**
 * "Cara daftar pakai Skular" (revisi 2026-12-06 malam): the six-stop picture on Daftar, the "Cek Kecocokan" step
 * (Langkah v2) done from the scholarship page or right in its Daftar sheet, and the Paket Daftar export that
 * finishes its own step.
 */
beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create();
    $this->application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Paket Uji'])->id,
    ]);
});

test('Daftar shows how to apply with Skular and where the mentee is', function () {
    $this->actingAs($this->mentee)->get(route('dashboard'))
        ->assertOk()
        ->assertSeeHtml('data-test="how-it-works"')
        ->assertSeeHtml('data-test="how-here"')
        ->assertSee('Daftar di situs resmi');
});

test('reading the requirements finishes the Cek Kecocokan step', function () {
    Livewire::actingAs($this->mentee)
        ->test(ScholarshipShow::class, ['scholarship' => $this->application->scholarship])
        ->assertSeeHtml('data-test="requirements-read-button"')
        ->call('markRequirementsRead');

    expect($this->application->fresh()->requirements_read_at)->not->toBeNull();
});

test('checking the match on the scholarship page finishes the Cek Kecocokan step', function () {
    Livewire::actingAs($this->mentee)
        ->test(ScholarshipShow::class, ['scholarship' => $this->application->scholarship])
        ->call('checkMatch');

    expect($this->application->fresh()->requirements_read_at)->not->toBeNull();
});

test('the Daftar sheet shows the match and finishes the step without leaving the page', function () {
    $component = Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="sheet-match"');

    $component->call('confirmRequirements', $this->application->id);

    expect($this->application->fresh()->requirements_read_at)->not->toBeNull();

    $foreign = ScholarshipApplication::factory()->create(['user_id' => User::factory()->create()->id]);

    $component->call('confirmRequirements', $foreign->id)->assertStatus(404);

    expect($foreign->fresh()->requirements_read_at)->toBeNull();
});

test('a mentee without a finished profile is sent to Profil Diri from the sheet', function () {
    $fresh = User::factory()->create();
    ScholarshipApplication::factory()->primary()->create(['user_id' => $fresh->id]);

    Livewire::actingAs($fresh)->test(Dashboard::class)
        ->assertSeeHtml('data-test="sheet-need-profile"');
});

test('the Paket Daftar belongs to its owner and exporting finishes its step', function () {
    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('jalur.paket', $this->application))
        ->assertNotFound();

    Livewire::actingAs($this->mentee)
        ->test(Package::class, ['application' => $this->application])
        ->assertSee('Beasiswa Paket Uji')
        ->assertSeeHtml('data-test="reuse-card"')
        ->call('download')
        ->assertFileDownloaded('paket-daftar-beasiswa-paket-uji.txt');

    expect($this->application->fresh()->exported_at)->not->toBeNull();
});
