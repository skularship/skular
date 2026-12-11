<?php

use App\Livewire\DataHome;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\User;
use Livewire\Livewire;

/**
 * Bank cerita (revisi 2026-12-11): Rumah Data opens an overview of the story steps in order, and the mentee can save
 * their own "Profil Diri ala Skular" built only from what they wrote.
 */
test('Rumah Data opens the story bank with the steps in order', function () {
    $mentee = User::factory()->profiled()->create();
    JourneyExperience::factory()->for($mentee)->champion()->create(['name' => 'Panitia donor darah']);
    JourneyAnswer::query()->create(['user_id' => $mentee->id, 'question_key' => 'arah.kalimat', 'body' => 'Aku mau bikin klinik keliling di desaku.', 'mode' => 'self', 'attempts' => 1]);

    Livewire::actingAs($mentee)->test(DataHome::class)->assertSeeHtml('href="'.route('story-bank').'"');

    $this->actingAs($mentee)->get(route('story-bank'))
        ->assertOk()
        ->assertSeeInOrder(['Ceritain Pengalaman Kamu', 'Jadikan Cerita yang Nyambung', 'Kamu, Mau Jadi Apa?', 'Rencana Kontribusi'])
        ->assertSeeHtml('data-test="story-step-pengalaman" data-state="started"')
        ->assertSee('Panitia donor darah')
        ->assertSee('Aku mau bikin klinik keliling di desaku.')
        ->assertSeeHtml('href="'.route('story-bank.document').'"');
});

test('the profile document shows only the mentee own saved story', function () {
    $mentee = User::factory()->profiled()->create(['name' => 'Sinta Dewi']);
    JourneyExperience::factory()->for($mentee)->champion()->create(['name' => 'Panitia donor darah', 'result' => 'Pendonor naik jadi 132 orang.']);
    JourneyAnswer::query()->create(['user_id' => $mentee->id, 'question_key' => 'arah.kalimat', 'body' => 'Aku mau bikin klinik keliling di desaku.', 'mode' => 'self', 'attempts' => 1]);

    $other = User::factory()->create();
    JourneyExperience::factory()->for($other)->champion()->create(['name' => 'Cerita orang lain']);

    $this->actingAs($mentee)->get(route('story-bank.document'))
        ->assertOk()
        ->assertSee('Sinta Dewi')
        ->assertSee('Aku mau bikin klinik keliling di desaku.')
        ->assertSee('Pendonor naik jadi 132 orang.')
        ->assertDontSee('Cerita orang lain')
        ->assertSeeHtml('data-test="story-doc-print"')
        ->assertSeeHtml('data-test="legal-links"');
});

test('an empty story bank still opens with a friendly empty document', function () {
    $mentee = User::factory()->profiled()->create();

    $this->actingAs($mentee)->get(route('story-bank.document'))
        ->assertOk()
        ->assertSeeHtml('data-test="story-doc-empty"');
});
