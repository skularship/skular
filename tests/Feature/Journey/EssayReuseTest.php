<?php

use App\Livewire\Track\Essay;
use App\Models\EssayBlock;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Livewire;

/**
 * Langkah v2 "banyak": an essay block written for one pick is offered on another pick without being copied or
 * saved, and with the Toko off the essay editor is open for everyone.
 */
test('a block written for another pick is offered and only fills the editor', function () {
    config(['pricing.enabled' => false]);
    $mentee = User::factory()->profiled()->create();
    $first = ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id]);
    $second = ScholarshipApplication::factory()->create(['user_id' => $mentee->id]);
    $key = array_key_first((array) config('journey.essay.blocks'));
    EssayBlock::query()->create(['scholarship_application_id' => $first->id, 'block_key' => $key, 'body' => 'Cerita pembuka dari beasiswa pertama.', 'is_done' => true]);

    Livewire::actingAs($mentee)->test(Essay::class, ['application' => $second])
        ->assertSet('pro_locked', false)
        ->assertSeeHtml('data-test="essay-reuse"')
        ->call('useFromOther', $first->id)
        ->assertSet('answer', 'Cerita pembuka dari beasiswa pertama.');

    expect(EssayBlock::query()->where('scholarship_application_id', $second->id)->exists())->toBeFalse();
});
