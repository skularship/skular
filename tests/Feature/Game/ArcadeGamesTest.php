<?php

use App\Contracts\CoinServiceInterface;
use App\Models\GameInventory;
use App\Models\GameScore;
use App\Models\User;

test('all three arcade games render fullscreen and appear as playable cards on /game', function () {
    $mentee = User::factory()->profiled()->create();

    $this->actingAs($mentee)
        ->get(route('game.index'))
        ->assertOk()
        ->assertSee('arcade-card-skular-bird', false)
        ->assertSee('arcade-card-skular-run', false)
        ->assertSee('arcade-card-skular-vs-zombie', false);

    foreach (['game.bird', 'game.run', 'game.zombie'] as $routeName) {
        $this->actingAs($mentee)
            ->get(route($routeName))
            ->assertOk()
            ->assertSee('arcade-frame', false);
    }
});

test('universal Diamond wallet works across all arcade games for skins, upgrades, boosters, and instant revive', function () {
    // Pro-price assertions; the non-Pro 2x is covered in TryoutPagesTest.
    config(['coins.non_pro_multiplier' => 1]);
    $mentee = User::factory()->profiled()->create();
    app(CoinServiceInterface::class)->credit($mentee, 200, 'admin_grant');

    // Buy a character in Skular Bird (74 Diamonds = Rp5.000) -> auto-equipped
    $this->actingAs($mentee)
        ->postJson(route('game.arcade.buy', 'skular-bird'), ['item' => 'hantu_bijak'])
        ->assertOk()
        ->assertJsonPath('diamonds', 126)
        ->assertJsonPath('equipped', 'hantu_bijak');

    // Buy a permanent upgrade in Skular Run (12 Diamonds) -> level 1
    $this->actingAs($mentee)
        ->postJson(route('game.arcade.buy', 'skular-run'), ['item' => 'upg_magnet'])
        ->assertOk()
        ->assertJsonPath('diamonds', 114)
        ->assertJsonPath('inventory.upg_magnet.level', 1);

    // Buy and consume a booster in Skular vs Zombie (4 Diamonds)
    $this->actingAs($mentee)
        ->postJson(route('game.arcade.buy', 'skular-vs-zombie'), ['item' => 'boost_drone'])
        ->assertOk()
        ->assertJsonPath('diamonds', 110)
        ->assertJsonPath('inventory.boost_drone.quantity', 1);

    $this->actingAs($mentee)
        ->postJson(route('game.arcade.consume', 'skular-vs-zombie'), ['item' => 'boost_drone'])
        ->assertOk()
        ->assertJsonPath('consumed', true)
        ->assertJsonPath('inventory.boost_drone.quantity', 0);

    // Instant Diamond Revive (3 Diamonds)
    $this->actingAs($mentee)
        ->postJson(route('game.arcade.buy', 'skular-bird'), ['item' => 'revive'])
        ->assertOk()
        ->assertJsonPath('diamonds', 107)
        ->assertJsonPath('bought', 'revive');

    expect(GameInventory::query()->where('user_id', $mentee->id)->count())->toBe(3);
});

test('buying an item without enough Diamonds is rejected with 422', function () {
    $mentee = User::factory()->profiled()->create();

    $this->actingAs($mentee)
        ->postJson(route('game.arcade.buy', 'skular-run'), ['item' => 'cyber_scholar'])
        ->assertStatus(422)
        ->assertJsonStructure(['error', 'diamonds']);
});

test('finishing a run saves score to weekly leaderboard, awards EXP and quiz Diamonds, and shows personal best', function () {
    config(['coins.arena.daily_free_coins' => 60]);
    $menteeA = User::factory()->profiled()->create(['name' => 'Aulia Rahman']);
    $menteeB = User::factory()->profiled()->create(['name' => 'Bima Putra']);

    $this->actingAs($menteeA)
        ->postJson(route('game.arcade.finish', 'skular-bird'), [
            'score' => 42,
            'run_id' => 'run-bird-1',
            'meta' => ['quiz_correct' => 2],
        ])
        ->assertOk()
        ->assertJsonPath('is_new_best', true)
        ->assertJsonPath('best_score', 42)
        ->assertJsonPath('xp_added', 10)
        ->assertJsonPath('diamonds_added', 6);

    $this->actingAs($menteeB)
        ->postJson(route('game.arcade.finish', 'skular-bird'), [
            'score' => 65,
            'run_id' => 'run-bird-2',
            'meta' => ['quiz_correct' => 1],
        ])
        ->assertOk()
        ->assertJsonPath('leaderboard.0.name', 'Bima')
        ->assertJsonPath('leaderboard.0.score', 65)
        ->assertJsonPath('leaderboard.1.name', 'Aulia')
        ->assertJsonPath('leaderboard.1.score', 42);

    expect(GameScore::query()->where('game_slug', 'skular-bird')->count())->toBe(2);
});
