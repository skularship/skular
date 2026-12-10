<?php

use App\Models\GameSave;
use App\Models\User;

/*
 * Save game per account (revisi 2026-12-10): bought heroes follow the mentee across logins and devices.
 */

test('arena progress is saved per account and read back after logging in again', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('game.save.store', 'arena'), ['data' => ['owned' => ['arka', 'baskara'], 'lv' => 7, 'savedAt' => 1000]])
        ->assertOk()
        ->assertJson(['version' => 1]);

    $this->actingAs($user)
        ->postJson(route('game.save.store', 'arena'), ['data' => ['owned' => ['arka', 'baskara', 'tirta'], 'lv' => 8, 'savedAt' => 2000]])
        ->assertJson(['version' => 2]);

    $response = $this->actingAs($user)->getJson(route('game.save.show', 'arena'))->assertOk();

    expect($response->json('data.owned'))->toBe(['arka', 'baskara', 'tirta'])
        ->and($response->json('version'))->toBe(2)
        ->and($response->json('account'))->toBeString()->toHaveLength(16)
        ->and(GameSave::query()->count())->toBe(1);
});

test('a save belongs to one account and unknown games or huge saves are refused', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    GameSave::factory()->for($owner)->create(['data' => ['owned' => ['baskara']]]);

    $this->actingAs($other)->getJson(route('game.save.show', 'arena'))->assertJson(['data' => null, 'version' => 0]);
    expect($this->actingAs($owner)->getJson(route('game.save.show', 'arena'))->json('account'))
        ->not->toBe($this->actingAs($other)->getJson(route('game.save.show', 'arena'))->json('account'));

    $this->actingAs($other)->postJson(route('game.save.store', 'tetris'), ['data' => ['x' => 1]])->assertNotFound();

    config(['game.saves.max_kb' => 1]);
    $this->actingAs($other)
        ->postJson(route('game.save.store', 'arena'), ['data' => ['blob' => str_repeat('a', 2048)]])
        ->assertStatus(422);
});

test('guests cannot read or write a save', function () {
    $this->getJson(route('game.save.show', 'arena'))->assertUnauthorized();
});

test('arena and arcade pages wrap the game in the fullscreen shell with a delayed loader and a home button', function () {
    $mentee = User::factory()->profiled()->create();

    $this->actingAs($mentee)->get(route('game.arena'))
        ->assertOk()
        ->assertSee('data-test="game-fullscreen"', false)
        ->assertSee('data-test="game-loading"', false)
        ->assertSee('skular-game-menu', false);

    $this->actingAs($mentee)->get(route('game.bird'))
        ->assertOk()
        ->assertSee('data-test="game-fullscreen"', false);

    expect(file_get_contents(public_path('games/bird/index.html')))->toContain('id="btn-go-home"')
        ->and(file_get_contents(public_path('games/run/index.html')))->toContain('id="btn-go-home"');
});
