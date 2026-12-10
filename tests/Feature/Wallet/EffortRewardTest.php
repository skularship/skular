<?php

use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Livewire\Wallet\Badge;
use App\Models\JourneyExperience;
use App\Models\User;

function storyText(int $words, string $extra = ''): string
{
    return trim(implode(' ', array_fill(0, $words, 'kata')).' '.$extra);
}

function fillStory(User $user, JourneyExperience $experience, int $words, string $detail = ''): void
{
    foreach (array_keys(JourneyExperience::PART_COLUMNS) as $part) {
        app(JourneyServiceInterface::class)->savePart($user, $experience, $part, storyText($words, in_array($part, ['aksi', 'hasil'], true) ? $detail : ''), null);
    }
}

test('a half-done story earns no Diamond, a complete one earns a little, a detailed one earns the most', function () {
    $user = User::factory()->create();
    $short = JourneyExperience::factory()->for($user)->create();
    fillStory($user, $short, 5);
    expect($user->fresh()->coin_balance)->toBe(0);

    $good = JourneyExperience::factory()->for($user)->create();
    fillStory($user, $good, 20);
    expect($user->fresh()->coin_balance)->toBe(4);

    $great = JourneyExperience::factory()->for($user)->create();
    fillStory($user, $great, 40, 'naik 30 persen');
    expect($user->fresh()->coin_balance)->toBe(4 + 12);

    // Saving again pays nothing more.
    app(JourneyServiceInterface::class)->savePart($user, $great->fresh(), 'aksi', storyText(40, 'naik 30 persen'), null);
    expect($user->fresh()->coin_balance)->toBe(16);
});

test('only the first stories pay and the ways list shows the biggest reward first', function () {
    config(['coins.effort.experience.max_experiences' => 1]);
    $user = User::factory()->create();

    fillStory($user, JourneyExperience::factory()->for($user)->create(), 20);
    fillStory($user, JourneyExperience::factory()->for($user)->create(), 20);

    $ways = app(EffortRewardServiceInterface::class)->ways($user);
    expect($user->fresh()->coin_balance)->toBe(4)
        ->and($ways[0]['reward'])->toBe(max(array_column($ways, 'reward')))
        ->and(collect($ways)->firstWhere('note', '!=', null)['note'])->toContain('Sisa 0');
});

test('a mentee who profiled before the gift existed can claim the 30 Diamond once', function () {
    $user = User::factory()->profiled()->create();
    $rewards = app(EffortRewardServiceInterface::class);

    expect(collect($rewards->ways($user))->firstWhere('key', 'profiling')['state'])->toBe('claimable');

    Livewire\Livewire::actingAs($user)->test(Badge::class)->call('claimWay', 'profiling');
    Livewire\Livewire::actingAs($user)->test(Badge::class)->call('claimWay', 'profiling');

    expect($user->fresh()->coin_balance)->toBe(30)
        ->and(collect($rewards->ways($user))->firstWhere('key', 'profiling')['state'])->toBe('done');
});

test('a mentee without a finished profiling cannot claim the profiling gift', function () {
    $user = User::factory()->create(['profile_completed_at' => null]);

    expect(app(EffortRewardServiceInterface::class)->claimMilestone($user, 'profiling'))->toBe(0)
        ->and(app(EffortRewardServiceInterface::class)->claimMilestone($user->forceFill(['profile_completed_at' => now()]), 'jagoan'))->toBe(0)
        ->and($user->fresh()->coin_balance)->toBe(0);
});
