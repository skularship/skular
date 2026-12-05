<?php

use App\Livewire\Game\Index;
use App\Models\GameWishlist;
use App\Models\User;
use Livewire\Livewire;

test('the game gallery shows all 7 upcoming games with real wishlist counts and lets mentees toggle wishlist votes', function () {
    $menteeA = User::factory()->profiled()->create();
    $menteeB = User::factory()->profiled()->create();

    GameWishlist::query()->create([
        'user_id' => $menteeB->id,
        'game_slug' => 'grand-theft-skular',
    ]);

    $this->actingAs($menteeA)
        ->get(route('game.index'))
        ->assertOk()
        ->assertSee('upcoming-games', false)
        ->assertSeeText('Grand Theft Skular')
        ->assertSeeText('Skular Shooting')
        ->assertSeeText('Skular Run')
        ->assertSeeText('Skular vs Zombie')
        ->assertSeeText('Skular Open World Multiplayer')
        ->assertSeeText('Skular Combat')
        ->assertSeeText('Skocer');

    Livewire::actingAs($menteeA)
        ->test(Index::class)
        ->assertSeeHtml('data-test="wishlist-count-grand-theft-skular"')
        ->call('toggleWishlist', 'grand-theft-skular')
        ->assertDispatched('sfx', name: 'wishlist');

    expect(GameWishlist::query()->where('game_slug', 'grand-theft-skular')->count())->toBe(2);

    // Toggling again removes the mentee's vote cleanly.
    Livewire::actingAs($menteeA)
        ->test(Index::class)
        ->call('toggleWishlist', 'grand-theft-skular')
        ->assertDispatched('sfx', name: 'uncheck');

    expect(GameWishlist::query()->where('game_slug', 'grand-theft-skular')->count())->toBe(1);

    // Unknown game slugs are ignored safely.
    Livewire::actingAs($menteeA)
        ->test(Index::class)
        ->call('toggleWishlist', 'unknown-fake-game');

    expect(GameWishlist::query()->where('game_slug', 'unknown-fake-game')->count())->toBe(0);
});
