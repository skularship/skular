<?php

use App\Contracts\LeaderboardServiceInterface;
use App\Enums\AdminRole;
use App\Enums\TryoutAttemptStatus;
use App\Filament\Widgets\PracticeGameInsights;
use App\Livewire\Leaderboard\Board;
use App\Models\GameScore;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use App\Models\XpEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(fn () => Cache::flush());

function stepsDone(User $user, int $steps): void
{
    $columns = ['requirements_read_at', 'documents_confirmed_at', 'exported_at', 'submitted_at'];
    ScholarshipApplication::factory()->for($user)->create(collect($columns)->take($steps)->mapWithKeys(fn (string $column): array => [$column => now()])->all());
}

test('the steps board ranks mentees, shortens names, hides team accounts and shows the viewer position', function () {
    $first = User::factory()->create(['name' => 'Farhan Arraziq']);
    $second = User::factory()->create(['name' => 'Aqilah Putri', 'leaderboard_visible' => false]);
    $viewer = User::factory()->create(['name' => 'Budi']);
    $team = User::factory()->create(['name' => 'Tim Skular']);
    $team->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));

    stepsDone($first, 4);
    stepsDone($second, 3);
    stepsDone($viewer, 1);
    stepsDone($team, 4);

    $board = app(LeaderboardServiceInterface::class)->board('steps', $viewer, 2);

    expect(array_column($board['rows'], 'name'))->toBe(['Farhan A.', 'Pejuang anonim'])
        ->and($board['rows'][0]['label'])->toBe('4 langkah')
        ->and($board['me'])->toMatchArray(['rank' => 3, 'value' => 1]);
});

test('mentees never see the admin-only time on site board', function () {
    $user = User::factory()->create();
    PageView::query()->create(['token' => (string) Str::uuid(), 'user_id' => $user->id, 'visit_key' => 'v', 'path' => '/dashboard', 'source' => 'direct', 'device' => 'mobile', 'duration_seconds' => 600, 'viewed_at' => now()]);

    $leaderboards = app(LeaderboardServiceInterface::class);

    expect($leaderboards->board('time_on_site', $user)['rows'])->toBe([])
        ->and($leaderboards->board('time_on_site', null, 10, admin: true)['rows'][0]['label'])->toBe('10 mnt');

    Livewire::actingAs($user)->test(Board::class)->call('show', 'time_on_site')->assertSet('category', 'diamond');
});

test('Daftar shows the podium with the Diamond tab', function () {
    $user = User::factory()->create(['coin_balance' => 50]);
    User::factory()->create(['name' => 'Rina Sari', 'coin_balance' => 90]);

    Livewire::actingAs($user)->test(Board::class)
        ->call('show', 'diamond')
        ->assertSeeHtml('data-test="leaderboard-podium"')
        ->assertSee('Orang Paling Have')
        ->assertSee('Rina S.')
        ->assertSee('Kamu');
});

test('the Try Out board hides the viewer position while their result is locked', function () {
    $tryout = Tryout::factory()->create();
    $viewer = User::factory()->create();
    TryoutAttempt::factory()->for($tryout)->for(User::factory()->create(['name' => 'Sinta Dewi']))->create(['status' => TryoutAttemptStatus::Completed, 'overall_band' => 7.5, 'completed_at' => now()]);
    TryoutAttempt::factory()->for($tryout)->for($viewer)->create(['status' => TryoutAttemptStatus::Completed, 'overall_band' => 6.0, 'completed_at' => now()]);

    $leaderboards = app(LeaderboardServiceInterface::class);
    $locked = $leaderboards->tryoutBoard($tryout, $viewer, show_me: false);

    expect($locked['rows'][0]['name'])->toBe('Sinta D.')
        ->and($locked['me'])->toBeNull()
        ->and($locked['rows'][1]['label'])->toBe('Terkunci')
        ->and($locked['rows'][1]['value'])->toBe(0);

    Cache::flush();
    expect($leaderboards->tryoutBoard($tryout, $viewer, show_me: true)['rows'][1]['is_me'])->toBeTrue();
});

test('the team sees the Latihan & Game insights with full names', function () {
    $role = Role::findOrCreate(AdminRole::SuperAdmin->value, 'web');
    Permission::findOrCreate('ViewAny:User', 'web');
    $role->syncPermissions(['ViewAny:User']);
    $admin = User::factory()->create();
    $admin->assignRole($role);
    stepsDone(User::factory()->create(['name' => 'Farhan Arraziq']), 2);

    Livewire::actingAs($admin)->test(PracticeGameInsights::class)
        ->assertSee('Latihan & Game')
        ->assertSee('Farhan Arraziq')
        ->assertSee('hanya admin');
});

test('the arcade board shows the player own place and keeps hidden names anonymous', function () {
    $hidden = User::factory()->profiled()->create(['name' => 'Rahasia Banget', 'leaderboard_visible' => false]);
    $viewer = User::factory()->profiled()->create();

    foreach (range(1, 11) as $index) {
        GameScore::query()->create(['user_id' => ($index === 1 ? $hidden : User::factory()->create())->id, 'game_slug' => 'skular-bird', 'score' => 100 - $index, 'run_id' => 'run-'.$index]);
    }
    GameScore::query()->create(['user_id' => $viewer->id, 'game_slug' => 'skular-bird', 'score' => 5, 'run_id' => 'run-me']);

    $this->actingAs($viewer)
        ->getJson(route('game.arcade.state', 'skular-bird'))
        ->assertOk()
        ->assertJsonPath('leaderboard.0.name', 'Pejuang anonim')
        ->assertJsonPath('leaderboard_me.rank', 12)
        ->assertJsonPath('leaderboard_me.score', 5);
});

test('the Arena home reads this week board from the server', function () {
    $viewer = User::factory()->profiled()->create(['name' => 'Bima Sakti']);
    XpEvent::query()->create(['user_id' => $viewer->id, 'source' => 'arena:match-1', 'points' => 5]);

    $this->actingAs($viewer)
        ->getJson(route('game.arena.leaderboard'))
        ->assertOk()
        ->assertJsonPath('rows.0.name', 'Bima S.')
        ->assertJsonPath('rows.0.is_me', true)
        ->assertJsonPath('me.rank', 1);
});
